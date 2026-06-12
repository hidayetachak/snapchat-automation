@extends('layouts.app')
@section('title', 'Packages')
@section('page-title', 'Choose a Plan')

@section('content')
<div class="max-w-5xl">
    @if($subscription)
        <div class="card mb-6 flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-500">Current Plan</p>
                <p class="font-semibold text-gray-900 mt-0.5">{{ $subscription->package->name }}</p>
            </div>
            <div class="text-right">
                <span class="badge-green text-sm">Active</span>
                <p class="text-xs text-gray-400 mt-1">Expires {{ $subscription->expires_at->format('M d, Y') }}</p>
            </div>
        </div>
    @endif

    @if($pendingSubscription)
        <div class="card mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <p class="text-sm text-gray-500">Pending Request</p>
                <p class="font-semibold text-gray-900 mt-0.5">{{ $pendingSubscription->package->name }}</p>
                <p class="text-xs text-gray-400 mt-1">Contact admin to activate this package.</p>
            </div>
            <span class="badge-yellow text-sm">Waiting for admin</span>
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        @forelse($packages as $package)
            @php $isCurrent = $subscription?->package_id === $package->id; @endphp
            <div class="card relative flex flex-col {{ $isCurrent ? 'ring-2 ring-brand' : '' }}">
                @if($isCurrent)
                    <div class="absolute -top-3 left-1/2 -translate-x-1/2">
                        <span class="bg-brand text-white text-xs font-semibold px-3 py-1 rounded-full">Current Plan</span>
                    </div>
                @endif

                {{-- Color accent --}}
                <div class="w-10 h-10 rounded-xl mb-4 flex items-center justify-center"
                     style="background-color: {{ $package->color }}20;">
                    <div class="w-4 h-4 rounded-full" style="background-color: {{ $package->color }};"></div>
                </div>

                <h3 class="text-lg font-bold text-gray-900">{{ $package->name }}</h3>

                <div class="mt-3 mb-4">
                    <span class="text-3xl font-bold text-gray-900">${{ number_format($package->price, 2) }}</span>
                    <span class="text-gray-400 text-sm">/ {{ $package->duration_days }} days</span>
                </div>

                <p class="text-sm text-gray-500 mb-4">{{ $package->description }}</p>

                <ul class="space-y-2.5 mb-6 flex-1">
                    <li class="flex items-center gap-2 text-sm text-gray-700">
                        <svg class="w-4 h-4 text-green-500 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                        </svg>
                        <strong>{{ number_format($package->lens_limit) }}</strong> lens uploads for {{ $package->duration_days }} days
                    </li>
                    <li class="flex items-center gap-2 text-sm text-gray-700">
                        <svg class="w-4 h-4 text-green-500 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                        </svg>
                        {{ $package->duration_days }}-day access
                    </li>
                    @foreach((array)($package->features ?? []) as $feature)
                        <li class="flex items-center gap-2 text-sm text-gray-700">
                            <svg class="w-4 h-4 text-green-500 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                            </svg>
                            {{ $feature }}
                        </li>
                    @endforeach
                </ul>

                @if(!$isCurrent)
                    <form method="POST" action="{{ route('user.subscribe', $package) }}">
                        @csrf
                        <button type="submit"
                                onclick="return confirm('This will send a request to admin for {{ $package->name }}. Your package will not activate until admin approves it.')"
                                class="w-full py-3 rounded-xl font-semibold text-white text-sm transition"
                                style="background-color: {{ $package->color }};">
                            Request Activation
                        </button>
                    </form>
                @else
                    <div class="w-full py-3 rounded-xl font-semibold text-center text-sm bg-gray-100 text-gray-500">
                        Current Plan
                    </div>
                @endif
            </div>
        @empty
            <div class="col-span-3 text-center py-16 text-gray-400">
                <p class="text-lg font-medium">No packages available yet.</p>
                <p class="text-sm mt-1">Contact support for pricing information.</p>
            </div>
        @endforelse
    </div>
</div>
@endsection
