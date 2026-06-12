@extends('layouts.app')
@section('title', 'Subscriptions')
@section('page-title', 'All Subscriptions')

@section('content')
<div class="card overflow-x-auto">
    <table class="w-full text-sm">
        <thead>
            <tr class="border-b border-gray-100 text-left text-xs font-semibold text-gray-400 uppercase tracking-wide">
                <th class="pb-3 pr-4">User</th>
                <th class="pb-3 pr-4">Package</th>
                <th class="pb-3 pr-4">Usage</th>
                <th class="pb-3 pr-4">Expires</th>
                <th class="pb-3 pr-4">Status</th>
                <th class="pb-3">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
            @forelse($subs as $sub)
                <tr class="hover:bg-gray-50/50 transition">
                    <td class="py-3 pr-4">
                        <p class="font-medium text-gray-800">{{ $sub->user->name }}</p>
                        <p class="text-xs text-gray-400">{{ $sub->user->email }}</p>
                    </td>
                    <td class="py-3 pr-4 font-medium">{{ $sub->package->name }}</td>
                    <td class="py-3 pr-4">
                        <div class="flex items-center gap-2">
                            <div class="w-20 h-1.5 bg-gray-100 rounded-full overflow-hidden">
                                @php $pct = $sub->lens_limit > 0 ? ($sub->lenses_used / $sub->lens_limit) * 100 : 0; @endphp
                                <div class="h-full rounded-full {{ $pct >= 90 ? 'bg-red-500' : ($pct >= 70 ? 'bg-amber-400' : 'bg-brand') }}"
                                     style="width: {{ min($pct, 100) }}%"></div>
                            </div>
                            <span class="text-xs text-gray-500">{{ $sub->lenses_used }}/{{ $sub->lens_limit }}</span>
                        </div>
                    </td>
                    <td class="py-3 pr-4 text-xs text-gray-500">
                        {{ $sub->status === 'pending' ? 'After activation' : $sub->expires_at->format('M d, Y') }}
                    </td>
                    <td class="py-3">
                        <span class="@if($sub->status === 'active' && $sub->expires_at > now()) badge-green @elseif($sub->status === 'cancelled') badge-red @else badge-yellow @endif">
                            {{ ucfirst($sub->status) }}
                        </span>
                    </td>
                    <td class="py-3">
                        @if($sub->status === 'pending')
                            <form method="POST" action="{{ route('admin.subscriptions.activate', $sub) }}">
                                @csrf
                                <button type="submit"
                                        onclick="return confirm('Activate {{ $sub->package->name }} for {{ $sub->user->name }}?')"
                                        class="btn-primary text-xs">
                                    Activate
                                </button>
                            </form>
                        @else
                            <span class="text-xs text-gray-400">—</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-12 text-center text-gray-400">No subscriptions yet.</td></tr>
            @endforelse
        </tbody>
    </table>
    @if($subs->hasPages())
        <div class="mt-4 border-t border-gray-100 pt-4">{{ $subs->links() }}</div>
    @endif
</div>
@endsection
