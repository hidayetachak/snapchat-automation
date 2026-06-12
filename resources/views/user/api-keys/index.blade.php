@extends('layouts.app')
@section('title', 'API Key')
@section('page-title', 'API Key')

@section('content')
<div class="space-y-6">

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

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
        <div class="xl:col-span-7 space-y-6">
            {{-- Generate new key --}}
            @if($subscription)
                <div class="card">
                    <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4 mb-5">
                        <div>
                            <p class="text-xs text-gray-400 uppercase tracking-wide font-bold">API access</p>
                            <h2 class="text-xl font-black text-gray-900 mt-1">Generate API Key</h2>
                        </div>
                        <span class="badge-green">Secure</span>
                    </div>

                    <form method="POST" action="{{ route('user.api-keys.generate') }}">
                        @csrf
                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-end">
                            <div class="lg:col-span-6">
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Key Name</label>
                                <input
                                    type="text"
                                    name="name"
                                    placeholder="e.g. Main Bot"
                                    value="{{ old('name') }}"
                                    class="form-input"
                                >
                            </div>
                            <div class="lg:col-span-3">
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Wait Minutes</label>
                                <input
                                    type="number"
                                    name="wait_minutes"
                                    min="1"
                                    max="1440"
                                    value="{{ old('wait_minutes', $apiKeys->where('is_active', true)->first()?->wait_minutes ?? 3) }}"
                                    class="form-input"
                                >
                            </div>
                            <div class="lg:col-span-3">
                                <button
                                    type="submit"
                                    onclick="return confirm('This will deactivate any existing key. Continue?')"
                                    class="btn-primary w-full"
                                >
                                    Generate
                                </button>
                            </div>
                        </div>
                        <p class="text-xs text-gray-400 mt-3">
                            Generating a new key will deactivate your previous active key. Wait range: 1 to 1440 minutes.
                        </p>
                    </form>
                </div>
            @endif

            {{-- Existing keys --}}
            <div class="card">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 mb-5">
                    <div>
                        <p class="text-xs text-gray-400 uppercase tracking-wide font-bold">Key vault</p>
                        <h2 class="text-xl font-black text-gray-900 mt-1">Your API Keys</h2>
                    </div>
                    <span class="badge-gray">{{ $apiKeys->count() }} total</span>
                </div>

                <div class="grid grid-cols-1 2xl:grid-cols-2 gap-3">
                    @forelse($apiKeys as $key)
                        <div class="border border-gray-100 rounded-xl p-4 {{ $key->is_active ? '' : 'opacity-60' }}">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2 mb-2">
                                        <p class="text-sm font-semibold text-gray-800 truncate">{{ $key->name }}</p>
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
                                    <p class="text-xs text-gray-400 mt-2">
                                        Created {{ $key->created_at->format('M d, Y') }}
                                        · Last used: {{ $key->last_used_at?->diffForHumans() ?? 'Never' }}
                                        @if($key->is_active)
                                            · Wait: <strong>{{ $key->wait_minutes }} min</strong>
                                        @endif
                                    </p>
                                </div>
                                @if($key->is_active)
                                    <form method="POST" action="{{ route('user.api-keys.revoke', $key) }}">
                                        @csrf @method('DELETE')
                                        <button type="submit"
                                                onclick="return confirm('Revoke this key? The bot will stop working.')"
                                                class="text-xs text-red-500 hover:text-red-700 font-medium">
                                            Revoke
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-gray-400 text-center py-8 2xl:col-span-2">No API keys yet. Generate one above.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="xl:col-span-5 space-y-6">
            <div class="card xl:sticky xl:top-24">
                <div class="flex flex-col gap-5">
                    <div>
                        <p class="text-xs text-gray-400 uppercase tracking-wide font-bold">Bot setup</p>
                        <h2 class="text-xl font-black text-gray-900 mt-1">Download and Connect the Bot</h2>
                        <p class="text-sm text-gray-500 mt-2">
                            Keep all three files in the same folder. Install first, add your API key to <code class="font-mono text-brand">.env</code>, then start.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 xl:grid-cols-1 2xl:grid-cols-3 gap-3">
                        <a href="{{ asset('assets/bot.jsc') }}" download class="btn-secondary text-sm">bot.jsc</a>
                        <a href="{{ asset('assets/install.bat') }}" download class="btn-secondary text-sm">install.bat</a>
                        <a href="{{ asset('assets/start.bat') }}" download class="btn-primary text-sm">start.bat</a>
                    </div>

                    <ol class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-1 gap-3">
                        <li class="rounded-xl border border-gray-100 bg-white/5 p-4">
                            <span class="badge-gray">1</span>
                            <p class="text-sm text-gray-500 mt-2">Create one folder and place <code class="font-mono text-brand">bot.jsc</code>, <code class="font-mono text-brand">install.bat</code>, and <code class="font-mono text-brand">start.bat</code> inside it.</p>
                        </li>
                        <li class="rounded-xl border border-gray-100 bg-white/5 p-4">
                            <span class="badge-gray">2</span>
                            <p class="text-sm text-gray-500 mt-2">Run <code class="font-mono text-brand">install.bat</code> to install the script files.</p>
                        </li>
                        <li class="rounded-xl border border-gray-100 bg-white/5 p-4">
                            <span class="badge-gray">3</span>
                            <p class="text-sm text-gray-500 mt-2">Open the <code class="font-mono text-brand">.env</code> file and paste the API key you generated on this page.</p>
                        </li>
                        <li class="rounded-xl border border-gray-100 bg-white/5 p-4">
                            <span class="badge-gray">4</span>
                            <p class="text-sm text-gray-500 mt-2">Run <code class="font-mono text-brand">start.bat</code> to start the bot.</p>
                        </li>
                    </ol>
                </div>
            </div>
        </div>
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
