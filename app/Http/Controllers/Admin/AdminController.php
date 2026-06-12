<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AdminController extends Controller
{
    // ── Dashboard ─────────────────────────────────────────────────────────

    public function dashboard()
    {
        $stats = [
            'total_users'         => User::where('is_admin', false)->count(),
            'active_subs'         => Subscription::where('status', 'active')
                                        ->where('expires_at', '>', now())->count(),
            'total_lenses'        => \App\Models\LensUpload::count(),
            'revenue_this_month' => Subscription::join('packages', 'subscriptions.package_id', '=', 'packages.id')
            ->whereMonth('subscriptions.created_at', now()->month)
            ->sum('packages.price'),
        ];

        $recentUsers = User::where('is_admin', false)->latest()->take(5)->get();
        $recentSubs  = Subscription::with(['user', 'package'])->latest()->take(5)->get();

        return view('admin.dashboard.index', compact('stats', 'recentUsers', 'recentSubs'));
    }

    // ── Users ─────────────────────────────────────────────────────────────

    public function users(Request $request)
    {
        $query = User::where('is_admin', false)->with('subscriptions');

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->latest()->paginate(20);
        return view('admin.users.index', compact('users'));
    }

    public function showUser(User $user)
    {
        $user->load(['subscriptions.package', 'apiKeys', 'lensUploads' => fn($q) => $q->latest()->take(20)]);
        return view('admin.users.show', compact('user'));
    }

    public function toggleUser(User $user)
    {
        $user->update(['is_active' => !$user->is_active]);
        $status = $user->is_active ? 'enabled' : 'disabled';
        return back()->with('success', "User {$user->name} has been {$status}.");
    }

    public function grantSubscription(Request $request, User $user)
    {
        $data = $request->validate([
            'package_id' => 'required|exists:packages,id',
        ]);

        $package = Package::find($data['package_id']);

        // Cancel any existing active subscription
        $user->subscriptions()->where('status', 'active')->update(['status' => 'cancelled']);

        Subscription::create([
            'user_id'           => $user->id,
            'package_id'        => $package->id,
            'status'            => 'active',
            'starts_at'         => now(),
            'expires_at'        => now()->addDays($package->duration_days),
            'lens_limit'        => $package->lens_limit,
            'lenses_used'       => 0,
            'payment_reference' => 'ADMIN-GRANT-' . strtoupper(uniqid()),
        ]);

        return back()->with('success', "Subscription granted: {$package->name}");
    }

    public function activateSubscription(Subscription $subscription)
    {
        if ($subscription->status !== 'pending') {
            return back()->with('error', 'Only pending package requests can be activated.');
        }

        $subscription->load(['user', 'package']);

        $subscription->user->subscriptions()
            ->where('status', 'active')
            ->where('id', '!=', $subscription->id)
            ->update(['status' => 'cancelled']);

        $subscription->update([
            'status'            => 'active',
            'starts_at'         => now(),
            'expires_at'        => now()->addDays($subscription->package->duration_days),
            'lens_limit'        => $subscription->package->lens_limit,
            'lenses_used'       => 0,
            'payment_reference' => 'ADMIN-ACTIVATED-' . strtoupper(uniqid()),
        ]);

        return back()->with('success', "{$subscription->package->name} activated for {$subscription->user->name}.");
    }

    // ── Packages ──────────────────────────────────────────────────────────

    public function packages()
    {
        $packages = Package::withCount('subscriptions')->get();
        return view('admin.packages.index', compact('packages'));
    }

    public function createPackage()
    {
        return view('admin.packages.create');
    }

    public function storePackage(Request $request)
    {
        $data = $request->validate([
            'name'          => 'required|string|max:100',
            'description'   => 'nullable|string',
            'price'         => 'required|numeric|min:0',
            'lens_limit'    => 'required|integer|min:1',
            'duration_days' => 'required|integer|min:1',
            'color'         => 'nullable|string|max:20',
            'features'      => 'nullable|string',
            'is_active'     => 'boolean',
        ]);

        // Parse features (newline-separated)
        if (!empty($data['features'])) {
            $data['features'] = array_filter(array_map('trim', explode("\n", $data['features'])));
        }

        $data['is_active'] = $request->boolean('is_active');

        Package::create($data);

        return redirect()->route('admin.packages')
            ->with('success', 'Package created successfully.');
    }

    public function editPackage(Package $package)
    {
        return view('admin.packages.create', compact('package'));
    }

    public function updatePackage(Request $request, Package $package)
    {
        $data = $request->validate([
            'name'          => 'required|string|max:100',
            'description'   => 'nullable|string',
            'price'         => 'required|numeric|min:0',
            'lens_limit'    => 'required|integer|min:1',
            'duration_days' => 'required|integer|min:1',
            'color'         => 'nullable|string|max:20',
            'features'      => 'nullable|string',
        ]);

        if (!empty($data['features'])) {
            $data['features'] = array_filter(array_map('trim', explode("\n", $data['features'])));
        }

        $data['is_active'] = $request->boolean('is_active');

        $package->update($data);

        return redirect()->route('admin.packages')
            ->with('success', 'Package updated.');
    }

    public function togglePackage(Package $package)
    {
        $package->update(['is_active' => !$package->is_active]);
        return back()->with('success', 'Package status updated.');
    }

    // ── Subscriptions ─────────────────────────────────────────────────────

    public function subscriptions(Request $request)
    {
        $subs = Subscription::with(['user', 'package'])
            ->latest()
            ->paginate(20);
        return view('admin.subscriptions.index', compact('subs'));
    }
}
