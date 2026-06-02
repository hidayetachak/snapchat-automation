@extends('layouts.app')
@section('title', 'API Key')
@section('page-title', 'API Key')

@section('content')
<div class="max-w-2xl space-y-6">

    @if(!$subscription)
        <div class="card bg-amber-50 border-amber-200">
            <div class="flex items-start gap-3">
                <span class="text-2xl">⚠️</span>
                <div>
                    <p class="font-semibold text-amber-900">No Active Subscription</p>
                    <p class="text-sm text-amber-700 mt-1">You need an active subscription to use the API key.</p>
                    <a href="{{ route('user.packages') }}" class="btn-primary inline-block mt-3 text-sm">
                        Browse Packages
                    </a>
                </div>
            </div>
        </div>
    @endif

    {{-- Generate new key --}}
    @if($subscription)
        <div class="card">
            <h2 class="font-semibold text-gray-900 mb-4">Generate API Key</h2>
            <form method="POST" action="{{ route('user.api-keys.generate') }}">
                @csrf
                <div class="flex flex-col gap-3">
                    <div class="flex gap-3">
                        <input
                            type="text"
                            name="name"
                            placeholder="Key name (e.g. My Bot)"
                            value="{{ old('name') }}"
                            class="form-input flex-1"
                        >
                    </div>
                    <div class="flex items-center gap-3">
                        <label class="text-sm text-gray-600 whitespace-nowrap">
                            Wait between lenses:
                        </label>
                        <input
                            type="number"
                            name="wait_minutes"
                            min="1"
                            max="1440"
                            value="{{ old('wait_minutes', $apiKeys->where('is_active', true)->first()?->wait_minutes ?? 3) }}"
                            class="form-input w-24"
                        >
                        <span class="text-sm text-gray-500">minutes (1 – 1440)</span>
                    </div>
                    <div>
                        <button
                            type="submit"
                            onclick="return confirm('This will deactivate any existing key. Continue?')"
                            class="btn-primary"
                        >
                            Generate New Key
                        </button>
                        <p class="text-xs text-gray-400 mt-2">
                            ⚠️ Generating a new key will deactivate your previous key.
                        </p>
                    </div>
                </div>
            </form>
        </div>
    @endif

    {{-- Existing keys --}}
    <div class="card">
        <h2 class="font-semibold text-gray-900 mb-4">Your API Keys</h2>

        @forelse($apiKeys as $key)
            <div class="border border-gray-100 rounded-xl p-4 mb-3 last:mb-0
                {{ $key->is_active ? '' : 'opacity-50' }}">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 mb-1">
                            <p class="text-sm font-medium text-gray-800">{{ $key->name }}</p>
                            @if($key->is_active)
                                <span class="badge-green">Active</span>
                            @else
                                <span class="badge-gray">Revoked</span>
                            @endif
                        </div>
                        <div class="flex items-center gap-2 bg-gray-50 rounded-lg px-3 py-2">
                            <code class="font-mono text-xs text-gray-600 truncate flex-1" id="key-{{ $key->id }}">
                                {{ $key->is_active ? $key->key : substr($key->key, 0, 8) . '••••••••••••••••••••••••••' }}
                            </code>
                            @if($key->is_active)
                                <button onclick="copyKey('{{ $key->key }}', this)"
                                        class="text-xs text-gray-500 hover:text-brand transition shrink-0">
                                    Copy
                                </button>
                            @endif
                        </div>
                        <p class="text-xs text-gray-400 mt-1.5">
                            Created {{ $key->created_at->format('M d, Y') }}
                            &middot; Last used: {{ $key->last_used_at?->diffForHumans() ?? 'Never' }}
                            @if($key->is_active)
                                &middot; Wait: <strong>{{ $key->wait_minutes }} min</strong> between lenses
                            @endif
                        </p>
                    </div>
                    @if($key->is_active)
                        <form method="POST" action="{{ route('user.api-keys.revoke', $key) }}">
                            @csrf @method('DELETE')
                            <button type="submit"
                                    onclick="return confirm('Revoke this key? The bot will stop working.')"
                                    class="text-xs text-red-500 hover:text-red-700 font-medium mt-1">
                                Revoke
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <p class="text-sm text-gray-400 text-center py-8">No API keys yet. Generate one above.</p>
        @endforelse
    </div>

  

</div>

@push('scripts')
<script>
function copyKey(key, btn) {
    navigator.clipboard.writeText(key).then(() => {
        const original = btn.textContent;
        btn.textContent = '✓ Copied!';
        btn.classList.add('text-green-600');
        setTimeout(() => { btn.textContent = original; btn.classList.remove('text-green-600'); }, 2000);
    });
}
</script>
@endpush
@endsection