@extends('layouts.app')

@section('title', 'Manage Photos')

@section('content')
<div class="mb-6">
    <a href="javascript:history.back()" class="text-blue-600 hover:text-blue-800">
        <i class="fas fa-arrow-left mr-2"></i>Back
    </a>
</div>

<div class="bg-white rounded-lg shadow p-6 mb-6">
    <div class="flex justify-between items-center mb-4">
        <h2 class="text-2xl font-bold">{{ $inspection->report_no }}</h2>
        <div>
            <span class="px-3 py-1 rounded text-sm font-semibold
                @if($inspection->status === 'approved') bg-green-100 text-green-800
                @elseif($inspection->status === 'rejected') bg-red-100 text-red-800
                @elseif($inspection->status === 'pending') bg-yellow-100 text-yellow-800
                @else bg-gray-100 text-gray-800
                @endif">
                {{ ucfirst($inspection->status) }}
            </span>
        </div>
    </div>
    <div class="grid grid-cols-3 gap-4 text-sm">
        <div>
            <span class="font-semibold">Equipment:</span> {{ $inspection->equipment->tag_no }}
        </div>
        <div>
            <span class="font-semibold">Inspector:</span> {{ $inspection->inspector->name }}
        </div>
        <div>
            <span class="font-semibold">Date:</span> {{ $inspection->report_date->format('d M Y') }}
        </div>
    </div>

    @if($inspection->status === 'approved' && Auth::user()->isManager())
    <div class="mt-4 p-3 bg-yellow-50 border border-yellow-200 rounded">
        <p class="text-sm text-yellow-800 mb-2">
            <i class="fas fa-lock mr-1"></i>This inspection is approved. Photos and reports cannot be edited.
        </p>
        <form method="POST" action="{{ route('inspections.update', $inspection) }}" class="inline">
            @csrf
            @method('PUT')
            <input type="hidden" name="status" value="pending">
            <button type="submit" class="px-4 py-2 bg-yellow-600 text-white rounded hover:bg-yellow-700 text-sm"
                    onclick="return confirm('Revert this inspection to pending status? This will allow editing again.')">
                <i class="fas fa-undo mr-1"></i>Revert to Pending
            </button>
        </form>
    </div>
    @elseif($inspection->status === 'approved')
    <div class="mt-4 p-3 bg-blue-50 border border-blue-200 rounded">
        <p class="text-sm text-blue-800">
            <i class="fas fa-info-circle mr-1"></i>This inspection is approved. Contact manager to revert if changes are needed.
        </p>
    </div>
    @endif
</div>

<!-- Upload Photos -->
@if($inspection->status !== 'approved')
<div class="bg-white rounded-lg shadow p-6 mb-6">
    <h3 class="text-xl font-bold mb-4">Upload Photos</h3>
    <form method="POST" action="{{ route('photos.upload', $inspection) }}" enctype="multipart/form-data" id="uploadForm">
        @csrf
        <input type="hidden" name="photo_group" id="photo_group" value="">
        
        <div class="mb-4">
            <label class="block text-gray-700 font-bold mb-2">Upload Type</label>
            <div class="space-y-2">
                <label class="flex items-center">
                    <input type="radio" name="upload_type" value="new_group" checked onclick="setUploadType('new_group')" class="mr-2">
                    <span>New Photo Group (creates Photo 1, Photo 2, etc.)</span>
                </label>
                <label class="flex items-center">
                    <input type="radio" name="upload_type" value="existing_group" onclick="setUploadType('existing_group')" class="mr-2">
                    <span>Add to Existing Group (add Photo 1.2, 1.3, etc.)</span>
                </label>
            </div>
        </div>

        <div id="groupSelector" style="display: none;" class="mb-4">
            <label class="block text-gray-700 font-bold mb-2">Select Photo Group</label>
            <select name="photo_group_select" id="photo_group_select" class="border rounded px-3 py-2 w-full">
                <option value="">-- Select Photo Group --</option>
                @foreach($groupedPhotos as $groupNumber => $photos)
                    <option value="{{ $groupNumber }}">Photo {{ $groupNumber }} ({{ $photos->count() }}/3 photos)</option>
                @endforeach
            </select>
            <p class="text-xs text-gray-500 mt-1">Maximum 3 photos per group</p>
        </div>

        <div class="mb-4">
            <label class="block text-gray-700 font-bold mb-2">Date Taken</label>
            <input type="date" name="date_taken" required value="{{ date('Y-m-d') }}"
                class="border rounded px-3 py-2">
        </div>
        <div class="mb-4">
            <label class="block text-gray-700 font-bold mb-2">Select Photos (max 3 per group)</label>
            <input type="file" name="photos[]" multiple accept="image/*" required max="3"
                class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
            <p class="text-sm text-gray-500 mt-1">Select 1-3 photos. Each group can have maximum 3 photos (e.g., Photo 1.1, 1.2, 1.3)</p>
        </div>
        <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
            <i class="fas fa-upload mr-2"></i>Upload Photos
        </button>
    </form>
