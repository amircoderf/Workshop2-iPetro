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
            <label for="code" class="block text-sm font-semibold text-gray-700 mb-2">Finding Code *</label>
            <input type="text" name="code" id="code" value="{{ old('code', $finding->code) }}" 
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg @error('code') border-red-500 @enderror" required>
            @error('code')
            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="mb-4">
            <label for="description" class="block text-sm font-semibold text-gray-700 mb-2">Description *</label>
            <textarea name="description" id="description" rows="4" 
                      class="w-full px-3 py-2 border border-gray-300 rounded-lg @error('description') border-red-500 @enderror" required>{{ old('description', $finding->description) }}</textarea>
            @error('description')
            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="mb-6">
            <label for="severity" class="block text-sm font-semibold text-gray-700 mb-2">Severity</label>
            <select name="severity" id="severity" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                <option value="">Select Severity</option>
                <option value="low" {{ old('severity', $finding->severity) === 'low' ? 'selected' : '' }}>Low</option>
                <option value="medium" {{ old('severity', $finding->severity) === 'medium' ? 'selected' : '' }}>Medium</option>
                <option value="high" {{ old('severity', $finding->severity) === 'high' ? 'selected' : '' }}>High</option>
                <option value="critical" {{ old('severity', $finding->severity) === 'critical' ? 'selected' : '' }}>Critical</option>
            </select>
        </div>

        <div class="flex justify-end gap-3">
            <a href="{{ route('findings.index') }}" class="px-6 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600">Cancel</a>
            <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                <i class="fas fa-save mr-2"></i>Update Finding
            </button>
        </div>
    </form>
</div>
@endsection
