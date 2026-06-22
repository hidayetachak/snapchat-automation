<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ApiKey;
use App\Models\LensUpload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class BotController extends Controller
{
    const BUNDLE_VERSION = '3.0.0';

    /**
     * How long a bundle session token is valid for.
     *
     * IMPORTANT: a single bot cycle's publish flow (preview waits + retries +
     * toggle retries + success polling) can take 10-15+ minutes in the worst
     * case. The token is issued at the START of a cycle (via ensureFreshSession),
     * so it must comfortably outlive the longest realistic single cycle —
     * otherwise notifyLensUploaded() at the end of a slow cycle would arrive
     * with an expired token. Set generously; this is a soft anti-replay
     * measure, not a tight security boundary (see validateSessionToken,
     * which never blocks lens/uploaded on expiry — only logs it).
     */
    const SESSION_TTL_SECONDS = 3600; // 1 hour

    /**
     * Known-good client build hashes. The compiled bot.jsc computes a hash of
     * its own bytecode at startup and sends it as X-Client-Hash. Only requests
     * presenting a recognized hash receive a bundle.
     *
     * Generate these with: node tools/hash-client.js bot.jsc
     * Add a new entry every time you ship a new build; remove old ones to
     * force-upgrade all users (e.g. after a leak).
     */
    private function allowedClientHashes(): array
    {
        return array_filter(array_map('trim', explode(',', (string) config('snapbot.allowed_client_hashes', ''))));
    }

    // ── Auth ───────────────────────────────────────────────────────────────

    private function resolveApiKey(Request $request): array
    {
        $keyValue = $request->header('X-API-Key') ?? $request->input('api_key');

        if (!$keyValue) {
            return [null, null, response()->json([
                'success' => false,
                'code'    => 'MISSING_API_KEY',
                'message' => 'API key is required. Add it to your .env as SNAPBOT_API_KEY.',
            ], 401)];
        }

        $apiKey = ApiKey::with('user')->where('key', $keyValue)->where('is_active', true)->first();

        if (!$apiKey) {
            return [null, null, response()->json([
                'success' => false,
                'code'    => 'INVALID_API_KEY',
                'message' => 'Invalid or revoked API key.',
            ], 401)];
        }

        $user = $apiKey->user;

        if (!$user->is_active) {
            return [null, null, response()->json([
                'success' => false,
                'code'    => 'ACCOUNT_DISABLED',
                'message' => 'Your account has been disabled. Contact support.',
            ], 403)];
        }

        $subscription = $user->activeSubscription();

        if (!$subscription) {
            return [null, null, response()->json([
                'success'  => false,
                'code'     => 'NO_ACTIVE_SUBSCRIPTION',
                'message'  => 'No active subscription found. Please subscribe at ' . config('app.url') . '/packages',
                'subscribe_url' => config('app.url') . '/packages',
            ], 403)];
        }

        $apiKey->update(['last_used_at' => now()]);

        return [$apiKey, $subscription, null];
    }

    /**
     * Verify the client integrity hash header. Returns an error response or null.
     * Soft-fails (logs only) if no hashes are configured yet, so you can roll
     * this out without breaking existing users — set ALLOWED_CLIENT_HASHES
     * once you've computed the hash of your shipped build.
     */
    private function verifyClientHash(Request $request, ApiKey $apiKey): ?JsonResponse
    {
        $allowed = $this->allowedClientHashes();
        $provided = $request->header('X-Client-Hash');

        if (empty($allowed)) {
            // Not enforced yet — allow through.
            return null;
        }

        if (!$provided || !in_array($provided, $allowed, true)) {
            \Log::warning('Bot bundle request with unrecognized client hash', [
                'api_key_id' => $apiKey->id,
                'user_id'    => $apiKey->user_id,
                'hash'       => $provided,
                'ip'         => $request->ip(),
            ]);

            return response()->json([
                'success' => false,
                'code'    => 'CLIENT_OUTDATED_OR_UNRECOGNIZED',
                'message' => 'This client build is not recognized. Please download the latest version.',
            ], 426); // 426 Upgrade Required
        }

        return null;
    }

    // ── GET /api/status ───────────────────────────────────────────────────

    public function status(Request $request): JsonResponse
    {
        [$apiKey, $subscription, $errorResponse] = $this->resolveApiKey($request);
        if ($errorResponse) return $errorResponse;

        $user = $apiKey->user;
        $package = $subscription->package;

        return response()->json([
            'success' => true,
            'user'    => [
                'id'    => $user->id,
                'name'  => $user->name,
                'email' => $user->email,
            ],
            'subscription' => [
                'id'               => $subscription->id,
                'package_name'     => $package->name,
                'status'           => $subscription->status,
                'expires_at'       => $subscription->expires_at->toIso8601String(),
                'lens_limit'       => $subscription->lens_limit,
                'lenses_used'      => $subscription->lenses_used,
                'lenses_remaining'=> $subscription->lensesRemaining(),
                'days_remaining'   => now()->diffInDays($subscription->expires_at, false),
                'wait_minutes'     => $apiKey->wait_minutes,
            ],
            'bundle_version' => self::BUNDLE_VERSION,
        ]);
    }

    // ── POST /api/lens/uploaded ───────────────────────────────────────────

    public function lensUploaded(Request $request): JsonResponse
    {
        [$apiKey, $subscription, $errorResponse] = $this->resolveApiKey($request);
        if ($errorResponse) return $errorResponse;

        // Session token is informational here, NOT a gate. A real, completed
        // lens upload must always be recorded — rejecting it because a
        // long-running cycle outlasted the token would silently drop a
        // legitimate upload (and the user's lens quota would never decrement
        // even though the lens is live on Snapchat). We log anomalies for
        // visibility/abuse-detection but do not block on them.
        $this->logSessionTokenAnomaly($request, $apiKey);

        $user = $apiKey->user;

        if (!$subscription->hasLensesLeft()) {
            return response()->json([
                'success'         => false,
                'code'            => 'LIMIT_REACHED',
                'message'         => 'Package lens limit reached. Please contact admin to renew or upgrade your subscription.',
                'lenses_used'     => $subscription->lenses_used,
                'lens_limit'      => $subscription->lens_limit,
                'lenses_remaining'=> 0,
                'subscribe_url'   => config('app.url') . '/packages',
            ], 429);
        }

        $subscription->consumeLens();
        $subscription->refresh();

        LensUpload::create([
            'user_id'         => $user->id,
            'subscription_id'=> $subscription->id,
            'lens_name'       => $request->input('lens_name'),
            'lens_url'        => $request->input('lens_url'),
            'category'        => $request->input('category'),
            'success'         => true,
            'ip_address'      => $request->ip(),
        ]);

        $remaining = $subscription->lensesRemaining();

        $warning = null;
        if ($remaining <= 10 && $remaining > 0) {
            $warning = "Only {$remaining} lenses remaining in your current package.";
        }

        return response()->json([
            'success'         => true,
            'message'         => 'Lens upload recorded.',
            'lenses_used'     => $subscription->lenses_used,
            'lens_limit'      => $subscription->lens_limit,
            'lenses_remaining'=> $remaining,
            'warning'         => $warning,
        ]);
    }

    // ── GET /api/check-limit ──────────────────────────────────────────────

    public function checkLimit(Request $request): JsonResponse
    {
        [$apiKey, $subscription, $errorResponse] = $this->resolveApiKey($request);
        if ($errorResponse) return $errorResponse;

        $remaining = $subscription->lensesRemaining();
        $canUpload = $subscription->hasLensesLeft();

        return response()->json([
            'success'         => true,
            'can_upload'      => $canUpload,
            'lenses_remaining'=> $remaining,
            'lens_limit'      => $subscription->lens_limit,
            'lenses_used'     => $subscription->lenses_used,
            'expires_at'      => $subscription->expires_at->toIso8601String(),
            'wait_minutes'    => $apiKey->wait_minutes,
            'code'            => $canUpload ? 'OK' : 'LIMIT_REACHED',
            'message'         => $canUpload
                ? "You have {$remaining} lenses remaining in your current package."
                : 'Package limit reached. Request renewal at ' . config('app.url') . '/packages',
        ]);
    }

    // ── Session token helpers ────────────────────────────────────────────

    /**
     * Create a signed, time-limited session token tying together:
     *  - the API key id (so it can't be used by a different key)
     *  - an expiry timestamp
     *  - a per-session random nonce (used to seed snippet randomization,
     *    so each session's bundle JSON looks different from every other)
     */
    private function issueSessionToken(ApiKey $apiKey): array
    {
        $expires = now()->addSeconds(self::SESSION_TTL_SECONDS)->timestamp;
        $nonce = Str::random(16);

        $payload = $apiKey->id . '|' . $expires . '|' . $nonce;
        $signature = hash_hmac('sha256', $payload, config('app.key'));

        $token = base64_encode($payload . '|' . $signature);

        return ['token' => $token, 'nonce' => $nonce, 'expires_at' => $expires];
    }

    /**
     * Non-blocking check: logs if the session token is missing, malformed,
     * or expired, without rejecting the request. Useful for spotting clients
     * that never send a token (old/cracked builds) or unusually long cycles,
     * without risking dropped lens-upload records.
     */
    private function logSessionTokenAnomaly(Request $request, ApiKey $apiKey): void
    {
        $token = $request->header('X-Bot-Session');

        if (!$token) {
            // Not necessarily suspicious on its own (older clients won't send
            // this), but useful to track adoption.
            return;
        }

        $decoded = base64_decode($token, true);
        $parts = $decoded === false ? [] : explode('|', $decoded);

        if (count($parts) !== 4) {
            \Log::info('Bot session token malformed', ['api_key_id' => $apiKey->id]);
            return;
        }

        [$keyId, $expires, $nonce, $signature] = $parts;
        $payload = $keyId . '|' . $expires . '|' . $nonce;
        $expectedSig = hash_hmac('sha256', $payload, config('app.key'));

        if (!hash_equals($expectedSig, $signature)) {
            \Log::warning('Bot session token signature mismatch', ['api_key_id' => $apiKey->id, 'ip' => $request->ip()]);
            return;
        }

        if ((int) $keyId !== $apiKey->id) {
            \Log::warning('Bot session token belongs to a different API key', ['api_key_id' => $apiKey->id, 'token_key_id' => $keyId]);
            return;
        }

        if ((int) $expires < now()->timestamp) {
            $overBy = now()->timestamp - (int) $expires;
            \Log::info('Bot session token expired before lens/uploaded (cycle ran long)', [
                'api_key_id' => $apiKey->id,
                'expired_seconds_ago' => $overBy,
            ]);
        }
    }

    /**
     * Validate a session token from X-Bot-Session header against the given API key.
     * Returns an error JsonResponse, or null if valid (or if not yet enforced).
     *
     * Currently unused by lens/uploaded (see logSessionTokenAnomaly above) to
     * avoid dropping legitimate uploads on long cycles. Kept available for
     * any future endpoint where a hard session boundary genuinely makes sense.
     */
    private function validateSessionToken(Request $request, ApiKey $apiKey): ?JsonResponse
    {
        $token = $request->header('X-Bot-Session');

        if (!$token) {
            // Soft mode: not enforced until clients are updated to send it.
            return null;
        }

        $decoded = base64_decode($token, true);
        if ($decoded === false) {
            return response()->json(['success' => false, 'code' => 'INVALID_SESSION', 'message' => 'Malformed session token.'], 401);
        }

        $parts = explode('|', $decoded);
        if (count($parts) !== 4) {
            return response()->json(['success' => false, 'code' => 'INVALID_SESSION', 'message' => 'Malformed session token.'], 401);
        }

        [$keyId, $expires, $nonce, $signature] = $parts;

        $payload = $keyId . '|' . $expires . '|' . $nonce;
        $expectedSig = hash_hmac('sha256', $payload, config('app.key'));

        if (!hash_equals($expectedSig, $signature)) {
            return response()->json(['success' => false, 'code' => 'INVALID_SESSION', 'message' => 'Session signature mismatch.'], 401);
        }

        if ((int) $keyId !== $apiKey->id) {
            return response()->json(['success' => false, 'code' => 'INVALID_SESSION', 'message' => 'Session does not belong to this API key.'], 401);
        }

        if ((int) $expires < now()->timestamp) {
            return response()->json(['success' => false, 'code' => 'SESSION_EXPIRED', 'message' => 'Session expired — fetch a new bundle.'], 401);
        }

        return null;
    }

    // ── GET /api/bot/bundle ────────────────────────────────────────────────

    /**
     * Returns the automation "program" plus a short-lived session token.
     *
     * Security properties:
     *  - Requires a valid, active subscription (resolveApiKey).
     *  - Optionally requires a recognized client build hash (X-Client-Hash),
     *    rejecting raw scripted access with 426 once ALLOWED_CLIENT_HASHES is set.
     *  - Returns a signed session token (X-Bot-Session equivalent in the
     *    response body) valid for SESSION_TTL_SECONDS. Subsequent
     *    check-limit / lens/uploaded calls should echo this token back via
     *    the X-Bot-Session header; tokens are bound to this API key and expire.
     *  - Snippet source is lightly randomized per-request (variable names,
     *    whitespace, inert padding) seeded by the session nonce, so two
     *    dumps never match byte-for-byte — defeats trivial diffing/sharing
     *    of a single captured response as a "static" leak.
     */
    public function bundle(Request $request): JsonResponse
    {
        [$apiKey, $subscription, $errorResponse] = $this->resolveApiKey($request);
        if ($errorResponse) return $errorResponse;

        $hashError = $this->verifyClientHash($request, $apiKey);
        if ($hashError) return $hashError;

        // Rate-limit bundle fetches per key — a real client fetches once per run.
        $rateKey = 'bot-bundle:' . $apiKey->id;
        $fetchCount = Cache::get($rateKey, 0);
        if ($fetchCount > 20) {
            \Log::warning('Excessive bundle fetches', ['api_key_id' => $apiKey->id, 'ip' => $request->ip()]);
            return response()->json([
                'success' => false,
                'code'    => 'RATE_LIMITED',
                'message' => 'Too many bundle requests. Please wait before retrying.',
            ], 429);
        }
        Cache::put($rateKey, $fetchCount + 1, now()->addHour());

        $session = $this->issueSessionToken($apiKey);
        $rng = new SeededRng($session['nonce']);

        $bundle = [
            'version'    => self::BUNDLE_VERSION,
            'session'    => $session['token'],
            'expires_at' => $session['expires_at'],

            'entry_url'     => 'https://easylens.snapchat.com',
            'login_wait_ms' => 60000,

            'categories' => $this->shuffled([
                'https://easylens.snapchat.com/topic/trending',
                'https://easylens.snapchat.com/topic/top',
                'https://easylens.snapchat.com/topic/games',
                'https://easylens.snapchat.com/',
                'https://easylens.snapchat.com/topic/top_reacted',
                'https://easylens.snapchat.com/topic/video',
                'https://easylens.snapchat.com/topic/friends',
                'https://easylens.snapchat.com/topic/editors_pick',
                
            ], $rng),

            'snippets' => $this->buildSnippets($rng),

            'flow' => [
                'lens_link_selector' => 'main a[href*="/chat"], main a[href*="/lens/"], a[href*="checkpoint"]',

                'option_wait' => [
                    'max_attempts'    => 10,
                    'interval_ms'     => 3000,
                    'initial_wait_ms' => 5000,
                ],
                'lens_load_wait' => [
                    'max_attempts'    => 15,    // up to 15 × 2 s = 30 s total
                    'interval_ms'     => 4000,
                    'min_links'       => 1,     // how many lens links = "loaded"
                ],
                'activity_check' => [
                    'timeout_ms' => 8000,
                    'poll_ms'    => 1000,
                ],

                'publish_button_wait' => [
                    'max_attempts'         => 24,
                    'interval_ms'          => 5000,
                    'button_text_contains' => 'publish',
                ],

                'preview_wait' => [
                    'max_wait_ms'         => 120000,
                    'poll_ms'             => 3000,
                    'min_elapsed_check_s' => 30,
                ],

                'toggles' => [
                    ['label' => 'Lens+ Payouts', 'max_attempts' => 6, 'fallback_label' => 'Lens Creator Rewards'],
                    ['label' => 'Story',          'max_attempts' => 4],
                    ['label' => 'Spotlight',      'max_attempts' => 4],
                ],

                'publish_terms'   => ['publish', 'submit'],
                'home_back_terms'=> ['home', 'back'],

                'publish_attempts'         => 3,
                'no_preview_retry_max'     => 3,
                'success_poll_timeout_ms'  => 25000,
                'success_poll_interval_ms' => 2500,

                'post_click_wait_ms'     => 8000,
                'pre_publish_wait_ms'    => 6000,
                'post_publish_settle_ms' => 2000,
                'new_page_timeout_ms'    => 8000,
                'cycle_fail_wait_ms'     => 10000,
            ],
        ];

        return response()->json([
            'success' => true,
            'bundle'  => $bundle,
        ]);
    }

    /**
     * Deterministically shuffle an array using the seeded RNG so the order
     * also varies per session without affecting correctness.
     */
    private function shuffled(array $items, SeededRng $rng): array
    {
        for ($i = count($items) - 1; $i > 0; $i--) {
            $j = $rng->intRange(0, $i);
            [$items[$i], $items[$j]] = [$items[$j], $items[$i]];
        }
        return $items;
    }

    /**
     * Build the evaluate() snippet source strings, with per-session variable
     * name randomization and inert padding to defeat byte-for-byte diffing
     * of leaked bundle dumps.
     */
    private function buildSnippets(SeededRng $rng): array
    {
        $names = [
            'found'   => $rng->ident(),
            'overlay' => $rng->ident(),
            'btns'    => $rng->ident(),
            'txt'     => $rng->ident(),
            'el'      => $rng->ident(),
            'cont'    => $rng->ident(),
            'tog'     => $rng->ident(),
            'lab'     => $rng->ident(),
        ];

        $pad = function () use ($rng) {
            return $rng->padding();
        };

        $dismissModals = <<<JS
(function() {
  {$pad()}
  var DISMISS_LABELS = ["ok","okay","got it","continue","dismiss","close","accept","agree","confirm","done","next","allow","i understand","understood","skip"];
  var CLOSE_ICON_PATTERNS = [new RegExp("^[xX]\$"), new RegExp("^close\$","i"), new RegExp("^dismiss\$","i")];
  var overlaySelectors = ["[role='dialog']","[role='alertdialog']","[aria-modal='true']",".modal","[class*='modal']","[class*='dialog']","[class*='overlay']","[class*='popup']","[class*='alert']"];
  function isCloseIcon({$names['el']}) {
    var ariaLabel = ({$names['el']}.getAttribute("aria-label") || "").trim();
    var title = ({$names['el']}.getAttribute("title") || "").trim();
    var text = ({$names['el']}.innerText || {$names['el']}.textContent || "").trim();
    return CLOSE_ICON_PATTERNS.some(function(p) { return p.test(ariaLabel) || p.test(title) || p.test(text); });
  }
  {$pad()}
  var {$names['found']} = false;
  for (var si = 0; si < overlaySelectors.length; si++) {
    var overlays = Array.from(document.querySelectorAll(overlaySelectors[si]));
    for (var oi = 0; oi < overlays.length; oi++) {
      var {$names['overlay']} = overlays[oi];
      var style = window.getComputedStyle({$names['overlay']});
      if (style.display === "none" || style.visibility === "hidden" || style.opacity === "0") continue;
      var rect = {$names['overlay']}.getBoundingClientRect();
      if (rect.width === 0 || rect.height === 0) continue;
      var {$names['btns']} = Array.from({$names['overlay']}.querySelectorAll("button, a[role='button'], [role='button']"));
      for (var bi = 0; bi < {$names['btns']}.length; bi++) {
        var {$names['txt']} = ({$names['btns']}[bi].innerText || {$names['btns']}[bi].textContent || "").trim().toLowerCase();
        if (DISMISS_LABELS.some(function(l) { return {$names['txt']}.includes(l); })) { {$names['btns']}[bi].click(); {$names['found']} = true; break; }
      }
      if (!{$names['found']}) { for (var bi2 = 0; bi2 < {$names['btns']}.length; bi2++) { if (isCloseIcon({$names['btns']}[bi2])) { {$names['btns']}[bi2].click(); {$names['found']} = true; break; } } }
      if (!{$names['found']} && {$names['btns']}.length === 1) { {$names['btns']}[0].click(); {$names['found']} = true; }
      if ({$names['found']}) break;
    }
    if ({$names['found']}) break;
  }
  if (!{$names['found']}) {
    var allBtns = Array.from(document.querySelectorAll("button, [role='button']"));
    for (var i = 0; i < allBtns.length; i++) {
      var t = (allBtns[i].innerText || allBtns[i].textContent || "").trim().toLowerCase();
      var s = window.getComputedStyle(allBtns[i]);
      var r = allBtns[i].getBoundingClientRect();
      if (s.display !== "none" && s.visibility !== "hidden" && r.width > 0 && r.height > 0 &&
          (t === "ok" || t === "okay" || t === "got it" || t === "continue" || t === "dismiss" || isCloseIcon(allBtns[i]))) {
        allBtns[i].click(); {$names['found']} = true; break;
      }
    }
  }
  return {$names['found']};
})()
JS;

        $toggleHelpers = <<<JS
{$pad()}
function getToggle(root){
  return root.querySelector("input[type='checkbox']")
    ||root.querySelector("[role='switch']")
    ||root.querySelector("[role='checkbox']")
    ||root.querySelector("button[aria-checked]")
    ||root.querySelector("[data-checked]")
    ||root.querySelector("[class*='toggle']")
    ||root.querySelector("[class*='switch']");
}
function isToggleOn({$names['el']}){
  if({$names['el']}.tagName==="INPUT"&&{$names['el']}.type==="checkbox")return {$names['el']}.checked;
  var ac={$names['el']}.getAttribute("aria-checked");
  if(ac==="true")return true;if(ac==="false")return false;
  var dc={$names['el']}.getAttribute("data-checked");
  if(dc==="true"||dc==="1")return true;if(dc==="false"||dc==="0")return false;
  var ds=({$names['el']}.getAttribute("data-state")||"").toLowerCase();
  if(["checked","on","active","enabled","selected"].indexOf(ds)!==-1)return true;
  if(["unchecked","off","inactive","disabled"].indexOf(ds)!==-1)return false;
  var cls=({$names['el']}.className||"").toLowerCase();
  if(new RegExp("(active|checked|enabled|selected)").test(cls)&&!new RegExp("(disabled|unchecked)").test(cls))return true;
  var bg=window.getComputedStyle({$names['el']}).backgroundColor;
  if(bg&&bg!=="rgba(0, 0, 0, 0)"&&bg!=="transparent"){
    var rgb=bg.match(new RegExp("\\\\d+","g"));
    if(rgb){var r=+rgb[0],g=+rgb[1],b=+rgb[2];
      if(!(Math.abs(r-g)<20&&Math.abs(g-b)<20)&&!(r>220&&g>220&&b>220))return true;}
  }
  return false;
}
function findLabelEl({$names['lab']}){
  var all=Array.from(document.querySelectorAll("*"));
  for(var i=0;i<all.length;i++){
    if(all[i].children.length===0&&all[i].innerText&&all[i].innerText.trim().toLowerCase().includes({$names['lab']}.toLowerCase())){
      return all[i];
    }
  }
  return null;
}
{$pad()}
JS;

        $toggleCheck = <<<JS
(function(){
  __TOGGLE_HELPERS__
  var {$names['lab']} = {{LABEL}};
  var {$names['el']} = findLabelEl({$names['lab']});
  if(!{$names['el']}) return { found:false, isOn:false };
  var {$names['tog']}=null, {$names['cont']}={$names['el']};
  for(var j=0;j<8;j++){ {$names['cont']}={$names['cont']}.parentElement; if(!{$names['cont']}) break; {$names['tog']}=getToggle({$names['cont']}); if({$names['tog']}) break; }
  if(!{$names['tog']}) return { found:true, isOn:false, reason:"no toggle" };
  return { found:true, isOn:isToggleOn({$names['tog']}), ariaChecked:{$names['tog']}.getAttribute("aria-checked"), dataState:{$names['tog']}.getAttribute("data-state"), classes:{$names['tog']}.className };
})()
JS;

        $toggleClick = <<<JS
(function(){
  __TOGGLE_HELPERS__
  var {$names['lab']} = {{LABEL}};
  var {$names['el']} = findLabelEl({$names['lab']});
  if(!{$names['el']}) return;
  var {$names['cont']}={$names['el']};
  for(var j=0;j<8;j++){
    {$names['cont']}={$names['cont']}.parentElement; if(!{$names['cont']}) break;
    var {$names['tog']}=getToggle({$names['cont']});
    if({$names['tog']}){ {$names['tog']}.click(); {$names['tog']}.dispatchEvent(new Event("change",{bubbles:true})); return; }
  }
  if({$names['el']}.parentElement) {$names['el']}.parentElement.click();
})()
JS;

        $pageState = <<<JS
({
  "url": location.href,
  "bodyText": document.body.innerText.slice(0,300),
  "loadingCount": document.querySelectorAll("[class*='loading'], [class*='spinner'], [class*='progress']").length,
  "hasGenerating": document.body.innerText.toLowerCase().includes("generat"),
  "hasProcessing": document.body.innerText.toLowerCase().includes("process"),
  "hasCreating": document.body.innerText.toLowerCase().includes("creat")
})
JS;

        $clickButtonExact = <<<JS
(function({$names['txt']}){
  var {$names['btns']}=Array.from(document.querySelectorAll("button"));
  var t={$names['btns']}.find(function(b){return b.innerText.trim()==={$names['txt']}&&!b.disabled;});
  if(t) t.click();
})({{TEXT}})
JS;

      $findOptionButtons = <<<JS
(function(){
  {$pad()}
  var PROMPTS = ["want to add", "add something", "choose an option", "select an option", "pick a style", "add a lens", "get started", "customize", "try it"];
  var allElements = Array.from(document.querySelectorAll("*"));
  var {$names['cont']} = null;
  for (var i=0;i<allElements.length;i++) {
    var {$names['el']}=allElements[i];
    if ({$names['el']}.children.length===0 && {$names['el']}.innerText) {
      var low = {$names['el']}.innerText.toLowerCase();
      if (PROMPTS.some(function(p){ return low.includes(p); })) {
        {$names['cont']} = {$names['el']}.parentElement && {$names['el']}.parentElement.parentElement ? {$names['el']}.parentElement.parentElement : ({$names['el']}.parentElement || {$names['el']});
        break;
      }
    }
  }
  if (!{$names['cont']}) {
    var allBtns = Array.from(document.querySelectorAll("button")).filter(function(b){
      var r = b.getBoundingClientRect();
      return !b.disabled && r.width > 60 && r.height > 30 && r.top > 100;
    });
    if (allBtns.length > 0 && allBtns.length < 10) {
      return { found: true, buttons: allBtns.map(function(b){ return {text:b.innerText.trim(),disabled:b.disabled,ariaDisabled:b.getAttribute("aria-disabled"),classes:b.className}; }) };
    }
    return { found: false, buttons: [] };
  }
  var {$names['btns']}=Array.from({$names['cont']}.querySelectorAll("button"));
  if ({$names['btns']}.length===0) {$names['btns']}=Array.from(({$names['cont']}.parentElement && {$names['cont']}.parentElement.querySelectorAll("button")) || []);
  return { found: true, buttons: {$names['btns']}.map(function(b){return {text:b.innerText.trim(),disabled:b.disabled,ariaDisabled:b.getAttribute("aria-disabled"),classes:b.className};}) };
})()
JS;

        $handleNoPreviewPopup = <<<JS
(function(){
  var bodyText = document.body.innerText.toLowerCase();
  var isNoPreview = bodyText.includes("publish without a preview") || bodyText.includes("no preview video has been generated") || bodyText.includes("published without one");
  if (!isNoPreview) return { detected: false };
  var allBtns = Array.from(document.querySelectorAll("button, [role='button']"));
  for (var i=0;i<allBtns.length;i++) {
    var btn=allBtns[i];
    var text=(btn.innerText||btn.textContent||"").trim().toLowerCase();
    var style=window.getComputedStyle(btn);
    var rect=btn.getBoundingClientRect();
    if (style.display!=="none"&&style.visibility!=="hidden"&&rect.width>0&&rect.height>0&&
        (text==="cancel"||text==="go back"||text==="back")) {
      btn.click();
      return { detected: true, clicked: text };
    }
  }
  return { detected: true, clicked: null };
})()
JS;

        $previewStatus = <<<JS
(function(){
  {$pad()}
  var bodyText=document.body.innerText.toLowerCase();
  return {
    hasGeneratingPreview: bodyText.includes("generating preview")||bodyText.includes("creating preview"),
    hasVideoSrc: Array.from(document.querySelectorAll("video")).some(function(v){return v.src||v.querySelector("source");}),
    hasThumbnail: document.querySelector("[class*='preview'][class*='thumb']")!==null,
    hasPreviewReady: bodyText.includes("preview ready"),
    loadingSpinners: document.querySelectorAll("[class*='loading'], [class*='spinner'], [class*='progress']").length
  };
})()
JS;

        $generationState = <<<JS
(function(){
  var text=document.body.innerText.toLowerCase();
  return {
    stillGenerating: text.includes("generat")||text.includes("process")||text.includes("loading")||document.querySelectorAll("[class*='loading'], [class*='spinner']").length>0,
    hasError: text.includes("something went wrong")||text.includes("failed to generate")
  };
})()
JS;

        $clickButtonContainingAny = <<<JS
(function(terms){
  var {$names['btns']}=Array.from(document.querySelectorAll("button"));
  for(var i=0;i<{$names['btns']}.length;i++){
    var t=({$names['btns']}[i].innerText||"").toLowerCase();
    var disabled={$names['btns']}[i].disabled;
    for(var j=0;j<terms.length;j++){
      if(t.includes(terms[j]) && !disabled){ {$names['btns']}[i].click(); return true; }
    }
  }
  return false;
})({{TERMS}})
JS;

        $clickLinkOrButtonContainingAny = <<<JS
(function(terms){
  var els=Array.from(document.querySelectorAll("button, a"));
  for(var i=0;i<els.length;i++){
    var t=(els[i].innerText||"").toLowerCase();
    for(var j=0;j<terms.length;j++){
      if(t.includes(terms[j])){ els[i].click(); return true; }
    }
  }
  return false;
})({{TERMS}})
JS;

        $successTextCheck = <<<JS
(function(){
  var t = document.body.innerText.toLowerCase();
  return t.includes('submitted') || t.includes('your lens is live') ||
    t.includes('lens submitted') || t.includes('successfully published') ||
    t.includes('published successfully') || t.includes('success');
})()
JS;

        $errorTextCheck = <<<JS
(function(){
  var t = document.body.innerText.toLowerCase();
  return t.includes('error') || t.includes('failed') || t.includes('try again');
})()
JS;

        return [
            'dismiss_modals'                       => $dismissModals,
            'toggle_helpers'                       => $toggleHelpers,
            'toggle_check'                          => $toggleCheck,
            'toggle_click'                          => $toggleClick,
            'page_state'                            => $pageState,
            'click_button_exact_text'              => $clickButtonExact,
            'find_option_buttons'                  => $findOptionButtons,
            'handle_no_preview_popup'              => $handleNoPreviewPopup,
            'preview_status'                        => $previewStatus,
            'generation_state'                      => $generationState,
            'page_text_lower'                       => 'document.body.innerText.toLowerCase()',
            'click_button_containing_any'          => $clickButtonContainingAny,
            'click_link_or_button_containing_any'  => $clickLinkOrButtonContainingAny,
            'find_lens_links_count' => 'document.querySelectorAll(\'main a[href*="/chat"], main a[href*="/lens/"]\').length',
            'success_text_check'                    => $successTextCheck,
            'error_text_check'                       => $errorTextCheck,
        ];
    }
}

