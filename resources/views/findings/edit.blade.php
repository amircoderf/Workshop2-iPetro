@extends('layouts.app')

@section('title', 'Edit Finding')

@section('content')
<div class="mb-6">
    <a href="{{ route('findings.index') }}" class="text-blue-600 hover:text-blue-800">
        <i class="fas fa-arrow-left mr-2"></i>Back to Finding Library
    </a>
</div>

<div class="bg-white rounded-lg shadow-md p-6 max-w-2xl">
    <h2 class="text-2xl font-bold mb-6">Edit Finding</h2>

    <form action="{{ route('findings.update', $finding) }}" method="POST">
        @csrf
        @method('PUT')
        
        <div class="mb-4">
            <label for="description" class="block text-sm font-semibold text-gray-700 mb-2">Description *</label>
            <textarea name="description" id="description" rows="4" 
                      class="w-full px-3 py-2 border border-gray-300 rounded-lg @error('description') border-red-500 @enderror" required>{{ old('description', $finding->description) }}</textarea>
            @error('description')
            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="mb-6">
            <label for="category" class="block text-sm font-semibold text-gray-700 mb-2">Category *</label>
            <select name="category" id="category" class="w-full px-3 py-2 border border-gray-300 rounded-lg @error('category') border-red-500 @enderror" required>
                <option value="">Select Category</option>
                <option value="internal" {{ old('category', $finding->category) === 'internal' ? 'selected' : '' }}>Internal</option>
                <option value="external" {{ old('category', $finding->category) === 'external' ? 'selected' : '' }}>External</option>
            </select>
            @error('category')
            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        @if(Auth::user()->role !== 'inspector') 
        <div class="mb-6 p-4 bg-gray-50 border border-gray-200 rounded-lg">
            <label for="is_active" class="block text-sm font-bold text-gray-800 mb-2">
                <i class="fas fa-toggle-on mr-1"></i> Availability Status
            </label>
            <p class="text-xs text-gray-500 mb-2">Controls if this finding appears in the dropdown menu for inspectors.</p>
            
            <select name="is_active" id="is_active" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                <option value="1" {{ $finding->is_active == 1 ? 'selected' : '' }}>Active (Visible to Everyone)</option>
                <option value="0" {{ $finding->is_active == 0 ? 'selected' : '' }}>Hidden (Database Only)</option>
            </select>
        </div>
        @else
            <div class="mb-6">
                <label class="block text-sm font-semibold text-gray-700 mb-2">Status</label>
                <span class="px-3 py-1 rounded-full text-sm font-bold {{ $finding->is_active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800' }}">
                    {{ $finding->is_active ? 'Active' : 'Hidden' }}
                </span>
                <input type="hidden" name="is_active" value="{{ $finding->is_active }}">
            </div>
        @endif
        <div class="flex justify-end gap-3">
            <a href="{{ route('findings.index') }}" class="px-6 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600">Cancel</a>
            <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                <i class="fas fa-save mr-2"></i>Update Finding
            </button>
        </div>
    </form>
</div>
@endsection