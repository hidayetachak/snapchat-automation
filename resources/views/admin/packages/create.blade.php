@extends('layouts.app')
@section('title', isset($package) ? 'Edit Package' : 'New Package')
@section('page-title', isset($package) ? 'Edit Package' : 'Create Package')

@section('content')
<div class="max-w-lg">
    <a href="{{ route('admin.packages') }}" class="text-sm text-brand hover:underline block mb-5">← Back</a>

    <div class="card">
        <form method="POST"
              action="{{ isset($package) ? route('admin.packages.update', $package) : route('admin.packages.store') }}"
              class="space-y-5">
            @csrf
            @if(isset($package)) @method('PUT') @endif

            @if($errors->any())
                <div class="bg-red-50 border border-red-200 rounded-xl p-4 text-sm text-red-700">
                    <ul class="space-y-1">
                        @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                    </ul>
                </div>
            @endif

            <div class="grid grid-cols-2 gap-4">
                <div class="col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Package Name *</label>
                    <input type="text" name="name" value="{{ old('name', $package->name ?? '') }}"
                           class="form-input" placeholder="e.g. Starter, Pro, Business" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Price (USD for package duration) *</label>
                    <input type="number" name="price" step="0.01" min="0"
                           value="{{ old('price', $package->price ?? '') }}"
                           class="form-input" placeholder="29.99" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Lens Limit (for package duration) *</label>
                    <input type="number" name="lens_limit" min="1"
                           value="{{ old('lens_limit', $package->lens_limit ?? '') }}"
                           class="form-input" placeholder="300" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Package Duration (days) *</label>
                    <input type="number" name="duration_days" min="1"
                           value="{{ old('duration_days', $package->duration_days ?? 30) }}"
                           class="form-input" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Accent Color</label>
                    <input type="color" name="color"
                           value="{{ old('color', $package->color ?? '#00d4ff') }}"
                           class="h-10 w-full rounded-xl border border-gray-200 cursor-pointer">
                </div>
                <div class="col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Description</label>
                    <input type="text" name="description"
                           value="{{ old('description', $package->description ?? '') }}"
                           class="form-input" placeholder="Short package description">
                </div>
                <div class="col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">
                        Features <span class="text-gray-400 font-normal">(one per line)</span>
                    </label>
                    <textarea name="features" rows="4" class="form-input"
                              placeholder="Priority support&#10;Advanced analytics&#10;Dedicated account manager">{{ old('features', isset($package) ? implode("\n", (array)$package->features) : '') }}</textarea>
                </div>
                <div class="col-span-2 flex items-center gap-3">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" id="is_active" value="1"
                           class="rounded border-gray-300 text-brand"
                           {{ old('is_active', $package->is_active ?? true) ? 'checked' : '' }}>
                    <label for="is_active" class="text-sm font-medium text-gray-700">
                        Active (visible to users)
                    </label>
                </div>
            </div>

            <div class="flex gap-3 pt-2">
                <button type="submit" class="btn-primary">
                    {{ isset($package) ? 'Update Package' : 'Create Package' }}
                </button>
                <a href="{{ route('admin.packages') }}" class="btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