/**
 * Small deterministic PRNG (xorshift32) seeded from a string, used to vary
 * snippet identifiers/order/padding per session without needing crypto-grade
 * randomness — just enough that repeated fetches don't produce identical bytes.
 */
class SeededRng
{
    private int $state;

    public function __construct(string $seed)
    {
        $hash = crc32($seed);
        $this->state = $hash === 0 ? 1 : $hash;
    }

    private function next(): int
    {
        $x = $this->state;
        $x ^= ($x << 13) & 0xFFFFFFFF;
        $x ^= ($x >> 17);
        $x ^= ($x << 5) & 0xFFFFFFFF;
        $this->state = $x & 0xFFFFFFFF;
        return $this->state;
    }

    public function intRange(int $min, int $max): int
    {
        if ($min >= $max) return $min;
        return $min + ($this->next() % ($max - $min + 1));
    }

    /** Generate a short randomized but valid JS identifier. */
    public function ident(): string
    {
        $letters = 'abcdefghijklmnopqrstuvwxyz';
        $len = $this->intRange(3, 6);
        $out = '_';
        for ($i = 0; $i < $len; $i++) {
            $out .= $letters[$this->intRange(0, 25)];
        }
        return $out;
    }

    /** Generate an inert "padding" statement — a no-op var declaration with a
     *  varying name/value, used to shift byte offsets between sessions. */
    public function padding(): string
    {
        $name = $this->ident();
        $val = $this->intRange(1, 99999);
        return "var {$name}__ = {$val};";
    }
}