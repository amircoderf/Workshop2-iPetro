@extends('layouts.app')

@section('title', 'Bulk Edit Photo Reports')

@section('content')
<div class="mb-6">
    {{-- Get inspection ID from the first photo --}}
    @php $inspectionId = $photos->first()->inspection_id; @endphp

    <a href="{{ route('photos.index', $inspectionId) }}" class="text-blue-600 hover:text-blue-800 font-bold inline-flex items-center">
        <i class="fas fa-arrow-left mr-2"></i>Back to Photos
    </a>
</div>

<div class="bg-white rounded-lg shadow p-6">
    <h2 class="text-2xl font-bold mb-6">Bulk Edit Photo Reports ({{ $photos->count() }} photos)</h2>

    <form method="POST" action="{{ route('photo-reports.bulk-update') }}">
        @csrf

        @foreach($photos as $index => $photo)
        <div class="border-b pb-6 mb-6 last:border-0">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                <!-- Photo Preview -->
                <div>
                    <img src="{{ $photo->url }}" alt="Photo" class="w-full rounded mb-2">
                    <p class="text-sm text-gray-600 text-center font-bold">
                        Photo {{ $photo->photo_group }}.{{ $photo->group_position }}
                    </p>
                </div>

                <!-- Form Fields -->
                <div class="lg:col-span-2">
                    <input type="hidden" name="reports[{{ $index }}][photo_id]" value="{{ $photo->id }}">

                    <div class="mb-4">
                        <label class="block text-gray-700 font-bold mb-2">Caption (Optional)</label>
                        <input type="text" name="reports[{{ $index }}][caption]" 
                            value="{{ old("reports.$index.caption", $photo->caption) }}"
                            class="w-full border rounded px-3 py-2">
                    </div>

                    <div class="mb-4">
                        <label class="block text-gray-700 font-bold mb-2">Finding</label>
                        <select name="reports[{{ $index }}][finding_id]" 
                            class="w-full border rounded px-3 py-2 mb-2 finding-select select2-finding"
                            data-index="{{ $index }}"
                            onchange="toggleCustomField(this, 'finding')">
                            <option value="">Select a finding</option>
                            @foreach($findings as $finding)
                                <option value="{{ $finding->id }}" 
                                    data-category="{{ $finding->category }}"
                                    @if(old("reports.$index.finding_id"))
                                        {{ old("reports.$index.finding_id") == $finding->id ? 'selected' : '' }}
                                    @elseif($photo->photoReport && !$photo->photoReport->custom_finding)
                                        {{ $photo->photoReport->finding_id == $finding->id ? 'selected' : '' }}
                                    @endif>
                                    {{ $finding->description }}
                                </option>
                            @endforeach
                            <option value="custom">Other (Custom)</option>
                        </select>
                        
                        <textarea name="reports[{{ $index }}][custom_finding]" rows="2"
                            class="w-full border rounded px-3 py-2 custom-finding-{{ $index }} {{ ($photo->photoReport && $photo->photoReport->custom_finding && !$photo->photoReport->finding_id) ? '' : 'hidden' }}"
                            placeholder="Enter custom finding">{{ old("reports.$index.custom_finding", $photo->photoReport?->custom_finding) }}</textarea>
                    </div>

                    <div class="mb-4">
                        <label class="block text-gray-700 font-bold mb-2">
                            <i class="fas fa-tags mr-2 text-gray-500"></i>Finding Category
                        </label>
                        <div class="flex gap-6">
                            <label class="inline-flex items-center cursor-pointer">
                                <input type="radio" 
                                    name="reports[{{ $index }}][category]" 
                                    value="external" 
                                    {{ old("reports.$index.category", $photo->photoReport->category ?? 'external') == 'external' ? 'checked' : '' }}
                                    class="form-radio text-blue-600 h-4 w-4">
                                <span class="ml-2 text-gray-700">External</span>
                            </label>
                            
                            <label class="inline-flex items-center cursor-pointer">
                                <input type="radio" 
                                    name="reports[{{ $index }}][category]" 
                                    value="internal" 
                                    {{ old("reports.$index.category", $photo->photoReport->category ?? '') == 'internal' ? 'checked' : '' }}
                                    class="form-radio text-blue-600 h-4 w-4">
                                <span class="ml-2 text-gray-700">Internal</span>
                            </label>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="block text-gray-700 font-bold mb-2">Recommendation</label>
                        <select name="reports[{{ $index }}][recommendation_id]" 
                            class="w-full border rounded px-3 py-2 mb-2 recommendation-select select2-recommendation"
                            data-index="{{ $index }}"
                            onchange="toggleCustomField(this, 'recommendation')">
                            <option value="">Select a recommendation</option>
                            @foreach($recommendations as $recommendation)
                                <option value="{{ $recommendation->id }}"
                                    @if(old("reports.$index.recommendation_id"))
                                        {{ old("reports.$index.recommendation_id") == $recommendation->id ? 'selected' : '' }}
                                    @elseif($photo->photoReport && !$photo->photoReport->custom_recommendation)
                                        {{ $photo->photoReport->recommendation_id == $recommendation->id ? 'selected' : '' }}
                                    @endif>
                                    {{ $recommendation->description }}  
                                </option>
                            @endforeach
                            <option value="custom">Other (Custom)</option>
                        </select>
                        
                        <textarea name="reports[{{ $index }}][custom_recommendation]" rows="2"
                            class="w-full border rounded px-3 py-2 custom-recommendation-{{ $index }} {{ ($photo->photoReport && $photo->photoReport->custom_recommendation && !$photo->photoReport->recommendation_id) ? '' : 'hidden' }}"
                            placeholder="Enter custom recommendation">{{ old("reports.$index.custom_recommendation", $photo->photoReport?->custom_recommendation) }}</textarea>
                    </div>
                </div>
            </div>
        </div>
        @endforeach

        <div class="flex justify-between mt-6">
            <a href="{{ route('photos.index', $inspectionId) }}" 
                class="bg-gray-500 text-white px-6 py-2 rounded hover:bg-gray-600 inline-block text-center">
                    Cancel
                </a>
            <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded hover:bg-blue-700">
                <i class="fas fa-save mr-2"></i>Save All Changes
            </button>
        </div>
    </form>
