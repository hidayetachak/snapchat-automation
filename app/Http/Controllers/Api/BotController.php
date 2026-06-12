<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ApiKey;
use App\Models\LensUpload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BotController extends Controller
{
    /**
     * Middleware-like: resolve the API key and active subscription.
     */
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

        // Update last_used_at
        $apiKey->update(['last_used_at' => now()]);

        return [$apiKey, $subscription, null];
    }

    // ── GET /api/status ───────────────────────────────────────────────────

    /**
     * Check subscription status & remaining lenses.
     * Called by the bot at startup to verify the key is valid.
     */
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
            'lenses_remaining' => $subscription->lensesRemaining(),
            'days_remaining'   => now()->diffInDays($subscription->expires_at, false),
            'wait_minutes'     => $apiKey->wait_minutes,  
            ],
        ]);
    }

    // ── POST /api/lens/uploaded ───────────────────────────────────────────

    /**
     * Called by the bot after each successful lens upload.
     * Increments the counter and returns the updated remaining count.
     */
    public function lensUploaded(Request $request): JsonResponse
    {
        [$apiKey, $subscription, $errorResponse] = $this->resolveApiKey($request);
        if ($errorResponse) return $errorResponse;

        $user = $apiKey->user;

        // Check if there are any lenses left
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

        // Consume one lens slot
        $subscription->consumeLens();
        $subscription->refresh();

        // Log the upload
        LensUpload::create([
            'user_id'         => $user->id,
            'subscription_id' => $subscription->id,
            'lens_name'       => $request->input('lens_name'),
            'lens_url'        => $request->input('lens_url'),
            'category'        => $request->input('category'),
            'success'         => true,
            'ip_address'      => $request->ip(),
        ]);

        $remaining = $subscription->lensesRemaining();

        // Warning when getting low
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

    /**
     * Quick pre-flight check before starting a cycle.
     * Returns whether the user can still upload.
     */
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
}
