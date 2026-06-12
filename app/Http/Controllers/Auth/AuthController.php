<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        if (!Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Invalid credentials.'])->withInput();
        }

        $user = Auth::user();

        if (!$user->is_active) {
            Auth::logout();
            return back()->withErrors(['email' => 'Your account is disabled.']);
        }

        $request->session()->regenerate();

        return $user->is_admin
            ? redirect()->route('admin.dashboard')
            : redirect()->route('user.dashboard');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users',
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = User::create([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        $trialPackage = Package::where('is_active', true)
            ->where('price', 0)
            ->orderByDesc('lens_limit')
            ->first();

        if ($trialPackage) {
            Subscription::create([
                'user_id'           => $user->id,
                'package_id'        => $trialPackage->id,
                'status'            => 'active',
                'starts_at'         => now(),
                'expires_at'        => now()->addDays($trialPackage->duration_days),
                'lens_limit'        => $trialPackage->lens_limit,
                'lenses_used'       => 0,
                'payment_reference' => 'FREE-TRIAL-' . strtoupper(uniqid()),
            ]);
        }

        Auth::login($user);

        return redirect()->route('user.dashboard')
            ->with(
                $trialPackage ? 'success' : 'error',
                $trialPackage
                    ? "Your free trial is active with {$trialPackage->lens_limit} lenses for {$trialPackage->duration_days} days."
                    : 'Account created. Ask an admin to activate your free trial package.'
            );
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }

    public function showChangePassword()
    {
        return view('auth.change-password');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'confirmed', Password::min(8)],
        ]);

        $request->user()->update([
            'password' => Hash::make($data['password']),
        ]);

        return back()->with('success', 'Password changed successfully.');
    }
}
