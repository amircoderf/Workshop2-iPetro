@extends('layouts.app')

@section('title', 'Edit Recommendation')

@section('content')
<div class="mb-6">
    <a href="{{ route('recommendations.index') }}" class="text-blue-600 hover:text-blue-800">
        <i class="fas fa-arrow-left mr-2"></i>Back to Recommendations
    </a>
</div>

<div class="bg-white rounded-lg shadow-md p-6 max-w-2xl">
    <h2 class="text-2xl font-bold mb-6">Edit Recommendation</h2>

    <form action="{{ route('recommendations.update', $recommendation) }}" method="POST">
        @csrf
        @method('PUT')
        
        <div class="mb-4">
            <label for="code" class="block text-sm font-semibold text-gray-700 mb-2">Recommendation Code *</label>
            <input type="text" name="code" id="code" value="{{ old('code', $recommendation->code) }}" 
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg @error('code') border-red-500 @enderror" required>
            @error('code')
            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="mb-4">
            <label for="description" class="block text-sm font-semibold text-gray-700 mb-2">Description *</label>
            <textarea name="description" id="description" rows="4" 
                      class="w-full px-3 py-2 border border-gray-300 rounded-lg @error('description') border-red-500 @enderror" required>{{ old('description', $recommendation->description) }}</textarea>
            @error('description')
            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="mb-6">
            <label for="priority" class="block text-sm font-semibold text-gray-700 mb-2">Priority</label>
            <select name="priority" id="priority" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                <option value="">Select Priority</option>
                <option value="low" {{ old('priority', $recommendation->priority) === 'low' ? 'selected' : '' }}>Low</option>
                <option value="medium" {{ old('priority', $recommendation->priority) === 'medium' ? 'selected' : '' }}>Medium</option>
                <option value="high" {{ old('priority', $recommendation->priority) === 'high' ? 'selected' : '' }}>High</option>
            </select>
        </div>

        <div class="flex justify-end gap-3">
            <a href="{{ route('recommendations.index') }}" class="px-6 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600">Cancel</a>
            <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                <i class="fas fa-save mr-2"></i>Update Recommendation
            </button>
        </div>
    </form>
</div>
@endsection
