@extends('layouts.app')
@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('content')
<div class="space-y-6">
    <section class="hero-console reveal-up">
        <div class="grid grid-cols-1 lg:grid-cols-5 gap-6 items-center">
            <div class="lg:col-span-3">
                <div class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-brand mb-4">
                    <span class="w-2 h-2 rounded-full bg-acid animate-pulse"></span>
                    Automation command center
                </div>
                <h2 class="text-3xl md:text-4xl font-black tracking-tight text-gray-900">
                    Snapchat lens uploads, running with precision.
                </h2>
                <p class="text-sm md:text-base text-gray-500 mt-3 max-w-2xl">
                    Monitor your plan, API access, upload capacity, and bot readiness from one high-speed console.
                </p>
                <div class="pulse-line mt-6 max-w-xl"></div>
            </div>
            <div class="lg:col-span-2 grid grid-cols-2 gap-3">
                <div class="rounded-2xl border border-gray-100 bg-white/5 p-4">
                    <p class="text-xs text-gray-400 uppercase tracking-wide">Plan State</p>
                    <p class="text-2xl font-black mt-1">{{ $subscription ? 'Live' : ($pendingSubscription ? 'Pending' : 'Idle') }}</p>
                </div>
                <div class="rounded-2xl border border-gray-100 bg-white/5 p-4">
                    <p class="text-xs text-gray-400 uppercase tracking-wide">API Signal</p>
                    <p class="text-2xl font-black mt-1">{{ $apiKey ? 'Ready' : 'Off' }}</p>
                </div>
                <div class="rounded-2xl border border-gray-100 bg-white/5 p-4 col-span-2">
                    <p class="text-xs text-gray-400 uppercase tracking-wide">Total Uploads</p>
                    <p class="text-4xl font-black mt-1 text-brand">{{ number_format($totalUploads) }}</p>
                </div>
            </div>
        </div>
    </section>

    @if($pendingSubscription && !$subscription)
        <div class="card border-amber-200">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <p class="text-xs text-gray-400 uppercase tracking-wide font-bold">Package request pending</p>
                    <h2 class="text-xl font-black text-gray-900 mt-1">{{ $pendingSubscription->package->name }}</h2>
                    <p class="text-sm text-gray-500 mt-1">
                        {{ number_format($pendingSubscription->package->lens_limit) }} lenses for
                        {{ $pendingSubscription->package->duration_days }} days. Contact admin to activate this package.
                    </p>
                </div>
                <span class="badge-yellow">Waiting for admin</span>
            </div>
        </div>
    @endif

    {{-- Stats cards --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        {{-- Subscription status --}}
        <div class="card metric-card">
            <div class="flex items-center justify-between mb-3">
                <p class="text-sm text-gray-500 font-medium">Subscription</p>
                @if($subscription)
                    <span class="badge-green">Active</span>
                @else
                    <span class="badge-red">None</span>
                @endif
            </div>
            @if($subscription)
                <p class="text-2xl font-black text-gray-900">{{ $subscription->package->name }}</p>
                <p class="text-xs text-gray-400 mt-1">Expires {{ $subscription->expires_at->format('M d, Y') }}</p>
            @else
                <p class="text-2xl font-black text-gray-400">No Plan</p>
                <a href="{{ route('user.packages') }}" class="text-xs text-brand font-medium mt-1 inline-block hover:underline">Request a plan →</a>
            @endif
        </div>

        {{-- Lenses remaining --}}
        <div class="card metric-card">
            <p class="text-sm text-gray-500 font-medium mb-3">Lenses This Month</p>
            @if($subscription)
                @php
                    $pct = $subscription->lens_limit > 0
                        ? round(($subscription->lenses_used / $subscription->lens_limit) * 100)
                        : 0;
                @endphp
                <p class="text-2xl font-black text-gray-900">
                    {{ $subscription->lenses_used }}
                    <span class="text-gray-400 font-normal text-base">/ {{ $subscription->lens_limit }}</span>
                </p>
                <div class="mt-3 h-2 bg-gray-100 rounded-full overflow-hidden">
                    <div class="h-full rounded-full transition-all
                        {{ $pct >= 90 ? 'bg-red-500' : ($pct >= 70 ? 'bg-amber-400' : 'bg-brand') }}"
                         style="width: {{ $pct }}%"></div>
                </div>
                <p class="text-xs text-gray-400 mt-1">{{ $subscription->lensesRemaining() }} remaining</p>
            @else
                <p class="text-xl font-bold text-gray-400">—</p>
            @endif
        </div>

        {{-- Total uploads --}}
        <div class="card metric-card">
            <p class="text-sm text-gray-500 font-medium mb-3">Total Uploads (All Time)</p>
            <p class="text-4xl font-black text-gray-900">{{ number_format($totalUploads) }}</p>
            <a href="{{ route('user.history') }}" class="text-xs text-brand font-medium mt-1 inline-block hover:underline">View history →</a>
        </div>
    </div>

    {{-- API Key quickview --}}
    <div class="card">
        <div class="flex items-center justify-between mb-4">
            <h2 class="font-semibold text-gray-900">Your API Key</h2>
            <a href="{{ route('user.api-keys') }}" class="text-sm text-brand hover:underline">Manage keys →</a>
        </div>
        @if($apiKey)
            <div class="flex items-center gap-3 bg-gray-50 rounded-xl p-4">
                <code class="flex-1 font-mono text-sm text-gray-700 truncate" id="apiKeyDisplay">
                    {{ substr($apiKey->key, 0, 8) }}••••••••••••••••••••••••••••••••••••••••
                </code>
                <button onclick="copyKey('{{ $apiKey->key }}')"
                        class="text-xs bg-white border border-gray-200 hover:bg-gray-50 text-gray-600 px-3 py-1.5 rounded-lg transition">
                    Copy
                </button>
            </div>
            <p class="text-xs text-gray-400 mt-2">Last used: {{ $apiKey->last_used_at?->diffForHumans() ?? 'Never' }}</p>
        @else
            <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 text-sm text-amber-800">
                @if($subscription)
                    No API key yet.
                    <a href="{{ route('user.api-keys') }}" class="font-medium underline">Generate one now →</a>
                @else
                    You need an active subscription to get an API key.
                    <a href="{{ route('user.packages') }}" class="font-medium underline">View packages →</a>
                @endif
            </div>
        @endif
    </div>

    {{-- Bot files --}}
    <div class="card">
        <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-5">
            <div>
                <p class="text-xs text-gray-400 uppercase tracking-wide font-bold">Bot download</p>
                <h2 class="font-semibold text-gray-900 mt-1">Download Bot Files</h2>
                <p class="text-sm text-gray-500 mt-2 max-w-2xl">
                    Download all three files and place them inside one folder on your computer. Run the installer first,
                    add your generated API key to the `.env` file, then start the bot.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ asset('assets/bot.jsc') }}" download class="btn-secondary text-sm">bot.jsc</a>
                <a href="{{ asset('assets/install.bat') }}" download class="btn-secondary text-sm">install.bat</a>
                <a href="{{ asset('assets/start.bat') }}" download class="btn-primary text-sm">start.bat</a>
            </div>
        </div>
    </div>

    {{-- Quick setup guide --}}
    <div class="card">
        <h2 class="font-semibold text-gray-900 mb-4">Quick Setup</h2>
        <ol class="space-y-4">
            @php
                $steps = [
                    ['done' => (bool)$subscription, 'title' => 'Activate a plan', 'desc' => 'Free trials activate on signup; paid plans are activated by admin.', 'link' => route('user.packages'), 'linkText' => 'Request plan'],
                    ['done' => (bool)$apiKey,        'title' => 'Generate your API key', 'desc' => 'Get your unique key to authenticate the bot.', 'link' => route('user.api-keys'), 'linkText' => 'Get key'],
                    ['done' => false,                 'title' => 'Download the bot files', 'desc' => 'Put bot.jsc, install.bat, and start.bat together in one folder.', 'link' => null, 'linkText' => null],
                    ['done' => false,                 'title' => 'Install the bot', 'desc' => 'Run install.bat first. After install, open the .env file and paste your generated API key.', 'link' => null, 'linkText' => null],
                    ['done' => false,                 'title' => 'Start the bot', 'desc' => 'Run start.bat to begin uploading lenses.', 'link' => null, 'linkText' => null],
                ];
            @endphp
            @foreach($steps as $i => $step)
                <li class="flex items-start gap-4">
                    <div class="w-7 h-7 rounded-full shrink-0 flex items-center justify-center text-sm font-bold mt-0.5
                        {{ $step['done'] ? 'bg-green-500 text-white' : 'bg-gray-100 text-gray-500' }}">
                        @if($step['done'])
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                            </svg>
                        @else
                            {{ $i + 1 }}
                        @endif
                    </div>
                    <div>
                        <p class="text-sm font-medium {{ $step['done'] ? 'line-through text-gray-400' : 'text-gray-900' }}">
                            {{ $step['title'] }}
                        </p>
                        <p class="text-xs text-gray-500 mt-0.5">{{ $step['desc'] }}</p>
                        @if($step['link'] && !$step['done'])
                            <a href="{{ $step['link'] }}" class="text-xs text-brand font-medium mt-1 inline-block hover:underline">
                                {{ $step['linkText'] }} →
                            </a>
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>
    </div>

    {{-- Recent uploads --}}
    @if($recentUploads->count())
        <div class="card">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-semibold text-gray-900">Recent Uploads</h2>
                <a href="{{ route('user.history') }}" class="text-sm text-brand hover:underline">View all →</a>
            </div>
            <div class="divide-y divide-gray-50">
                @foreach($recentUploads as $upload)
                    <div class="py-2.5 flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-700 font-medium">{{ $upload->lens_name ?? 'Unnamed Lens' }}</p>
                            <p class="text-xs text-gray-400">{{ $upload->created_at->diffForHumans() }} · {{ $upload->category ?? 'Unknown category' }}</p>
                        </div>
                        <span class="{{ $upload->success ? 'badge-green' : 'badge-red' }}">
                            {{ $upload->success ? 'Success' : 'Failed' }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

</div>

@push('scripts')
<script>
function copyKey(key) {
    navigator.clipboard.writeText(key).then(() => {
        const btn = event.target;
        btn.textContent = 'Copied!';
        btn.classList.add('text-green-600');
        setTimeout(() => { btn.textContent = 'Copy'; btn.classList.remove('text-green-600'); }, 2000);
    });
}
</script>
@endpush
@endsection
