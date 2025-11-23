@extends('layouts.app')

@section('title', 'Manage Photos')

@section('content')
<div class="mb-6">
    <a href="{{ route('inspections.show', $inspection) }}" class="text-blue-600 hover:text-blue-800">
        <i class="fas fa-arrow-left mr-2"></i>Back to Inspection
    </a>
</div>

<div class="bg-white rounded-lg shadow p-6 mb-6">
    <h2 class="text-2xl font-bold mb-4">{{ $inspection->report_no }}</h2>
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
</div>

<!-- Upload Photos -->
<div class="bg-white rounded-lg shadow p-6 mb-6">
    <h3 class="text-xl font-bold mb-4">Upload Photos</h3>
    <form method="POST" action="{{ route('photos.upload', $inspection) }}" enctype="multipart/form-data">
        @csrf
        <div class="mb-4">
            <label class="block text-gray-700 font-bold mb-2">Date Taken</label>
            <input type="date" name="date_taken" required value="{{ date('Y-m-d') }}"
                class="border rounded px-3 py-2">
        </div>
        <div class="mb-4">
            <label class="block text-gray-700 font-bold mb-2">Select Photos (multiple)</label>
            <input type="file" name="photos[]" multiple accept="image/*" required
                class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
            <p class="text-sm text-gray-500 mt-1">You can select multiple photos at once</p>
        </div>
        <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
            <i class="fas fa-upload mr-2"></i>Upload Photos
        </button>
    </form>
</div>

<!-- Photos Grid -->
@if($photos->count() > 0)
<div class="bg-white rounded-lg shadow p-6">
    <div class="flex justify-between items-center mb-4">
        <h3 class="text-xl font-bold">Uploaded Photos ({{ $photos->count() }})</h3>
        <div class="space-x-2">
            <button onclick="selectAll()" class="bg-gray-500 text-white px-3 py-1 rounded text-sm hover:bg-gray-600">
                Select All
            </button>
            <button onclick="bulkEdit()" class="bg-green-600 text-white px-3 py-1 rounded text-sm hover:bg-green-700">
                <i class="fas fa-edit mr-1"></i>Bulk Edit Selected
            </button>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        @foreach($photos as $photo)
        <div class="border rounded-lg p-4 hover:shadow-lg transition">
            <div class="mb-2">
                <input type="checkbox" class="photo-checkbox" value="{{ $photo->id }}" 
                    id="photo-{{ $photo->id }}">
                <label for="photo-{{ $photo->id }}" class="ml-2 text-sm font-semibold">
                    Photo {{ $loop->iteration }}
                </label>
            </div>
            
            <a href="{{ $photo->url }}" target="_blank">
                <img src="{{ $photo->url }}" alt="Photo {{ $loop->iteration }}" 
                    class="w-full h-48 object-cover rounded mb-3">
            </a>

            <div class="text-sm mb-2">
                <p class="text-gray-600">{{ $photo->caption ?? 'No caption' }}</p>
                @if($photo->photoReport)
                    <div class="mt-2 p-2 bg-gray-50 rounded text-xs">
                        <p><strong>Finding:</strong> {{ Str::limit($photo->photoReport->finding_text, 60) }}</p>
                        <p><strong>Recommendation:</strong> {{ Str::limit($photo->photoReport->recommendation_text, 60) }}</p>
                    </div>
                @else
                    <p class="text-yellow-600 mt-2">⚠️ No report data</p>
                @endif
            </div>

            <div class="flex justify-between mt-3">
                <a href="{{ route('photo-reports.edit', $photo) }}" 
                    class="bg-blue-600 text-white px-3 py-1 rounded text-sm hover:bg-blue-700">
                    <i class="fas fa-edit"></i> Edit
                </a>
                <form method="POST" action="{{ route('photos.destroy', $photo) }}" 
                    onsubmit="return confirm('Delete this photo?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="bg-red-600 text-white px-3 py-1 rounded text-sm hover:bg-red-700">
                        <i class="fas fa-trash"></i>
                    </button>
                </form>
            </div>
        </div>
        @endforeach
    </div>

    <div class="mt-6 flex justify-end">
        <a href="{{ route('inspections.preview', $inspection) }}" 
            class="bg-purple-600 text-white px-6 py-2 rounded hover:bg-purple-700 mr-2">
            <i class="fas fa-eye mr-2"></i>Preview Report
        </a>
        <a href="{{ route('inspections.generate', $inspection) }}" 
            class="bg-green-600 text-white px-6 py-2 rounded hover:bg-green-700">
            <i class="fas fa-file-pdf mr-2"></i>Generate PDF Report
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
</script>
@endpush
@endsection