</div>
@endif

<!-- Photos Grid -->
@if($groupedPhotos->count() > 0)
<div class="bg-white rounded-lg shadow p-6">
    <div class="flex justify-between items-center mb-4">
        <h3 class="text-xl font-bold">Uploaded Photos ({{ $groupedPhotos->sum(function($group) { return $group->count(); }) }} photos in {{ $groupedPhotos->count() }} groups)</h3>
        @if($inspection->status !== 'approved')
        <div class="space-x-2">
            <button onclick="selectAll()" class="bg-gray-500 text-white px-3 py-1 rounded text-sm hover:bg-gray-600">
                Select All
            </button>
            <button onclick="bulkEdit()" class="bg-green-600 text-white px-3 py-1 rounded text-sm hover:bg-green-700">
                <i class="fas fa-edit mr-1"></i>Bulk Edit Selected
            </button>
        </div>
        @endif
    </div>

    <div class="space-y-6">
        @foreach($groupedPhotos as $groupNumber => $photos)
        <!-- Photo Group -->
        <div class="border-2 border-blue-200 rounded-lg p-4 bg-blue-50">
            <div class="mb-4">
                <h4 class="text-lg font-bold text-blue-800">
                    <i class="fas fa-layer-group mr-2"></i>Photo {{ $groupNumber }} 
                    <span class="text-sm font-normal text-gray-600">({{ $photos->count() }} photo{{ $photos->count() > 1 ? 's' : '' }})</span>
                </h4>
                @if($photos->count() < 3 && $inspection->status !== 'approved')
                    <button onclick="addToGroup({{ $groupNumber }})" 
                        class="mt-2 bg-green-600 text-white px-3 py-1 rounded text-sm hover:bg-green-700">
                        <i class="fas fa-plus"></i> Add More Photos ({{ 3 - $photos->count() }} remaining)
                    </button>
                @endif
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @foreach($photos as $photo)
                <div class="border border-gray-300 rounded-lg p-3 bg-white">
                    <div class="mb-2">
                        <input type="checkbox" class="photo-checkbox" value="{{ $photo->id }}" 
                            id="photo-{{ $photo->id }}">
                        <label for="photo-{{ $photo->id }}" class="ml-2 font-semibold text-gray-700">
                            Photo {{ $photo->photo_number }}
                        </label>
                    </div>
                    
                    <a href="{{ $photo->url }}" target="_blank">
                        <img src="{{ $photo->url }}" alt="Photo {{ $photo->photo_number }}" 
                            class="w-full h-40 object-cover rounded mb-2">
                    </a>
                    
                    <div class="text-xs mb-2">
                        <p class="text-gray-600 mb-1">{{ $photo->caption ?? 'No caption' }}</p>
                        @if($photo->photoReport)
                            <div class="p-2 bg-gray-50 rounded">
                                <p><strong>Finding:</strong> {{ Str::limit($photo->photoReport->finding_text, 60) }}</p>
                                <p class="mt-1"><strong>Recommendation:</strong> {{ Str::limit($photo->photoReport->recommendation_text, 60) }}</p>
                            </div>
                        @else
                            <p class="text-yellow-600">⚠️ No report data</p>
                        @endif
                    </div>

                    @if($inspection->status !== 'approved')
                    <div class="flex space-x-1">
                        <a href="{{ route('photo-reports.edit', $photo) }}" 
                            class="bg-blue-600 text-white px-2 py-1 rounded text-xs hover:bg-blue-700 flex-1 text-center">
                            <i class="fas fa-edit"></i> Edit
                        </a>
                        <form method="POST" action="{{ route('photos.destroy', $photo) }}" 
                            onsubmit="return confirm('Delete this photo?')" class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="bg-red-600 text-white px-2 py-1 rounded text-xs hover:bg-red-700">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </div>
                    @endif
                </div>
                @endforeach
            </div>
        </div>
        @endforeach
    </div>

    <div class="mt-6 flex justify-end">
        <a href="{{ route('inspections.report.preview', $inspection) }}" 
            class="bg-purple-600 text-white px-6 py-2 rounded hover:bg-purple-700 mr-2">
            <i class="fas fa-eye mr-2"></i>Preview Report
        </a>
        <a href="{{ route('inspections.generate', $inspection) }}" 
            class="bg-green-600 text-white px-6 py-2 rounded hover:bg-green-700">
            <i class="fas fa-file-word mr-2"></i>Generate DOCX Report
        </a>
    </div>
