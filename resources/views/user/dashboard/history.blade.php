@extends('layouts.app')
@section('title', 'Upload History')
@section('page-title', 'Upload History')

@section('content')
<div class="card">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-gray-100 text-left text-xs font-semibold text-gray-400 uppercase tracking-wide">
                    <th class="pb-3 pr-4">Lens Name</th>
                    <th class="pb-3 pr-4">Category</th>
                    <th class="pb-3 pr-4">Status</th>
                    <th class="pb-3">Date</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @forelse($uploads as $upload)
                    <tr class="hover:bg-gray-50/50 transition">
                        <td class="py-3 pr-4 font-medium text-gray-800">{{ $upload->lens_name ?? '—' }}</td>
                        <td class="py-3 pr-4 text-gray-500">{{ $upload->category ?? '—' }}</td>
                        <td class="py-3 pr-4">
                            <span class="{{ $upload->success ? 'badge-green' : 'badge-red' }}">
                                {{ $upload->success ? 'Success' : 'Failed' }}
                            </span>
                        </td>
                        <td class="py-3 text-gray-400 text-xs">{{ $upload->created_at->format('M d, Y H:i') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="py-16 text-center text-gray-400">
                            No uploads yet. Run the bot to start uploading lenses!
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($uploads->hasPages())
        <div class="mt-6 border-t border-gray-100 pt-4">
            {{ $uploads->links() }}
        </div>
    @endif
</div>
@endsection