</div>

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
.select2-container--default .select2-selection--single {
    height: 42px;
    border: 1px solid #d1d5db;
    border-radius: 0.375rem;
}
.select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 42px;
    padding-left: 12px;
}
.select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 40px;
}
.select2-container {
    width: 100% !important;
}
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
function toggleCustomField(select, type) {
    const index = select.dataset.index;
    const textarea = document.querySelector(`.custom-${type}-${index}`);
    textarea.classList.toggle('hidden', select.value !== 'custom');
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    // Initialize Select2 for findings with search
    $('.select2-finding').select2({
        placeholder: 'Search and select a finding...',
        allowClear: true,
        width: '100%',
        matcher: function(params, data) {
            // If there are no search terms, return all data
            if ($.trim(params.term) === '') {
                return data;
            }
            
            // Skip if no text
            if (typeof data.text === 'undefined') {
                return null;
            }
            
            // Search in text
            if (data.text.toLowerCase().indexOf(params.term.toLowerCase()) > -1) {
                return data;
            }
            
            return null;
        }
    }).on('change', function() {
        toggleCustomField(this, 'finding');
    });
    
    // Initialize Select2 for recommendations with search
    $('.select2-recommendation').select2({
        placeholder: 'Search and select a recommendation...',
        allowClear: true,
        width: '100%',
        matcher: function(params, data) {
            if ($.trim(params.term) === '') {
                return data;
            }
            
            if (typeof data.text === 'undefined') {
                return null;
            }
            
            if (data.text.toLowerCase().indexOf(params.term.toLowerCase()) > -1) {
                return data;
            }
            
            return null;
        }       
    }).on('change', function() {
        toggleCustomField(this, 'recommendation');
    });
    
    // Initialize custom field visibility and set 'custom' option if needed
    document.querySelectorAll('.finding-select').forEach(select => {
        const index = select.dataset.index;
        const customField = document.querySelector(`.custom-finding-${index}`);
        
        // If custom field has value and no standard option is selected, select 'custom'
        if (customField && customField.value.trim() && !select.value) {
            select.value = 'custom';
        }
        toggleCustomField(select, 'finding');
    });
    
    document.querySelectorAll('.recommendation-select').forEach(select => {
        const index = select.dataset.index;
        const customField = document.querySelector(`.custom-recommendation-${index}`);
        
        // If custom field has value and no standard option is selected, select 'custom'
        if (customField && customField.value.trim() && !select.value) {
            select.value = 'custom';
        }
        toggleCustomField(select, 'recommendation');
    });
});
</script>
@endpush
@endsection
