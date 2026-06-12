@extends('layouts.app')
@section('title', $user->name)
@section('page-title', $user->name)

@section('content')
<div class="space-y-6 max-w-4xl">

    <a href="{{ route('admin.users') }}" class="text-sm text-brand hover:underline">← Back to Users</a>

    {{-- User info --}}
    <div class="grid grid-cols-2 gap-5">
        <div class="card">
            <h2 class="font-semibold text-gray-900 mb-4">User Info</h2>
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-gray-500">Name</dt><dd class="font-medium">{{ $user->name }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Email</dt><dd class="font-medium">{{ $user->email }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Joined</dt><dd class="font-medium">{{ $user->created_at->format('M d, Y') }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Status</dt>
                    <dd><span class="{{ $user->is_active ? 'badge-green' : 'badge-red' }}">{{ $user->is_active ? 'Active' : 'Disabled' }}</span></dd>
                </div>
            </dl>
            <form method="POST" action="{{ route('admin.users.toggle', $user) }}" class="mt-4">
                @csrf
                <button type="submit" class="{{ $user->is_active ? 'btn-danger' : 'btn-primary' }} text-sm">
                    {{ $user->is_active ? 'Disable Account' : 'Enable Account' }}
                </button>
            </form>
        </div>

        {{-- Grant subscription --}}
        <div class="card">
            <h2 class="font-semibold text-gray-900 mb-4">Activate Package</h2>
            <form method="POST" action="{{ route('admin.users.grant-sub', $user) }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Package</label>
                    <select name="package_id" class="form-input">
                        @foreach(\App\Models\Package::where('is_active', true)->get() as $pkg)
                            <option value="{{ $pkg->id }}">{{ $pkg->name }} — {{ $pkg->lens_limit }} lenses / {{ $pkg->duration_days }} days</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn-primary text-sm">Activate Package</button>
            </form>
        </div>
    </div>

    {{-- Subscriptions --}}
    <div class="card">
        <h2 class="font-semibold text-gray-900 mb-4">Subscriptions</h2>
        @forelse($user->subscriptions as $sub)
            <div class="flex items-center justify-between py-3 border-b border-gray-50 last:border-0">
                <div>
                    <p class="text-sm font-medium">{{ $sub->package->name }}</p>
                    <p class="text-xs text-gray-400">
                        @if($sub->status === 'pending')
                            Starts after admin activation
                        @else
                            {{ $sub->starts_at->format('M d, Y') }} → {{ $sub->expires_at->format('M d, Y') }}
                        @endif
                        · {{ $sub->lenses_used }}/{{ $sub->lens_limit }} lenses used
                    </p>
                </div>
                <span class="@if($sub->status === 'active' && $sub->expires_at > now()) badge-green @elseif($sub->status === 'cancelled') badge-red @else badge-yellow @endif">
                    {{ ucfirst($sub->status) }}
                </span>
            </div>
        @empty
            <p class="text-sm text-gray-400">No subscriptions.</p>
        @endforelse
    </div>

    {{-- API Keys --}}
    <div class="card">
        <h2 class="font-semibold text-gray-900 mb-4">API Keys</h2>
        @forelse($user->apiKeys as $key)
            <div class="py-2.5 border-b border-gray-50 last:border-0">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium">{{ $key->name }}</p>
                        <code class="text-xs text-gray-400 font-mono">{{ substr($key->key, 0, 16) }}••••</code>
                        <p class="text-xs text-gray-400">Last used: {{ $key->last_used_at?->diffForHumans() ?? 'Never' }}</p>
                    </div>
                    <span class="{{ $key->is_active ? 'badge-green' : 'badge-gray' }}">
                        {{ $key->is_active ? 'Active' : 'Revoked' }}
                    </span>
                </div>
            </div>
        @empty
            <p class="text-sm text-gray-400">No API keys.</p>
        @endforelse
    </div>

    {{-- Recent uploads --}}
    <div class="card">
        <h2 class="font-semibold text-gray-900 mb-4">Recent Uploads (last 20)</h2>
        @forelse($user->lensUploads as $upload)
            <div class="py-2.5 border-b border-gray-50 last:border-0 flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-700">{{ $upload->lens_name ?? '—' }}</p>
                    <p class="text-xs text-gray-400">{{ $upload->category ?? '—' }} · {{ $upload->created_at->format('M d, Y H:i') }}</p>
                </div>
                <span class="{{ $upload->success ? 'badge-green' : 'badge-red' }}">
                    {{ $upload->success ? 'OK' : 'Fail' }}
                </span>
            </div>
        @empty
            <p class="text-sm text-gray-400">No uploads yet.</p>
        @endforelse
    </div>

</div>
@endsection
