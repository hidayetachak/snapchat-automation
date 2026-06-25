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
    const BUNDLE_VERSION = '4.0.0';

    const SESSION_TTL_SECONDS = 3600;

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
                'message' => 'API key is required.',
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
                'success'       => false,
                'code'          => 'NO_ACTIVE_SUBSCRIPTION',
                'message'       => 'No active subscription found. Please subscribe at ' . config('app.url') . '/packages',
                'subscribe_url' => config('app.url') . '/packages',
            ], 403)];
        }

        $apiKey->update(['last_used_at' => now()]);

        return [$apiKey, $subscription, null];
    }

    private function verifyClientHash(Request $request, ApiKey $apiKey): ?JsonResponse
    {
        $allowed  = $this->allowedClientHashes();
        $provided = $request->header('X-Client-Hash');

        if (empty($allowed)) return null;

        if (!$provided || !in_array($provided, $allowed, true)) {
            \Log::warning('Unrecognized client hash', [
                'api_key_id' => $apiKey->id,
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
        [$apiKey, $subscription, $err] = $this->resolveApiKey($request);
        if ($err) return $err;

        $user    = $apiKey->user;
        $package = $subscription->package;

        return response()->json([
            'success' => true,
            'user'    => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email],
            'subscription' => [
                'id'               => $subscription->id,
                'package_name'     => $package->name,
                'status'           => $subscription->status,
                'expires_at'       => $subscription->expires_at->toIso8601String(),
                'lens_limit'       => $subscription->lens_limit,
                'lenses_used'      => $subscription->lenses_used,
                'lenses_remaining' => $subscription->lensesRemaining(),
                'days_remaining'   => now()->diffInDays($subscription->expires_at, false),
                'wait_minutes'     => $apiKey->wait_minutes,
            ],
            'bundle_version' => self::BUNDLE_VERSION,
        ]);
    }

    // ── POST /api/lens/uploaded ───────────────────────────────────────────

    public function lensUploaded(Request $request): JsonResponse
    {
        [$apiKey, $subscription, $err] = $this->resolveApiKey($request);
        if ($err) return $err;

        $this->logSessionTokenAnomaly($request, $apiKey);

        if (!$subscription->hasLensesLeft()) {
            return response()->json([
                'success'          => false,
                'code'             => 'LIMIT_REACHED',
                'message'          => 'Package lens limit reached.',
                'lenses_used'      => $subscription->lenses_used,
                'lens_limit'       => $subscription->lens_limit,
                'lenses_remaining' => 0,
                'subscribe_url'    => config('app.url') . '/packages',
            ], 429);
        }

        $subscription->consumeLens();
        $subscription->refresh();

        LensUpload::create([
            'user_id'         => $apiKey->user_id,
            'subscription_id' => $subscription->id,
            'lens_name'       => $request->input('lens_name'),
            'lens_url'        => $request->input('lens_url'),
            'category'        => $request->input('category'),
            'success'         => true,
            'ip_address'      => $request->ip(),
        ]);

        $remaining = $subscription->lensesRemaining();
        $warning   = ($remaining <= 10 && $remaining > 0)
            ? "Only {$remaining} lenses remaining in your current package."
            : null;

        return response()->json([
            'success'          => true,
            'message'          => 'Lens upload recorded.',
            'lenses_used'      => $subscription->lenses_used,
            'lens_limit'       => $subscription->lens_limit,
            'lenses_remaining' => $remaining,
            'warning'          => $warning,
        ]);
    }

    // ── GET /api/check-limit ──────────────────────────────────────────────

    public function checkLimit(Request $request): JsonResponse
    {
        [$apiKey, $subscription, $err] = $this->resolveApiKey($request);
        if ($err) return $err;

        $remaining = $subscription->lensesRemaining();
        $canUpload = $subscription->hasLensesLeft();

        return response()->json([
            'success'          => true,
            'can_upload'       => $canUpload,
            'lenses_remaining' => $remaining,
            'lens_limit'       => $subscription->lens_limit,
            'lenses_used'      => $subscription->lenses_used,
            'expires_at'       => $subscription->expires_at->toIso8601String(),
            'wait_minutes'     => $apiKey->wait_minutes,
            'code'             => $canUpload ? 'OK' : 'LIMIT_REACHED',
            'message'          => $canUpload
                ? "You have {$remaining} lenses remaining."
                : 'Package limit reached. Renew at ' . config('app.url') . '/packages',
        ]);
    }

    // ── Session helpers ───────────────────────────────────────────────────

    private function issueSessionToken(ApiKey $apiKey): array
    {
        $expires   = now()->addSeconds(self::SESSION_TTL_SECONDS)->timestamp;
        $nonce     = Str::random(16);
        $payload   = $apiKey->id . '|' . $expires . '|' . $nonce;
        $signature = hash_hmac('sha256', $payload, config('app.key'));
        $token     = base64_encode($payload . '|' . $signature);
        return ['token' => $token, 'nonce' => $nonce, 'expires_at' => $expires];
    }

    private function logSessionTokenAnomaly(Request $request, ApiKey $apiKey): void
    {
        $token = $request->header('X-Bot-Session');
        if (!$token) return;

        $decoded = base64_decode($token, true);
        $parts   = $decoded === false ? [] : explode('|', $decoded);
        if (count($parts) !== 4) { \Log::info('Bot session token malformed', ['api_key_id' => $apiKey->id]); return; }

        [$keyId, $expires, $nonce, $signature] = $parts;
        $payload     = $keyId . '|' . $expires . '|' . $nonce;
        $expectedSig = hash_hmac('sha256', $payload, config('app.key'));

        if (!hash_equals($expectedSig, $signature)) {
            \Log::warning('Bot session token signature mismatch', ['api_key_id' => $apiKey->id]);
            return;
        }
        if ((int) $keyId !== $apiKey->id) {
            \Log::warning('Bot session token key mismatch', ['api_key_id' => $apiKey->id]);
            return;
        }
        if ((int) $expires < now()->timestamp) {
            \Log::info('Bot session token expired', ['api_key_id' => $apiKey->id, 'over_by' => now()->timestamp - (int) $expires]);
        }
    }

    // ── GET /api/bot/bundle ───────────────────────────────────────────────

    public function bundle(Request $request): JsonResponse
    {
        [$apiKey, $subscription, $err] = $this->resolveApiKey($request);
        if ($err) return $err;

        $hashErr = $this->verifyClientHash($request, $apiKey);
        if ($hashErr) return $hashErr;

        $rateKey    = 'bot-bundle:' . $apiKey->id;
        $fetchCount = Cache::get($rateKey, 0);
        if ($fetchCount > 20) {
            \Log::warning('Excessive bundle fetches', ['api_key_id' => $apiKey->id]);
            return response()->json(['success' => false, 'code' => 'RATE_LIMITED', 'message' => 'Too many bundle requests.'], 429);
        }
        Cache::put($rateKey, $fetchCount + 1, now()->addHour());

        $session = $this->issueSessionToken($apiKey);
        $rng     = new SeededRng($session['nonce']);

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
                // ── Step 1: find lens links on category page ───────────────
                'lens_link_selector' => 'main a[href*="/chat"], a[href*="/chat/"]',

                'lens_load_wait' => [
                    'max_attempts' => 15,
                    'interval_ms'  => 4000,
                    'min_links'    => 1,
                ],

                // ── Step 2: "Want to add something?" option buttons ─────────
                'option_wait' => [
                    'max_attempts'    => 10,
                    'interval_ms'     => 3000,
                    'initial_wait_ms' => 5000,
                ],

                'activity_check' => [
                    'timeout_ms' => 8000,
                    'poll_ms'    => 1000,
                ],

                // ── Step 3: wait for "Publish Lens" button on /chat/ page ──
                // Button text: "Publish Lens" (enabled, no disabled attr)
                'publish_lens_button_wait' => [
                    'max_attempts' => 30,       // 30 × 5 s = 2.5 min max for generation
                    'interval_ms'  => 5000,
                ],

                // ── Step 4: on /publish page ────────────────────────────────
                // Toggle label (aria-label on checkbox)
                'lens_payout_label' => 'Enroll in Lens+ Payouts',

                // Preview wait before final publish
                'preview_wait' => [
                    'max_wait_ms'         => 120000,
                    'poll_ms'             => 3000,
                    'min_elapsed_check_s' => 30,
                ],

                // ── Step 5: final "Publish" button on /publish page ─────────
                // Located in div.w0 > div.u0 > button
                // May start disabled, becomes enabled after preview is ready.
                'final_publish_wait' => [
                    'max_attempts' => 40,       // 40 × 3 s = 2 min max
                    'interval_ms'  => 3000,
                ],

                // ── Success / misc ──────────────────────────────────────────
                'success_poll_timeout_ms'  => 25000,
                'success_poll_interval_ms' => 2500,
                'new_page_timeout_ms'      => 8000,
                'post_publish_settle_ms'   => 3000,
                'cycle_fail_wait_ms'       => 10000,
                'home_back_terms'          => ['home', 'back'],
            ],
        ];

        return response()->json(['success' => true, 'bundle' => $bundle]);
    }

    private function shuffled(array $items, SeededRng $rng): array
    {
        for ($i = count($items) - 1; $i > 0; $i--) {
            $j = $rng->intRange(0, $i);
            [$items[$i], $items[$j]] = [$items[$j], $items[$i]];
        }
        return $items;
    }

    // ── Snippets ──────────────────────────────────────────────────────────

    private function buildSnippets(SeededRng $rng): array
    {
        $n = [
            'found'   => $rng->ident(),
            'overlay' => $rng->ident(),
            'btns'    => $rng->ident(),
            'txt'     => $rng->ident(),
            'el'      => $rng->ident(),
            'cont'    => $rng->ident(),
            'tog'     => $rng->ident(),
            'lab'     => $rng->ident(),
            'i'       => $rng->ident(),
            'b'       => $rng->ident(),
            'r'       => $rng->ident(),
            's'       => $rng->ident(),
        ];
        $pad = fn() => $rng->padding();

        // ─────────────────────────────────────────────────────────────────
        // dismiss_modals
        // ─────────────────────────────────────────────────────────────────
        $dismissModals = <<<JS
(function(){
  {$pad()}
  var LABELS=["ok","okay","got it","continue","dismiss","close","accept","agree","confirm","done","next","allow","i understand","understood","skip"];
  var CLOSE_RE=[/^[xX]$/,/^close$/i,/^dismiss$/i];
  var OV_SEL=["[role='dialog']","[role='alertdialog']","[aria-modal='true']",".modal","[class*='modal']","[class*='dialog']","[class*='overlay']","[class*='popup']","[class*='alert']"];
  function isClose({$n['el']}){
    var a=({$n['el']}.getAttribute("aria-label")||"").trim();
    var t=({$n['el']}.getAttribute("title")||"").trim();
    var x=({$n['el']}.innerText||{$n['el']}.textContent||"").trim();
    return CLOSE_RE.some(function(p){return p.test(a)||p.test(t)||p.test(x);});
  }
  var {$n['found']}=false;
  for(var si=0;si<OV_SEL.length;si++){
    var ovs=Array.from(document.querySelectorAll(OV_SEL[si]));
    for(var oi=0;oi<ovs.length;oi++){
      var {$n['overlay']}=ovs[oi];
      var {$n['s']}=window.getComputedStyle({$n['overlay']});
      if({$n['s']}.display==="none"||{$n['s']}.visibility==="hidden"||{$n['s']}.opacity==="0") continue;
      var {$n['r']}={$n['overlay']}.getBoundingClientRect();
      if({$n['r']}.width===0||{$n['r']}.height===0) continue;
      var {$n['btns']}=Array.from({$n['overlay']}.querySelectorAll("button,a[role='button'],[role='button']"));
      for(var bi=0;bi<{$n['btns']}.length;bi++){
        var {$n['txt']}=({$n['btns']}[bi].innerText||{$n['btns']}[bi].textContent||"").trim().toLowerCase();
        if(LABELS.some(function(l){return {$n['txt']}.includes(l);})){
          {$n['btns']}[bi].click();{$n['found']}=true;break;
        }
      }
      if(!{$n['found']}){for(var bi2=0;bi2<{$n['btns']}.length;bi2++){if(isClose({$n['btns']}[bi2])){{$n['btns']}[bi2].click();{$n['found']}=true;break;}}}
      if(!{$n['found']}&&{$n['btns']}.length===1){{$n['btns']}[0].click();{$n['found']}=true;}
      if({$n['found']}) break;
    }
    if({$n['found']}) break;
  }
  return {$n['found']};
})()
JS;

        // ─────────────────────────────────────────────────────────────────
        // find_option_buttons  — "Want to add something?" screen
        // ─────────────────────────────────────────────────────────────────
        $findOptionButtons = <<<JS
(function(){
  {$pad()}
  var PROMPTS=["want to add","add something","choose an option","select an option","pick a style","add a lens","get started","customize","try it"];
  var all=Array.from(document.querySelectorAll("*"));
  var {$n['cont']}=null;
  for(var {$n['i']}=0;{$n['i']}<all.length;{$n['i']}++){
    var {$n['el']}=all[{$n['i']}];
    if({$n['el']}.children.length===0&&{$n['el']}.innerText){
      var low={$n['el']}.innerText.toLowerCase();
      if(PROMPTS.some(function(p){return low.includes(p);})){
        {$n['cont']}={$n['el']}.parentElement&&{$n['el']}.parentElement.parentElement?{$n['el']}.parentElement.parentElement:({$n['el']}.parentElement||{$n['el']});
        break;
      }
    }
  }
  if(!{$n['cont']}){
    var ab=Array.from(document.querySelectorAll("button")).filter(function({$n['b']}){
      var {$n['r']}={$n['b']}.getBoundingClientRect();
      return !{$n['b']}.disabled&&{$n['r']}.width>60&&{$n['r']}.height>30&&{$n['r']}.top>100;
    });
    if(ab.length>0&&ab.length<10)
      return{found:true,buttons:ab.map(function({$n['b']}){return{text:{$n['b']}.innerText.trim(),disabled:{$n['b']}.disabled,ariaDisabled:{$n['b']}.getAttribute("aria-disabled"),classes:{$n['b']}.className};})};
    return{found:false,buttons:[]};
  }
  var {$n['btns']}=Array.from({$n['cont']}.querySelectorAll("button"));
  if({$n['btns']}.length===0&&{$n['cont']}.parentElement)
    {$n['btns']}=Array.from({$n['cont']}.parentElement.querySelectorAll("button"));
  return{found:true,buttons:{$n['btns']}.map(function({$n['b']}){return{text:{$n['b']}.innerText.trim(),disabled:{$n['b']}.disabled,ariaDisabled:{$n['b']}.getAttribute("aria-disabled"),classes:{$n['b']}.className};})};
})()
JS;

        // ─────────────────────────────────────────────────────────────────
        // page_state  — generic snapshot for activity detection
        // ─────────────────────────────────────────────────────────────────
        $pageState = <<<JS
({
  url:location.href,
  bodyText:document.body.innerText.slice(0,300),
  loadingCount:document.querySelectorAll("[class*='loading'],[class*='spinner'],[class*='progress']").length,
  hasGenerating:document.body.innerText.toLowerCase().includes("generat"),
  hasProcessing:document.body.innerText.toLowerCase().includes("process"),
  hasCreating:document.body.innerText.toLowerCase().includes("creat")
})
JS;

        // ─────────────────────────────────────────────────────────────────
        // click_button_exact_text
        // ─────────────────────────────────────────────────────────────────
        $clickButtonExact = <<<JS
(function({$n['txt']}){
  var {$n['btns']}=Array.from(document.querySelectorAll("button"));
  var t={$n['btns']}.find(function({$n['b']}){return {$n['b']}.innerText.trim()==={$n['txt']}&&!{$n['b']}.disabled;});
  if(t)t.click();
})({{TEXT}})
JS;

        // ─────────────────────────────────────────────────────────────────
        // STEP 3 — click_publish_lens_button
        // Clicks the "Publish Lens" button on the /chat/... page.
        // This button is ENABLED (no disabled attr, fill="#444546").
        // Selector: any visible button whose text is exactly "Publish Lens"
        // ─────────────────────────────────────────────────────────────────
        $clickPublishLensButton = <<<JS
(function(){
  {$pad()}
  var {$n['btns']}=Array.from(document.querySelectorAll("button"));
  for(var {$n['i']}=0;{$n['i']}<{$n['btns']}.length;{$n['i']}++){
    var {$n['b']}={$n['btns']}[{$n['i']}];
    var {$n['txt']}=({$n['b']}.innerText||{$n['b']}.textContent||"").trim().toLowerCase();
    var {$n['s']}=window.getComputedStyle({$n['b']});
    var {$n['r']}={$n['b']}.getBoundingClientRect();
    if(!{$n['b']}.disabled&&{$n['s']}.display!=="none"&&{$n['s']}.visibility!=="hidden"&&{$n['r']}.width>0&&{$n['r']}.height>0&&({$n['txt']}==="publish lens"||{$n['txt']}==="publish")){
      {$n['b']}.click();
      return true;
    }
  }
  return false;
})()
JS;

        // ─────────────────────────────────────────────────────────────────
        // STEP 4a — check_publish_page_ready
        // Returns true when we are on the /publish URL and the
        // Lens+ Payouts checkbox is present in the DOM.
        // ─────────────────────────────────────────────────────────────────
        $checkPublishPageReady = <<<JS
(function(){
  {$pad()}
  var onPublishPage=location.href.includes("/publish");
  var hasCheckbox=!!document.querySelector("input[aria-label*='Lens+ Payouts'],input[aria-label*='Enroll']");
  var hasLensPlus=document.body.innerText.includes("Lens+ Payouts")||document.body.innerText.includes("Lens Creator Rewards");
  return{onPublishPage:onPublishPage,hasCheckbox:hasCheckbox,hasLensPlus:hasLensPlus,ready:onPublishPage&&(hasCheckbox||hasLensPlus)};
})()
JS;

        // ─────────────────────────────────────────────────────────────────
        // STEP 4b — enable_lens_payout_checkbox
        // Finds the "Enroll in Lens+ Payouts" checkbox by aria-label and
        // checks it if not already checked. Clicks the wrapping <label>
        // so React state fires correctly.
        // ─────────────────────────────────────────────────────────────────
        $enableLensPayoutCheckbox = <<<JS
(function(){
  {$pad()}
  // Try aria-label variants
  var LABELS=["Enroll in Lens+ Payouts","Lens+ Payouts","Enroll","Lens Creator Rewards"];
  var cb=null;
  for(var {$n['i']}=0;{$n['i']}<LABELS.length;{$n['i']}++){
    cb=document.querySelector("input[aria-label*='"+LABELS[{$n['i']}]+"']");
    if(cb) break;
  }
  if(!cb){
    // Fallback: find by visible text then walk to checkbox
    var all=Array.from(document.querySelectorAll("span,label,div,p"));
    for(var {$n['i']}=0;{$n['i']}<all.length;{$n['i']}++){
      var t=(all[{$n['i']}].innerText||"").trim();
      if(t==="Lens+ Payouts"||t==="Lens Creator Rewards"){
        var par=all[{$n['i']}].closest("div");
        for(var j=0;j<6&&par;j++){
          cb=par.querySelector("input[type='checkbox']");
          if(cb) break;
          par=par.parentElement;
        }
        break;
      }
    }
  }
  if(!cb) return{found:false,checked:false};
  var alreadyOn=cb.checked;
  if(!alreadyOn){
    var lbl=cb.closest("label")||cb.parentElement;
    if(lbl&&lbl.tagName==="LABEL"){lbl.click();}
    else{cb.click();}
    cb.dispatchEvent(new Event("change",{bubbles:true}));
  }
  return{found:true,checked:cb.checked,wasAlreadyOn:alreadyOn};
})()
JS;

        // ─────────────────────────────────────────────────────────────────
        // STEP 4c — preview_status
        // ─────────────────────────────────────────────────────────────────
        $previewStatus = <<<JS
(function(){
  {$pad()}
  var t=document.body.innerText.toLowerCase();
  return{
    hasGeneratingPreview:t.includes("generating preview")||t.includes("creating preview"),
    hasVideoSrc:Array.from(document.querySelectorAll("video")).some(function(v){return v.src||v.querySelector("source");}),
    hasThumbnail:!!document.querySelector("[class*='preview'][class*='thumb']"),
    hasPreviewReady:t.includes("preview ready"),
    loadingSpinners:document.querySelectorAll("[class*='loading'],[class*='spinner'],[class*='progress']").length
  };
})()
JS;

        // ─────────────────────────────────────────────────────────────────
        // STEP 5 — final_publish_button_state
        // Checks the "Publish" button inside div.w0 on the /publish page.
        // Returns found, disabled, visible.
        // ─────────────────────────────────────────────────────────────────
        $finalPublishButtonState = <<<JS
(function(){
  {$pad()}
  // Primary: div.w0 button (exact new Snapchat publish page structure)
  var SELS=["div.w0 button","div.u0 button","main button","button"];
  for(var si=0;si<SELS.length;si++){
    var cands=Array.from(document.querySelectorAll(SELS[si]));
    for(var {$n['i']}=0;{$n['i']}<cands.length;{$n['i']}++){
      var {$n['b']}=cands[{$n['i']}];
      var {$n['txt']}=({$n['b']}.innerText||{$n['b']}.textContent||"").trim().toLowerCase();
      if({$n['txt']}==="publish"||{$n['txt']}==="publish lens"){
        var {$n['s']}=window.getComputedStyle({$n['b']});
        var {$n['r']}={$n['b']}.getBoundingClientRect();
        return{
          found:true,
          disabled:{$n['b']}.disabled||{$n['b']}.getAttribute("aria-disabled")==="true"||{$n['b']}.classList.contains("disabled"),
          visible:{$n['s']}.display!=="none"&&{$n['s']}.visibility!=="hidden"&&{$n['r']}.width>0&&{$n['r']}.height>0,
          classes:{$n['b']}.className
        };
      }
    }
  }
  return{found:false,disabled:true,visible:false};
})()
JS;

        // ─────────────────────────────────────────────────────────────────
        // STEP 5 — click_final_publish_button
        // Force-removes disabled state then fires full synthetic click chain.
        // ─────────────────────────────────────────────────────────────────
        $clickFinalPublishButton = <<<JS
(function(){
  {$pad()}
  function forceClick({$n['b']}){
    {$n['b']}.disabled=false;
    {$n['b']}.removeAttribute("disabled");
    {$n['b']}.classList.remove("disabled","k0");
    {$n['b']}.removeAttribute("aria-disabled");
    [{$n['b']}].forEach(function(el){
      ["mousedown","mouseup","click"].forEach(function(ev){
        el.dispatchEvent(new MouseEvent(ev,{bubbles:true,cancelable:true}));
      });
    });
    {$n['b']}.click();
    return true;
  }
  var SELS=["div.w0 button","div.u0 button","main button","button"];
  for(var si=0;si<SELS.length;si++){
    var cands=Array.from(document.querySelectorAll(SELS[si]));
    for(var {$n['i']}=0;{$n['i']}<cands.length;{$n['i']}++){
      var {$n['b']}=cands[{$n['i']}];
      var {$n['txt']}=({$n['b']}.innerText||{$n['b']}.textContent||"").trim().toLowerCase();
      var {$n['s']}=window.getComputedStyle({$n['b']});
      var {$n['r']}={$n['b']}.getBoundingClientRect();
      if(({$n['txt']}==="publish"||{$n['txt']}==="publish lens")&&{$n['s']}.display!=="none"&&{$n['s']}.visibility!=="hidden"&&{$n['r']}.width>0&&{$n['r']}.height>0){
        return forceClick({$n['b']});
      }
    }
  }
  return false;
})()
JS;

        // ─────────────────────────────────────────────────────────────────
        // generation_state  — detect if lens is still generating
        // ─────────────────────────────────────────────────────────────────
        $generationState = <<<JS
(function(){
  var t=document.body.innerText.toLowerCase();
  return{
    stillGenerating:t.includes("generat")||t.includes("process")||t.includes("loading")||document.querySelectorAll("[class*='loading'],[class*='spinner']").length>0,
    hasError:t.includes("something went wrong")||t.includes("failed to generate")
  };
})()
JS;

        // ─────────────────────────────────────────────────────────────────
        // success_text_check / error_text_check
        // ─────────────────────────────────────────────────────────────────
        $successTextCheck = <<<JS
(function(){
  var t=document.body.innerText.toLowerCase();
  return t.includes("submitted")||t.includes("your lens is live")||t.includes("lens submitted")||t.includes("successfully published")||t.includes("published successfully")||t.includes("success");
})()
JS;

        $errorTextCheck = <<<JS
(function(){
  var t=document.body.innerText.toLowerCase();
  return t.includes("error")||t.includes("failed")||t.includes("try again");
})()
JS;

        // ─────────────────────────────────────────────────────────────────
        // click_link_or_button_containing_any
        // ─────────────────────────────────────────────────────────────────
        $clickLinkOrButtonAny = <<<JS
(function(terms){
  var els=Array.from(document.querySelectorAll("button,a"));
  for(var {$n['i']}=0;{$n['i']}<els.length;{$n['i']}++){
    var t=(els[{$n['i']}].innerText||"").toLowerCase();
    for(var j=0;j<terms.length;j++){if(t.includes(terms[j])){els[{$n['i']}].click();return true;}}
  }
  return false;
})({{TERMS}})
JS;

        return [
            // core
            'dismiss_modals'               => $dismissModals,
            'find_option_buttons'          => $findOptionButtons,
            'page_state'                   => $pageState,
            'click_button_exact_text'      => $clickButtonExact,
            'generation_state'             => $generationState,
            'success_text_check'           => $successTextCheck,
            'error_text_check'             => $errorTextCheck,
            'click_link_or_button_containing_any' => $clickLinkOrButtonAny,
            // step 3
            'click_publish_lens_button'    => $clickPublishLensButton,
            // step 4
            'check_publish_page_ready'     => $checkPublishPageReady,
            'enable_lens_payout_checkbox'  => $enableLensPayoutCheckbox,
            'preview_status'               => $previewStatus,
            // step 5
            'final_publish_button_state'   => $finalPublishButtonState,
            'click_final_publish_button'   => $clickFinalPublishButton,
        ];
    }
}

// ─────────────────────────────────────────────────────────────────────────────
// SeededRng — xorshift32 PRNG for per-session snippet variation
// ─────────────────────────────────────────────────────────────────────────────
class SeededRng
{
    private int $state;

    public function __construct(string $seed)
    {
        $hash        = crc32($seed);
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
        $len     = $this->intRange(3, 6);
        $out     = '_';
        for ($i = 0; $i < $len; $i++) {
            $out .= $letters[$this->intRange(0, 25)];
        }
        return $out;
    }

    public function padding(): string
    {
        return 'var ' . $this->ident() . '__ = ' . $this->intRange(1, 99999) . ';';
    }
}