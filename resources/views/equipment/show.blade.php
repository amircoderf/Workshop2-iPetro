@extends('layouts.app')

@section('title', $equipment->name)

@section('content')
<div class="mb-6">
    <a href="{{ route('equipment.index') }}" class="text-blue-600 hover:text-blue-800">
        <i class="fas fa-arrow-left mr-2"></i>Back to Equipment
    </a>
</div>

<!-- Equipment Photo -->
<div class="bg-white rounded-lg shadow-md p-6 mb-6">
    <div class="flex justify-between items-center mb-4">
        <h3 class="text-xl font-bold text-gray-900">Equipment Photo</h3>
    </div>

    @php
        $photo = $equipment->photos->first();
    @endphp

    @if($photo)
    <div class="flex items-start gap-6">
        <div class="flex-shrink-0">
            <a href="{{ $photo->url }}" target="_blank">
                <img src="{{ $photo->thumb_url }}" alt="Equipment photo" class="w-64 h-64 object-cover rounded-lg border border-gray-200">
            </a>
        </div>
        <div class="flex-grow">
            @if(Auth::user()->isAdmin())
            <div class="flex gap-2">
                <button type="button" onclick="openPhotoUploadModal()" class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm">
                    <i class="fas fa-sync-alt mr-2"></i>Change Photo
                </button>
                <form action="{{ route('equipment.delete-photo', $photo) }}" method="POST" class="inline" onsubmit="return confirm('Remove equipment photo?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded-lg text-sm">
                        <i class="fas fa-trash mr-2"></i>Remove
                    </button>
                </form>
            </div>
            @endif
        </div>
    </div>
    @else
    <div class="text-center py-8">
        <div class="inline-block p-8 bg-gray-50 rounded-lg">
            <i class="fas fa-camera text-6xl mb-4 text-gray-300"></i>
            <p class="text-gray-500 mb-4">No photo uploaded yet.</p>
            @if(Auth::user()->isAdmin())
            <button type="button" onclick="openPhotoUploadModal()" class="px-6 py-2 bg-blue-600 text-white rounded-lg">
                <i class="fas fa-camera mr-2"></i>Upload Photo
            </button>
            @endif
        </div>
    </div>
    @endif
</div>

<div class="bg-white rounded-lg shadow-md p-6 mb-6">
    <div class="flex justify-between items-start mb-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-900">{{ $equipment->tag_no }}</h2>
            <p class="text-gray-600 mt-1">
                <i class="fas fa-industry mr-2"></i>{{ $equipment->plant->name }}
            </p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('equipment.edit', $equipment) }}" class="px-4 py-2 bg-blue-600 text-white rounded-lg">
                <i class="fas fa-edit mr-2"></i>Edit
            </a>
            <form action="{{ route('equipment.destroy', $equipment) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded-lg">
                    <i class="fas fa-trash mr-2"></i>Delete
                </button>
            </form>
        </div>
    </div>

    <!-- Equipment Status Badge -->
    <div class="mb-6">
        <span class="px-4 py-2 text-sm font-semibold rounded-full
            @if($equipment->status == 'active') bg-green-100 text-green-800
            @elseif($equipment->status == 'standby') bg-yellow-100 text-yellow-800
            @else bg-red-100 text-red-800
            @endif">
            <i class="fas fa-circle mr-1"></i>{{ ucfirst(str_replace('_', ' ', $equipment->status)) }}
        </span>
    </div>

    <!-- Technical Specifications -->
    <div class="mb-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-4 border-b pb-2">Technical Specifications</h3>
        <div class="grid grid-cols-2 gap-6">
            <div>
                <h4 class="text-sm font-semibold text-gray-700 mb-1">Equipment Type</h4>
                @if($equipment->equipment_type)
                    <span class="inline-block px-3 py-1 text-sm font-semibold rounded-full
                        @if($equipment->equipment_type == 'Pressure Vessel') bg-purple-100 text-purple-800
                        @elseif($equipment->equipment_type == 'Heat Exchanger') bg-orange-100 text-orange-800
                        @elseif($equipment->equipment_type == 'Storage Tank') bg-blue-100 text-blue-800
                        @elseif($equipment->equipment_type == 'Boiler') bg-red-100 text-red-800
                        @else bg-gray-100 text-gray-800
                        @endif\">
                        {{ $equipment->equipment_type }}
                    </span>
                @else
                    <p class="text-gray-400">Not specified</p>
                @endif
            </div>
            <div>
                <h4 class="text-sm font-semibold text-gray-700 mb-1">DOSH Reg No</h4>
                <p class="text-gray-900">{{ $equipment->dosh_reg_no }}</p>
            </div>
            <div>
                <h4 class="text-sm font-semibold text-gray-700 mb-1">Manufacturer</h4>
                <p class="text-gray-900">{{ $equipment->manufacturer ?? 'Not specified' }}</p>
            </div>
            <div>
                <h4 class="text-sm font-semibold text-gray-700 mb-1">Serial Number</h4>
                <p class="text-gray-900">{{ $equipment->serial_number ?? 'Not specified' }}</p>
            </div>
            <div>
                <h4 class="text-sm font-semibold text-gray-700 mb-1">Plant Location</h4>
                <p class="text-gray-900">{{ $equipment->plant->name }}</p>
                @if($equipment->plant->location)
                    <p class="text-sm text-gray-500">{{ $equipment->plant->location }}</p>
                @endif
            </div>
        </div>
    </div>

    <div class="mb-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-2 border-b pb-2">Description</h3>
        <p class="text-gray-600">{{ $equipment->description }}</p>
    </div>