</div>
@else
<div class="bg-white rounded-lg shadow p-6 text-center text-gray-500">
    <i class="fas fa-images text-4xl mb-4"></i>
    <p>No photos uploaded yet. Upload photos to start creating the inspection report.</p>
</div>
@endif

@push('scripts')
<script>
function selectAll() {
    const checkboxes = document.querySelectorAll('.photo-checkbox');
    const allChecked = Array.from(checkboxes).every(cb => cb.checked);
    checkboxes.forEach(cb => cb.checked = !allChecked);
}

function bulkEdit() {
    const selectedIds = Array.from(document.querySelectorAll('.photo-checkbox:checked'))
        .map(cb => cb.value);
    
    if (selectedIds.length === 0) {
        alert('Please select at least one photo');
        return;
    }
    
    const url = '{{ route("photo-reports.bulk-edit") }}?photo_ids=' + selectedIds.join(',');
    window.location.href = url;
}

function setUploadType(type) {
    const groupSelector = document.getElementById('groupSelector');
    const photoGroup = document.getElementById('photo_group');
    
    if (type === 'existing_group') {
        groupSelector.style.display = 'block';
    } else {
        groupSelector.style.display = 'none';
        photoGroup.value = '';
    }
}

function addToGroup(groupNumber) {
    // Select existing group radio button
    document.querySelector('input[name="upload_type"][value="existing_group"]').checked = true;
    setUploadType('existing_group');
    
    // Set the photo group
    document.getElementById('photo_group_select').value = groupNumber;
    document.getElementById('photo_group').value = groupNumber;
    
    // Scroll to upload form
    document.getElementById('uploadForm').scrollIntoView({ behavior: 'smooth', block: 'center' });
    
    // Highlight the form briefly
    const form = document.getElementById('uploadForm').parentElement;
    form.classList.add('ring-4', 'ring-green-500');
    setTimeout(() => {
        form.classList.remove('ring-4', 'ring-green-500');
    }, 2000);
}

// Update hidden field when group selector changes
document.addEventListener('DOMContentLoaded', function() {
    const selector = document.getElementById('photo_group_select');
    const hiddenField = document.getElementById('photo_group');
    
    selector?.addEventListener('change', function() {
        hiddenField.value = this.value;
    });
});
</script>
@endpush
@endsection