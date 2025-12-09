@extends('layouts.app')

@section('title', 'Add New Equipment')

@section('content')
<div class="mb-6">
    <a href="{{ route('equipment.index') }}" class="text-blue-600 hover:text-blue-800">
        <i class="fas fa-arrow-left mr-2"></i>Back to Equipment
    </a>
</div>

<div class="bg-white rounded-lg shadow-md p-6 max-w-2xl">
    <h2 class="text-2xl font-bold mb-6">Add New Equipment</h2>

    <form action="{{ route('equipment.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        
        <div class="mb-4">
            <label for="plant_id" class="block text-sm font-semibold text-gray-700 mb-2">Plant *</label>
            <select name="plant_id" id="plant_id" 
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 @error('plant_id') border-red-500 @enderror" required>
                <option value="">Select Plant</option>
                @foreach($plants as $plant)
                <option value="{{ $plant->id }}" {{ old('plant_id', request('plant_id')) == $plant->id ? 'selected' : '' }}>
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
            <input type="text" name="tag_no" id="tag_no" value="{{ old('tag_no') }}" 
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 @error('tag_no') border-red-500 @enderror" required>
            @error('tag_no')
            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="mb-4">
            <label for="description" class="block text-sm font-semibold text-gray-700 mb-2">Description *</label>
            <textarea name="description" id="description" rows="4" 
                      class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 @error('description') border-red-500 @enderror" required>{{ old('description') }}</textarea>
            @error('description')
            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="mb-4">
            <label for="equipment_type" class="block text-sm font-semibold text-gray-700 mb-2">Equipment Type</label>
            <select name="equipment_type" id="equipment_type" 
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 @error('equipment_type') border-red-500 @enderror">
                <option value="">Select Type</option>
                <option value="Pressure Vessel" {{ old('equipment_type') == 'Pressure Vessel' ? 'selected' : '' }}>Pressure Vessel</option>
                <option value="Heat Exchanger" {{ old('equipment_type') == 'Heat Exchanger' ? 'selected' : '' }}>Heat Exchanger</option>
                <option value="Storage Tank" {{ old('equipment_type') == 'Storage Tank' ? 'selected' : '' }}>Storage Tank</option>
                <option value="Boiler" {{ old('equipment_type') == 'Boiler' ? 'selected' : '' }}>Boiler</option>
                <option value="Reactor" {{ old('equipment_type') == 'Reactor' ? 'selected' : '' }}>Reactor</option>
                <option value="Column" {{ old('equipment_type') == 'Column' ? 'selected' : '' }}>Column</option>
                <option value="Other" {{ old('equipment_type') == 'Other' ? 'selected' : '' }}>Other</option>
            </select>
            @error('equipment_type')
            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="mb-4">
            <label for="manufacturer" class="block text-sm font-semibold text-gray-700 mb-2">Manufacturer</label>
            <input type="text" name="manufacturer" id="manufacturer" value="{{ old('manufacturer') }}" 
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 @error('manufacturer') border-red-500 @enderror">
            @error('manufacturer')
            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="mb-4">
            <label for="serial_number" class="block text-sm font-semibold text-gray-700 mb-2">Serial Number</label>
            <input type="text" name="serial_number" id="serial_number" value="{{ old('serial_number') }}" 
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 @error('serial_number') border-red-500 @enderror">
            @error('serial_number')
            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="mb-4">
            <label for="status" class="block text-sm font-semibold text-gray-700 mb-2">Status *</label>
            <select name="status" id="status" 
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 @error('status') border-red-500 @enderror" required>
                <option value="active" {{ old('status', 'active') == 'active' ? 'selected' : '' }}>Active</option>
                <option value="standby" {{ old('status') == 'standby' ? 'selected' : '' }}>Standby</option>
                <option value="out_of_service" {{ old('status') == 'out_of_service' ? 'selected' : '' }}>Out of Service</option>
            </select>
            @error('status')
            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="mb-4">
            <label for="dosh_reg_no" class="block text-sm font-semibold text-gray-700 mb-2">DOSH Reg No *</label>
            <input type="text" name="dosh_reg_no" id="dosh_reg_no" value="{{ old('dosh_reg_no') }}" 
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 @error('dosh_reg_no') border-red-500 @enderror" required>
            @error('dosh_reg_no')
            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="mb-6">
            <label for="photo" class="block text-sm font-semibold text-gray-700 mb-2">Equipment Photo (Optional)</label>
            <div class="border-2 border-dashed border-gray-300 rounded-lg p-4 text-center">
                <input type="file" name="photo" id="photo" accept="image/jpeg,image/png,image/jpg" 
                       class="hidden" onchange="previewImage(this)">
                <label for="photo" class="cursor-pointer">
                    <div id="photoPreview" class="mb-2">
                        <i class="fas fa-camera text-4xl text-gray-400"></i>
                        <p class="text-sm text-gray-600 mt-2">Click to upload photo</p>
                        <p class="text-xs text-gray-500">JPEG, PNG, JPG (Max 5MB)</p>
                    </div>
                </label>
            </div>
            @error('photo')
            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex justify-end gap-2">
            <a href="{{ route('equipment.index') }}" class="px-6 py-2 bg-gray-500 text-white rounded-lg">Cancel</a>
            <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg">
                <i class="fas fa-save mr-2"></i>Save Equipment
            </button>
        </div>
    </form>
</div>

<script>
function previewImage(input) {
    const preview = document.getElementById('photoPreview');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.innerHTML = `
                <img src="${e.target.result}" class="max-w-full h-48 object-contain mx-auto rounded mb-2">
                <p class="text-sm text-green-600"><i class="fas fa-check-circle mr-1"></i>Photo selected</p>
                <button type="button" onclick="clearPhoto()" class="text-xs text-red-600 hover:text-red-800 mt-1">
                    <i class="fas fa-times mr-1"></i>Remove
                </button>
            `;
        }
        reader.readAsDataURL(input.files[0]);
    }
}

function clearPhoto() {
    document.getElementById('photo').value = '';
    document.getElementById('photoPreview').innerHTML = `
        <i class="fas fa-camera text-4xl text-gray-400"></i>
        <p class="text-sm text-gray-600 mt-2">Click to upload photo</p>
        <p class="text-xs text-gray-500">JPEG, PNG, JPG (Max 5MB)</p>
    `;
}
</script>
</div>
@endsection
