@extends('layouts.app')

@section('title', 'Edit Equipment')

@section('content')
<div class="mb-6">
    <a href="{{ route('equipment.index') }}" class="text-blue-600 hover:text-blue-800">
        <i class="fas fa-arrow-left mr-2"></i>Back to Equipment
    </a>
</div>

<div class="bg-white rounded-lg shadow-md p-6 max-w-2xl">
    <h2 class="text-2xl font-bold mb-6">Edit Equipment</h2>

    <form action="{{ route('equipment.update', $equipment) }}" method="POST">
        @csrf
        @method('PUT')
        
        <div class="mb-4">
            <label for="plant_id" class="block text-sm font-semibold text-gray-700 mb-2">Plant *</label>
            <select name="plant_id" id="plant_id" 
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 @error('plant_id') border-red-500 @enderror" required>
                <option value="">Select Plant</option>
                @foreach($plants as $plant)
                <option value="{{ $plant->id }}" {{ old('plant_id', $equipment->plant_id) == $plant->id ? 'selected' : '' }}>
                    {{ $plant->name }}
                </option>
                @endforeach
            </select>
            @error('plant_id')
            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="mb-4">
            <label for="tag_no" class="block text-sm font-semibold text-gray-700 mb-2">Tag No *</label>
            <input type="text" name="tag_no" id="tag_no" value="{{ old('tag_no', $equipment->tag_no) }}" 
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 @error('tag_no') border-red-500 @enderror" required>
            @error('tag_no')
            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="mb-4">
            <label for="description" class="block text-sm font-semibold text-gray-700 mb-2">Description *</label>
            <textarea name="description" id="description" rows="4" 
                      class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 @error('description') border-red-500 @enderror" required>{{ old('description', $equipment->description) }}</textarea>
            @error('description')
            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="mb-6">
            <label for="dosh_reg_no" class="block text-sm font-semibold text-gray-700 mb-2">DOSH Reg No *</label>
            <input type="text" name="dosh_reg_no" id="dosh_reg_no" value="{{ old('dosh_reg_no', $equipment->dosh_reg_no) }}" 
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 @error('dosh_reg_no') border-red-500 @enderror" required>
            @error('dosh_reg_no')
            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex justify-end gap-3">
            <a href="{{ route('equipment.index') }}" class="px-6 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600">Cancel</a>
            <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                <i class="fas fa-save mr-2"></i>Update Equipment
            </button>
        </div>
    </form>
</div>
@endsection
