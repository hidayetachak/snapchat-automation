<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\ApiKey;
use App\Models\Package;
use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $subscription = $user->activeSubscription()?->load('package');
        $apiKey = $user->activeApiKey();
        $recentUploads = $user->lensUploads()->latest()->take(10)->get();
        $totalUploads = $user->lensUploads()->count();

        return view('user.dashboard.index', compact(
            'user', 'subscription', 'apiKey', 'recentUploads', 'totalUploads'
        ));
    }

    // ── API Keys ──────────────────────────────────────────────────────────

    public function apiKeys()
    {
        $user = Auth::user();
        $apiKeys = $user->apiKeys()->latest()->get();
        $subscription = $user->activeSubscription();

        return view('user.api-keys.index', compact('apiKeys', 'subscription'));
    }

    public function generateApiKey(Request $request)
    {
        $request->validate([
            'name'         => 'nullable|string|max:100',
            'wait_minutes' => 'nullable|integer|min:1|max:1440',
        ]);

        $user = Auth::user();

        if (!$user->hasActiveSubscription()) {
            return back()->with('error', 'You need an active subscription to generate an API key.');
        }

        // Deactivate all existing keys
        $user->apiKeys()->update(['is_active' => false]);

        // Create fresh key
        $key = ApiKey::create([
            'user_id'      => $user->id,
            'key'          => ApiKey::generate(),
            'name'         => $request->input('name') ?: 'My Bot',
            'wait_minutes' => (int) $request->input('wait_minutes', 3),
            'is_active'    => true,
        ]);

        return back()->with('success', 'New API key generated: ' . $key->key);
    }

    public function revokeApiKey(ApiKey $apiKey)
    {
        if ($apiKey->user_id !== Auth::id()) {
            abort(403);
        }

        $apiKey->update(['is_active' => false]);
        return back()->with('success', 'API key revoked.');
    }

    // ── Packages / Subscribe ──────────────────────────────────────────────

    public function packages()
    {
        $packages = Package::where('is_active', true)->get();
        $subscription = Auth::user()->activeSubscription()?->load('package');

        return view('user.packages.index', compact('packages', 'subscription'));
    }

    public function subscribe(Request $request, Package $package)
    {
        $user = Auth::user();

        if (!$package->is_active) {
            return back()->with('error', 'This package is no longer available.');
        }

        // Cancel existing subscription
        $existing = $user->activeSubscription();
        if ($existing) {
            $existing->update(['status' => 'cancelled']);
        }

      
        Subscription::create([
            'user_id'           => $user->id,
            'package_id'        => $package->id,
            'status'            => 'active',
            'starts_at'         => now(),
            'expires_at'        => now()->addDays($package->duration_days),
            'lens_limit'        => $package->lens_limit,
            'lenses_used'       => 0,
            'payment_reference' => 'MANUAL-' . strtoupper(uniqid()),
        ]);

        return redirect()->route('user.api-keys')
            ->with('success', "Subscribed to {$package->name}! Generate your API key below.");
    }

    public function uploadHistory()
    {
        $uploads = Auth::user()->lensUploads()->latest()->paginate(20);
        return view('user.dashboard.history', compact('uploads'));
    }
}