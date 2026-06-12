@extends('layouts.app')
@section('title', 'Change Password')
@section('page-title', 'Change Password')

@section('content')
<div class="max-w-xl space-y-6">
    <div class="hero-console reveal-up">
        <p class="text-xs text-gray-400 uppercase tracking-wide font-bold">Account security</p>
        <h2 class="text-3xl font-black tracking-tight text-gray-900 mt-2">Update your password</h2>
        <p class="text-sm text-gray-500 mt-2">
            Enter your current password first, then choose a new password with at least 8 characters.
        </p>
        <div class="pulse-line mt-5"></div>
    </div>

    <div class="card">
        @if($errors->any())
            <div class="mb-5 bg-red-50 border border-red-200 rounded-xl px-4 py-3 text-sm text-red-700">
                <ul class="space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('account.password.update') }}" class="space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1.5">Current Password</label>
                <input type="password" name="current_password" required
                       class="form-input" autocomplete="current-password">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1.5">New Password</label>
                <input type="password" name="password" required
                       class="form-input" autocomplete="new-password">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1.5">Confirm New Password</label>
                <input type="password" name="password_confirmation" required
                       class="form-input" autocomplete="new-password">
            </div>

            <button type="submit" class="btn-primary">
                Change Password
            </button>
        </form>
    </div>
</div>
@endsection
