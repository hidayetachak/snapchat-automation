@extends('layouts.app')
@section('title', 'Packages')
@section('page-title', 'Manage Packages')

@section('content')
<div class="space-y-4">
    <div class="flex justify-end">
        <a href="{{ route('admin.packages.create') }}" class="btn-primary">+ New Package</a>
    </div>

    <div class="card overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-gray-100 text-left text-xs font-semibold text-gray-400 uppercase tracking-wide">
                    <th class="pb-3 pr-4">Package</th>
                    <th class="pb-3 pr-4">Price</th>
                    <th class="pb-3 pr-4">Limit</th>
                    <th class="pb-3 pr-4">Duration</th>
                    <th class="pb-3 pr-4">Subscribers</th>
                    <th class="pb-3 pr-4">Status</th>
                    <th class="pb-3">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @forelse($packages as $pkg)
                    <tr class="hover:bg-gray-50/50 transition">
                        <td class="py-3 pr-4">
                            <div class="flex items-center gap-2">
                                <div class="w-3 h-3 rounded-full" style="background-color: {{ $pkg->color }}"></div>
                                <p class="font-medium text-gray-800">{{ $pkg->name }}</p>
                            </div>
                        </td>
                        <td class="py-3 pr-4 font-medium">${{ number_format($pkg->price, 2) }}</td>
                        <td class="py-3 pr-4">{{ number_format($pkg->lens_limit) }} lenses</td>
                        <td class="py-3 pr-4">{{ $pkg->duration_days }} days</td>
                        <td class="py-3 pr-4">{{ $pkg->subscriptions_count }}</td>
                        <td class="py-3 pr-4">
                            <span class="{{ $pkg->is_active ? 'badge-green' : 'badge-red' }}">
                                {{ $pkg->is_active ? 'Active' : 'Hidden' }}
                            </span>
                        </td>
                        <td class="py-3">
                            <div class="flex items-center gap-3">
                                <a href="{{ route('admin.packages.edit', $pkg) }}" class="text-xs text-brand font-medium hover:underline">Edit</a>
                                <form method="POST" action="{{ route('admin.packages.toggle', $pkg) }}">
                                    @csrf
                                    <button type="submit" class="text-xs font-medium {{ $pkg->is_active ? 'text-gray-500 hover:text-gray-700' : 'text-green-600 hover:text-green-800' }}">
                                        {{ $pkg->is_active ? 'Hide' : 'Activate' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-12 text-center text-gray-400">No packages yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection