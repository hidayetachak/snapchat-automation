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
    const BUNDLE_VERSION = '3.0.1';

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
     */
    private function verifyClientHash(Request $request, ApiKey $apiKey): ?JsonResponse
    {
        $allowed = $this->allowedClientHashes();
        $provided = $request->header('X-Client-Hash');

        if (empty($allowed)) {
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
            ], 426);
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

    private function issueSessionToken(ApiKey $apiKey): array
    {
        $expires = now()->addSeconds(self::SESSION_TTL_SECONDS)->timestamp;
        $nonce = Str::random(16);

        $payload = $apiKey->id . '|' . $expires . '|' . $nonce;
        $signature = hash_hmac('sha256', $payload, config('app.key'));

        $token = base64_encode($payload . '|' . $signature);

        return ['token' => $token, 'nonce' => $nonce, 'expires_at' => $expires];
    }

    private function logSessionTokenAnomaly(Request $request, ApiKey $apiKey): void
    {
        $token = $request->header('X-Bot-Session');

        if (!$token) {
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

    private function validateSessionToken(Request $request, ApiKey $apiKey): ?JsonResponse
    {
        $token = $request->header('X-Bot-Session');

        if (!$token) {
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

    public function bundle(Request $request): JsonResponse
    {
        [$apiKey, $subscription, $errorResponse] = $this->resolveApiKey($request);
        if ($errorResponse) return $errorResponse;

        $hashError = $this->verifyClientHash($request, $apiKey);
        if ($hashError) return $hashError;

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
                'https://easylens.snapchat.com/topic/top_reacted',
                'https://easylens.snapchat.com/topic/friends',
                'https://easylens.snapchat.com/topic/editors_pick',
            ], $rng),

            'snippets' => $this->buildSnippets($rng),

            'flow' => [
                // ── Selectors ──────────────────────────────────────────────
                'lens_link_selector' => 'main a[href*="/chat"], main a[href*="/lens/"], a[href*="checkpoint"], a[href*="/chat/"]',

                // ── Waits ──────────────────────────────────────────────────
                'option_wait' => [
                    'max_attempts'    => 10,
                    'interval_ms'     => 3000,
                    'initial_wait_ms' => 5000,
                ],
                'lens_load_wait' => [
                    'max_attempts' => 15,
                    'interval_ms'  => 4000,
                    'min_links'    => 1,
                ],
                'activity_check' => [
                    'timeout_ms' => 8000,
                    'poll_ms'    => 1000,
                ],

                // ── Publish button ─────────────────────────────────────────
                // Snapchat new publish page:
                //   body > main > div > div > div.Oo.g0 > div.w0 > div > button
                // The button text is "Publish". We target it by CSS selector
                // first (most reliable) then fall back to text search.
                'publish_button_selector' => 'div.Oo.g0 div.w0 button, div.w0 button, main button',
                'publish_button_text'     => 'Publish',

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

                // ── Toggles (updated for new Snapchat publish UI) ──────────
                //
                // Old UI: text labels "Lens+ Payouts", "Story", "Spotlight"
                // New UI:
                //   - Lens+ Payouts → <input type="checkbox" aria-label="Enroll in Lens+ Payouts">
                //   - Story         → visible text "My Story"
                //   - Spotlight     → visible text "Spotlight" (same but inside sharing section)
                //
                // findLabelEl() now checks aria-label first, then innerText.
                'toggles' => [
                    ['label' => 'Enroll in Lens+ Payouts', 'max_attempts' => 6, 'fallback_label' => 'Lens+ Payouts'],
                    ['label' => 'My Story',                 'max_attempts' => 4, 'fallback_label' => 'Story'],
                    ['label' => 'Spotlight',                'max_attempts' => 4],
                ],

                'publish_terms'    => ['publish', 'submit','Publish'],
                'home_back_terms'  => ['home', 'back'],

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

    private function shuffled(array $items, SeededRng $rng): array
    {
        for ($i = count($items) - 1; $i > 0; $i--) {
            $j = $rng->intRange(0, $i);
            [$items[$i], $items[$j]] = [$items[$j], $items[$i]];
        }
        return $items;
    }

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

        // ── dismiss_modals ────────────────────────────────────────────────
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

        // ── toggle_helpers ────────────────────────────────────────────────
        // FIXED: findLabelEl now checks aria-label attribute FIRST so it can
        // locate checkboxes like <input aria-label="Enroll in Lens+ Payouts">
        // that have no visible text node. Falls back to innerText search.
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
  if({$names['el']}.tagName==="INPUT"&&{$names['el']}.type==="checkbox") return {$names['el']}.checked;
  var ac={$names['el']}.getAttribute("aria-checked");
  if(ac==="true") return true; if(ac==="false") return false;
  var dc={$names['el']}.getAttribute("data-checked");
  if(dc==="true"||dc==="1") return true; if(dc==="false"||dc==="0") return false;
  var ds=({$names['el']}.getAttribute("data-state")||"").toLowerCase();
  if(["checked","on","active","enabled","selected"].indexOf(ds)!==-1) return true;
  if(["unchecked","off","inactive","disabled"].indexOf(ds)!==-1) return false;
  var cls=({$names['el']}.className||"").toLowerCase();
  if(new RegExp("(active|checked|enabled|selected)").test(cls)&&!new RegExp("(disabled|unchecked)").test(cls)) return true;
  var bg=window.getComputedStyle({$names['el']}).backgroundColor;
  if(bg&&bg!=="rgba(0, 0, 0, 0)"&&bg!=="transparent"){
    var rgb=bg.match(new RegExp("\\\\d+","g"));
    if(rgb){var r=+rgb[0],g=+rgb[1],b=+rgb[2];
      if(!(Math.abs(r-g)<20&&Math.abs(g-b)<20)&&!(r>220&&g>220&&b>220)) return true;}
  }
  return false;
}
function findLabelEl({$names['lab']}){
  var lower = {$names['lab']}.toLowerCase();
  // 1. aria-label exact / contains match (covers new Snapchat checkbox UI)
  var all = Array.from(document.querySelectorAll("[aria-label]"));
  for(var i=0;i<all.length;i++){
    if((all[i].getAttribute("aria-label")||"").toLowerCase().includes(lower)) return all[i];
  }
  // 2. placeholder / title attribute match
  var byTitle = Array.from(document.querySelectorAll("[title], [placeholder]"));
  for(var i=0;i<byTitle.length;i++){
    var attr = (byTitle[i].getAttribute("title")||byTitle[i].getAttribute("placeholder")||"").toLowerCase();
    if(attr.includes(lower)) return byTitle[i];
  }
  // 3. Visible text leaf node (original behaviour)
  var nodes = Array.from(document.querySelectorAll("*"));
  for(var i=0;i<nodes.length;i++){
    if(nodes[i].children.length===0&&nodes[i].innerText&&nodes[i].innerText.trim().toLowerCase().includes(lower)){
      return nodes[i];
    }
  }
  return null;
}
{$pad()}
JS;

        // ── toggle_check ──────────────────────────────────────────────────
        // FIXED: when findLabelEl returns the input/toggle element itself
        // (aria-label hit), read its state directly instead of walking up
        // the DOM looking for a separate toggle child.
        $toggleCheck = <<<JS
(function(){
  __TOGGLE_HELPERS__
  var {$names['lab']} = {{LABEL}};
  var {$names['el']} = findLabelEl({$names['lab']});
  if(!{$names['el']}) return { found:false, isOn:false };
  // If the found element IS the toggle itself (aria-label on the input)
  var tagName = {$names['el']}.tagName;
  var role = ({$names['el']}.getAttribute("role")||"").toLowerCase();
  if(tagName==="INPUT"||role==="checkbox"||role==="switch"||role==="radio"){
    return { found:true, isOn:isToggleOn({$names['el']}), direct:true };
  }
  // Otherwise walk up the DOM to find a toggle child
  var {$names['tog']}=null, {$names['cont']}={$names['el']};
  for(var j=0;j<8;j++){
    {$names['cont']}={$names['cont']}.parentElement;
    if(!{$names['cont']}) break;
    {$names['tog']}=getToggle({$names['cont']});
    if({$names['tog']}) break;
  }
  if(!{$names['tog']}) return { found:true, isOn:false, reason:"no toggle" };
  return { found:true, isOn:isToggleOn({$names['tog']}), ariaChecked:{$names['tog']}.getAttribute("aria-checked"), dataState:{$names['tog']}.getAttribute("data-state"), classes:{$names['tog']}.className };
})()
JS;

        // ── toggle_click ──────────────────────────────────────────────────
        // FIXED: same direct-element path as toggle_check. Also clicks the
        // wrapping <label> when present (more reliable than clicking input).
        $toggleClick = <<<JS
(function(){
  __TOGGLE_HELPERS__
  var {$names['lab']} = {{LABEL}};
  var {$names['el']} = findLabelEl({$names['lab']});
  if(!{$names['el']}) return false;
  var tagName = {$names['el']}.tagName;
  var role = ({$names['el']}.getAttribute("role")||"").toLowerCase();
  if(tagName==="INPUT"||role==="checkbox"||role==="switch"||role==="radio"){
    // Prefer clicking the wrapping <label> so React/Vue state updates fire
    var par = {$names['el']}.parentElement;
    if(par&&par.tagName==="LABEL"){ par.click(); }
    else { {$names['el']}.click(); }
    {$names['el']}.dispatchEvent(new Event("change",{bubbles:true}));
    return true;
  }
  // Walk up to find a toggle child and click it
  var {$names['cont']}={$names['el']};
  for(var j=0;j<8;j++){
    {$names['cont']}={$names['cont']}.parentElement;
    if(!{$names['cont']}) break;
    var {$names['tog']}=getToggle({$names['cont']});
    if({$names['tog']}){
      {$names['tog']}.click();
      {$names['tog']}.dispatchEvent(new Event("change",{bubbles:true}));
      return true;
    }
  }
  // Last resort: click the label text's parent
  if({$names['el']}.parentElement) {$names['el']}.parentElement.click();
  return false;
})()
JS;

        // ── page_state ────────────────────────────────────────────────────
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

        // ── click_button_exact_text ───────────────────────────────────────
        $clickButtonExact = <<<JS
(function({$names['txt']}){
  var {$names['btns']}=Array.from(document.querySelectorAll("button"));
  var t={$names['btns']}.find(function(b){return b.innerText.trim()==={$names['txt']}&&!b.disabled;});
  if(t) t.click();
})({{TEXT}})
JS;

        // ── find_option_buttons ───────────────────────────────────────────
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

        // ── handle_no_preview_popup ───────────────────────────────────────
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

        // ── preview_status ────────────────────────────────────────────────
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

        // ── generation_state ──────────────────────────────────────────────
        $generationState = <<<JS
(function(){
  var text=document.body.innerText.toLowerCase();
  return {
    stillGenerating: text.includes("generat")||text.includes("process")||text.includes("loading")||document.querySelectorAll("[class*='loading'], [class*='spinner']").length>0,
    hasError: text.includes("something went wrong")||text.includes("failed to generate")
  };
})()
JS;

        // ── click_publish_button ──────────────────────────────────────────
        // NEW SNIPPET: targets the exact DOM path Snapchat uses for the
        // Publish button on the new publish page:
        //   div.Oo.g0 > div.w0 > div > button  (text: "Publish")
        // Falls back progressively to broader selectors, then text search.
        $clickPublishButton = <<<JS
(function(){
  {$pad()}
  // 1. Exact structural selector from new Snapchat publish page
  var selectors = [
    "div.Oo.g0 div.w0 button",
    "div.w0 button",
    "main button"
  ];
  for(var si=0;si<selectors.length;si++){
    var candidates = Array.from(document.querySelectorAll(selectors[si]));
    for(var i=0;i<candidates.length;i++){
      var b = candidates[i];
      var txt = (b.innerText||b.textContent||"").trim().toLowerCase();
      var disabled = b.disabled || b.getAttribute("aria-disabled")==="true";
      var style = window.getComputedStyle(b);
      var rect = b.getBoundingClientRect();
      if(!disabled && style.display!=="none" && style.visibility!=="hidden" && rect.width>0 && rect.height>0 && txt.includes("publish")){
        b.click();
        return true;
      }
    }
  }
  // 2. Fallback: any visible non-disabled button containing "publish" or "submit"
  var terms = ["publish","submit"];
  var allBtns = Array.from(document.querySelectorAll("button"));
  for(var i=0;i<allBtns.length;i++){
    var b = allBtns[i];
    var txt = (b.innerText||b.textContent||"").trim().toLowerCase();
    var disabled = b.disabled || b.getAttribute("aria-disabled")==="true";
    var style = window.getComputedStyle(b);
    var rect = b.getBoundingClientRect();
    if(!disabled && style.display!=="none" && style.visibility!=="hidden" && rect.width>0 && rect.height>0){
      for(var j=0;j<terms.length;j++){
        if(txt.includes(terms[j])){ b.click(); return true; }
      }
    }
  }
  return false;
})()
JS;

        // ── click_button_containing_any ───────────────────────────────────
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

        // ── click_link_or_button_containing_any ───────────────────────────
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

        // ── success_text_check ────────────────────────────────────────────
        $successTextCheck = <<<JS
(function(){
  var t = document.body.innerText.toLowerCase();
  return t.includes('submitted') || t.includes('your lens is live') ||
    t.includes('lens submitted') || t.includes('successfully published') ||
    t.includes('published successfully') || t.includes('success');
})()
JS;

        // ── error_text_check ──────────────────────────────────────────────
        $errorTextCheck = <<<JS
(function(){
  var t = document.body.innerText.toLowerCase();
  return t.includes('error') || t.includes('failed') || t.includes('try again');
})()
JS;

        return [
            'dismiss_modals'                      => $dismissModals,
            'toggle_helpers'                      => $toggleHelpers,
            'toggle_check'                        => $toggleCheck,
            'toggle_click'                        => $toggleClick,
            'page_state'                          => $pageState,
            'click_button_exact_text'             => $clickButtonExact,
            'find_option_buttons'                 => $findOptionButtons,
            'handle_no_preview_popup'             => $handleNoPreviewPopup,
            'preview_status'                      => $previewStatus,
            'generation_state'                    => $generationState,
            'page_text_lower'                     => 'document.body.innerText.toLowerCase()',
            'click_publish_button'                => $clickPublishButton,   // NEW dedicated snippet
            'click_button_containing_any'         => $clickButtonContainingAny,
            'click_link_or_button_containing_any' => $clickLinkOrButtonContainingAny,
            'find_lens_links_count'               => 'document.querySelectorAll(\'main a[href*="/chat"], main a[href*="/lens/"]\').length',
            'success_text_check'                  => $successTextCheck,
            'error_text_check'                    => $errorTextCheck,
        ];
    }
}

/**
 * Small deterministic PRNG (xorshift32) seeded from a string.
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

    public function padding(): string
    {
        $name = $this->ident();
        $val = $this->intRange(1, 99999);
        return "var {$name}__ = {$val};";
    }
}