@extends('layouts.app')

@section('title', 'Edit Photo Report')

@section('content')
<div class="mb-6">
    <a href="{{ route('photos.index', $photo->inspection) }}" class="text-blue-600 hover:text-blue-800">
        <i class="fas fa-arrow-left mr-2"></i>Back to Photos
    </a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Photo Preview -->
    <div class="bg-white rounded-lg shadow p-6">
        <h3 class="text-xl font-bold mb-4">Photo Preview</h3>
        <img src="{{ $photo->url }}" alt="Photo" class="w-full rounded">
        <div class="mt-4 text-sm text-gray-600">
            <p><strong>Date Taken:</strong> {{ $photo->date_taken->format('d M Y') }}</p>
            <p><strong>Uploaded:</strong> {{ $photo->created_at->format('d M Y H:i') }}</p>
        </div>
    </div>

    <!-- Edit Form -->
    <div class="bg-white rounded-lg shadow p-6">
        <h3 class="text-xl font-bold mb-4">Photo Report Details</h3>
        
        <form method="POST" action="{{ route('photo-reports.update', $photo) }}">
            @csrf
            @method('PUT')

            <div class="mb-4">
                <label class="block text-gray-700 font-bold mb-2">Caption</label>
                <input type="text" name="caption" value="{{ old('caption', $photo->caption) }}"
                    class="w-full border rounded px-3 py-2"
                    placeholder="Brief description of the photo">
                @error('caption')
                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="mb-4">
                <label class="block text-gray-700 font-bold mb-2">Finding</label>
                <select name="finding_id" id="finding_select" 
                    class="w-full border rounded px-3 py-2 mb-2"
                    onchange="toggleCustomFinding()">
                    <option value="">Select a finding</option>
                    @foreach($findings as $finding)
                        <option value="{{ $finding->id }}" 
                            {{ old('finding_id', $photoReport?->finding_id) == $finding->id ? 'selected' : '' }}>
                            {{ Str::limit($finding->description, 80) }}
                        </option>
                    @endforeach
                    <option value="custom" {{ old('finding_id') === 'custom' || (!$photoReport?->finding_id && $photoReport?->custom_finding) ? 'selected' : '' }}>
                        Other (Custom)
                    </option>
                </select>
                
                <textarea name="custom_finding" id="custom_finding" rows="3"
                    class="w-full border rounded px-3 py-2 hidden"
                    placeholder="Enter custom finding">{{ old('custom_finding', $photoReport?->custom_finding) }}</textarea>
                @error('custom_finding')
                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="mb-6">
                <label class="block text-gray-700 font-bold mb-2">Recommendation</label>
                <select name="recommendation_id" id="recommendation_select" 
                    class="w-full border rounded px-3 py-2 mb-2"
                    onchange="toggleCustomRecommendation()">
                    <option value="">Select a recommendation</option>
                    @foreach($recommendations as $recommendation)
                        <option value="{{ $recommendation->id }}"
                            {{ old('recommendation_id', $photoReport?->recommendation_id) == $recommendation->id ? 'selected' : '' }}>
                            {{ Str::limit($recommendation->description, 80) }}
                        </option>
                    @endforeach
                    <option value="custom" {{ old('recommendation_id') === 'custom' || (!$photoReport?->recommendation_id && $photoReport?->custom_recommendation) ? 'selected' : '' }}>
                        Other (Custom)
                    </option>
                </select>
                
                <textarea name="custom_recommendation" id="custom_recommendation" rows="3"
                    class="w-full border rounded px-3 py-2 hidden"
                    placeholder="Enter custom recommendation">{{ old('custom_recommendation', $photoReport?->custom_recommendation) }}</textarea>
                @error('custom_recommendation')
                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex justify-between">
                <a href="{{ route('photos.index', $photo->inspection) }}" 
                    class="bg-gray-500 text-white px-4 py-2 rounded hover:bg-gray-600">
                    Cancel
                </a>
                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                    <i class="fas fa-save mr-2"></i>Save Changes
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
function toggleCustomFinding() {
    const select = document.getElementById('finding_select');
    const textarea = document.getElementById('custom_finding');
    textarea.classList.toggle('hidden', select.value !== 'custom');
}

function toggleCustomRecommendation() {
    const select = document.getElementById('recommendation_select');
    const textarea = document.getElementById('custom_recommendation');
    textarea.classList.toggle('hidden', select.value !== 'custom');
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    toggleCustomFinding();
    toggleCustomRecommendation();
});
</script>
@endpush
@endsection