</div>

<!-- Photo Upload Modal -->
<div id="photoUploadModal" class="hidden fixed inset-0 bg-gray-900 bg-opacity-50 z-50 flex items-center justify-center">
    <div class="bg-white rounded-lg shadow-xl max-w-md w-full mx-4">
        <div class="p-6">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-bold text-gray-900">{{ $equipment->photos->count() > 0 ? 'Change' : 'Upload' }} Equipment Photo</h3>
                <button type="button" onclick="closePhotoUploadModal()" class="text-gray-500">
                    <i class="fas fa-times text-2xl"></i>
                </button>
            </div>

            <form action="{{ route('equipment.upload-photo', $equipment) }}" method="POST" enctype="multipart/form-data">
                @csrf
                
                <div class="mb-4">
                    <label for="photo" class="block text-sm font-semibold text-gray-700 mb-2">Photo *</label>
                    <input type="file" name="photo" id="photo" accept="image/*" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500" required>
                    <p class="text-xs text-gray-500 mt-1">Max size: 5MB. Formats: JPEG, PNG, JPG</p>
                </div>

                <div class="flex justify-end gap-2 mt-6">
                    <button type="button" onclick="closePhotoUploadModal()"
                        class="px-6 py-2 bg-gray-500 text-white rounded-lg">Cancel</button>
                    <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg">
                        <i class="fas fa-upload mr-2"></i>Upload Photo
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openPhotoUploadModal() {
    document.getElementById('photoUploadModal').classList.remove('hidden');
}

function closePhotoUploadModal() {
    document.getElementById('photoUploadModal').classList.add('hidden');
}

document.getElementById('photoUploadModal')?.addEventListener('click', function(e) {
    if (e.target === this) {
        this.classList.add('hidden');
    }
});
</script>

<div class="bg-white rounded-lg shadow-md p-6">

    <div class="border-t pt-6">
        <h3 class="text-xl font-bold text-gray-900 mb-4">Inspections ({{ $equipment->inspections->count() }})</h3>
        @if($equipment->inspections->count() > 0)
        <div class="space-y-2">
            @foreach($equipment->inspections->take(10) as $inspection)
            <a href="{{ route('inspections.show', $inspection) }}" class="block p-3 bg-gray-50 rounded-lg">
                <div class="flex justify-between items-center">
                    <span class="font-medium">{{ $inspection->report_no }}</span>
                    <span class="text-sm text-gray-500">{{ $inspection->report_date ? $inspection->report_date->format('d M Y') : 'N/A' }}</span>
                </div>
            </a>
            @endforeach
        </div>
        @else
        <p class="text-gray-500 text-center py-4">No inspections yet.</p>
        @endif
    </div>
</div>
@endsection
