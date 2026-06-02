@extends('layouts.app')
@section('title', 'Users')
@section('page-title', 'Manage Users')

@section('content')
<div class="card">
    {{-- Search --}}
    <form method="GET" class="flex gap-3 mb-6">
        <input type="text" name="search" value="{{ request('search') }}"
               placeholder="Search by name or email..." class="form-input max-w-xs">
        <button type="submit" class="btn-secondary">Search</button>
        @if(request('search'))
            <a href="{{ route('admin.users') }}" class="btn-secondary">Clear</a>
        @endif
    </form>

    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-gray-100 text-left text-xs font-semibold text-gray-400 uppercase tracking-wide">
                    <th class="pb-3 pr-4">User</th>
                    <th class="pb-3 pr-4">Subscription</th>
                    <th class="pb-3 pr-4">Lenses</th>
                    <th class="pb-3 pr-4">Status</th>
                    <th class="pb-3">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @forelse($users as $user)
                    @php $sub = $user->subscriptions->where('status','active')->first(); @endphp
                    <tr class="hover:bg-gray-50/50 transition">
                        <td class="py-3 pr-4">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 bg-brand/10 rounded-full flex items-center justify-center text-brand font-bold text-sm shrink-0">
                                    {{ strtoupper(substr($user->name, 0, 1)) }}
                                </div>
                                <div>
                                    <p class="font-medium text-gray-800">{{ $user->name }}</p>
                                    <p class="text-xs text-gray-400">{{ $user->email }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="py-3 pr-4">
                            @if($sub)
                                <p class="font-medium text-gray-700">{{ $sub->package->name ?? '—' }}</p>
                                <p class="text-xs text-gray-400">Exp: {{ $sub->expires_at->format('M d, Y') }}</p>
                            @else
                                <span class="text-gray-400 text-xs">None</span>
                            @endif
                        </td>
                        <td class="py-3 pr-4">
                            @if($sub)
                                <span class="text-gray-700">{{ $sub->lenses_used }} / {{ $sub->lens_limit }}</span>
                            @else
                                <span class="text-gray-400">—</span>
                            @endif
                        </td>
                        <td class="py-3 pr-4">
                            <span class="{{ $user->is_active ? 'badge-green' : 'badge-red' }}">
                                {{ $user->is_active ? 'Active' : 'Disabled' }}
                            </span>
                        </td>
                        <td class="py-3">
                            <div class="flex items-center gap-2">
                                <a href="{{ route('admin.users.show', $user) }}"
                                   class="text-xs text-brand font-medium hover:underline">View</a>
                                <form method="POST" action="{{ route('admin.users.toggle', $user) }}">
                                    @csrf
                                    <button type="submit"
                                            onclick="return confirm('{{ $user->is_active ? 'Disable' : 'Enable' }} this user?')"
                                            class="text-xs font-medium {{ $user->is_active ? 'text-red-500 hover:text-red-700' : 'text-green-600 hover:text-green-800' }}">
                                        {{ $user->is_active ? 'Disable' : 'Enable' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="py-16 text-center text-gray-400">No users found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($users->hasPages())
        <div class="mt-6 border-t border-gray-100 pt-4">{{ $users->links() }}</div>
    @endif
</div>
@endsection