@extends('layouts.app')
@section('title', 'Admin Dashboard')
@section('page-title', 'Admin Dashboard')

@section('content')
<div class="space-y-6">

    {{-- Stat cards --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-5">
        @php
            $cards = [
                ['label' => 'Total Users',       'value' => number_format($stats['total_users']),        'color' => 'text-blue-600',   'bg' => 'bg-blue-50'],
                ['label' => 'Active Subs',        'value' => number_format($stats['active_subs']),        'color' => 'text-green-600',  'bg' => 'bg-green-50'],
                ['label' => 'Total Lenses',       'value' => number_format($stats['total_lenses']),       'color' => 'text-purple-600', 'bg' => 'bg-purple-50'],
                ['label' => 'Revenue (This Month)','value' => '$' . number_format($stats['revenue_this_month'], 2), 'color' => 'text-amber-600', 'bg' => 'bg-amber-50'],
            ];
        @endphp
        @foreach($cards as $card)
            <div class="card">
                <div class="flex items-center justify-between mb-3">
                    <p class="text-xs text-gray-500 font-medium uppercase tracking-wide">{{ $card['label'] }}</p>
                    <div class="w-8 h-8 rounded-lg {{ $card['bg'] }} flex items-center justify-center">
                        <div class="w-3 h-3 rounded-full {{ str_replace('text-', 'bg-', $card['color']) }}"></div>
                    </div>
                </div>
                <p class="text-2xl font-bold {{ $card['color'] }}">{{ $card['value'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        {{-- Recent users --}}
        <div class="card">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-semibold text-gray-900">Recent Users</h2>
                <a href="{{ route('admin.users') }}" class="text-sm text-brand hover:underline">View all →</a>
            </div>
            <div class="divide-y divide-gray-50">
                @foreach($recentUsers as $user)
                    <div class="py-3 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 bg-brand/10 rounded-full flex items-center justify-center text-brand font-semibold text-sm">
                                {{ strtoupper(substr($user->name, 0, 1)) }}
                            </div>
                            <div>
                                <p class="text-sm font-medium text-gray-800">{{ $user->name }}</p>
                                <p class="text-xs text-gray-400">{{ $user->email }}</p>
                            </div>
                        </div>
                        <span class="{{ $user->is_active ? 'badge-green' : 'badge-red' }}">
                            {{ $user->is_active ? 'Active' : 'Disabled' }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Recent subscriptions --}}
        <div class="card">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-semibold text-gray-900">Recent Subscriptions</h2>
                <a href="{{ route('admin.subscriptions') }}" class="text-sm text-brand hover:underline">View all →</a>
            </div>
            <div class="divide-y divide-gray-50">
                @foreach($recentSubs as $sub)
                    <div class="py-3 flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-800">{{ $sub->user->name }}</p>
                            <p class="text-xs text-gray-400">{{ $sub->package->name }} · {{ $sub->lenses_used }}/{{ $sub->lens_limit }} lenses</p>
                        </div>
                        <span class="@if($sub->status === 'active' && $sub->expires_at > now()) badge-green @elseif($sub->status === 'cancelled') badge-red @else badge-yellow @endif">
                            {{ ucfirst($sub->status) }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

</div>
@endsection