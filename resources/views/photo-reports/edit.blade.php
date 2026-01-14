@extends('layouts.app')

@section('title', 'Edit Photo Report')

@section('content')
<div class="max-w-4xl mx-auto">
    <div class="mb-6">
        <a href="{{ route('photos.index', $photo->inspection_id) }}" class="text-blue-600 hover:text-blue-800 font-bold">
            <i class="fas fa-arrow-left mr-2"></i>Back to Photos
        </a>
    </div>

    @if ($errors->any())
        <div class="mb-6 bg-red-100 border-l-4 border-red-500 text-red-700 p-4 rounded shadow-sm">
            <p class="font-bold"><i class="fas fa-exclamation-circle mr-2"></i>Please fix the following errors:</p>
            <ul class="list-disc ml-5 mt-2">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bg-white rounded-lg shadow-lg overflow-hidden">
        <div class="md:flex">
            <div class="md:w-1/3 bg-gray-100 p-4 border-r border-gray-200">
                <h3 class="font-bold text-gray-700 mb-2">Photo {{ $photo->photo_number }}</h3>
                <div class="border-2 border-white shadow-sm rounded overflow-hidden">
                    <a href="{{ asset('storage/' . $photo->path) }}" target="_blank">
                        <img src="{{ asset('storage/' . $photo->path) }}" alt="Inspection Photo" class="w-full h-auto object-contain">
                    </a>
                </div>
                <p class="text-xs text-gray-500 mt-2 text-center">Click image to enlarge</p>
            </div>

            <div class="md:w-2/3 p-6">
                <h2 class="text-2xl font-bold text-gray-800 mb-6">Edit Findings & Recommendations</h2>

                <form action="{{ route('photo-reports.update', $photo->id) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="mb-6">
                        <label class="block text-gray-700 font-bold mb-2">Caption (Optional)</label>
                        <input type="text" name="caption" 
                               value="{{ old('caption', $photo->caption) }}" 
                               class="w-full border rounded px-3 py-2 focus:ring focus:ring-blue-200">
                    </div>

                    <hr class="my-6 border-gray-200">

                    <div class="mb-6 p-4 bg-blue-50 rounded border border-blue-100 {{ $errors->has('finding_id') ? 'ring-2 ring-red-400' : '' }}">
                        <label class="block text-blue-900 font-bold mb-2"><i class="fas fa-search mr-2"></i>Finding</label>
                        
                        <select name="finding_id" id="finding_select" class="w-full border rounded px-3 py-2 mb-3 bg-white">
                            <option></option> 
                            
                            @foreach($findings as $f)
                                <option value="{{ $f->id }}" 
                                    {{ old('finding_id', $photoReport->finding_id ?? '') == $f->id ? 'selected' : '' }}>
                                    {{ $f->code }} {{ Str::limit($f->description, 60) }}
                                </option>
                            @endforeach
                            <option value="custom" 
                                {{ old('finding_id', $photoReport->finding_id ?? '') == 'custom' || (!empty(old('custom_finding', $photoReport->custom_finding ?? '')) && empty(old('finding_id', $photoReport->finding_id ?? ''))) ? 'selected' : '' }}>
                                ✏️ Custom Finding / Other
                            </option>
                        </select>

                        <div id="custom_finding_box" class="hidden">
                            <label class="text-xs text-gray-600 font-bold uppercase">Custom Finding Details:</label>
                            <textarea name="custom_finding" rows="3" 
                                class="w-full border rounded px-3 py-2 mt-1 focus:ring focus:ring-blue-200"
                                placeholder="Describe the finding...">{{ old('custom_finding', $photoReport->custom_finding ?? '') }}</textarea>

                            <div class="mt-2 flex items-center">
                                <input type="checkbox" name="save_custom_finding_to_master" id="save_finding_check" value="1" 
                                    class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                                <label for="save_finding_check" class="ml-2 text-sm text-gray-600 font-medium">
                                    Save to Standard List? (For future use)
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="mb-6 p-4 bg-gray-50 rounded border border-gray-200">
                        <label class="block text-gray-800 font-bold mb-2">
                            <i class="fas fa-tag mr-2 text-gray-500"></i>Finding Category
                        </label>
                        <div class="flex gap-6">
                            <label class="inline-flex items-center cursor-pointer p-2 rounded hover:bg-gray-100 transition">
                                <input type="radio" name="category" value="external" 
                                    {{ old('category', $photoReport->category ?? 'external') == 'external' ? 'checked' : '' }}
                                    class="form-radio text-blue-600 h-5 w-5 focus:ring-blue-500">
                                <span class="ml-2 text-gray-700 font-medium">External</span>
                            </label>
                            
                            <label class="inline-flex items-center cursor-pointer p-2 rounded hover:bg-gray-100 transition">
                                <input type="radio" name="category" value="internal" 
                                    {{ old('category', $photoReport->category ?? '') == 'internal' ? 'checked' : '' }}
                                    class="form-radio text-blue-600 h-5 w-5 focus:ring-blue-500">
                                <span class="ml-2 text-gray-700 font-medium">Internal</span>
                            </label>
                        </div>
                    </div>

                    <div class="mb-6 p-4 bg-green-50 rounded border border-green-100 {{ $errors->has('recommendation_id') ? 'ring-2 ring-red-400' : '' }}">
                        <label class="block text-green-900 font-bold mb-2"><i class="fas fa-tools mr-2"></i>Recommendation</label>
                        
                        <select name="recommendation_id" id="recommendation_select" class="w-full border rounded px-3 py-2 mb-3 bg-white">
                            <option></option>

                            @foreach($recommendations as $r)
                                <option value="{{ $r->id }}" 
                                    {{ old('recommendation_id', $photoReport->recommendation_id ?? '') == $r->id ? 'selected' : '' }}>
                                    {{ $r->code }} {{ Str::limit($r->description, 60) }}
                                </option>
                            @endforeach
                            <option value="custom" 
                                {{ old('recommendation_id', $photoReport->recommendation_id ?? '') == 'custom' || (!empty(old('custom_recommendation', $photoReport->custom_recommendation ?? '')) && empty(old('recommendation_id', $photoReport->recommendation_id ?? ''))) ? 'selected' : '' }}>
                                ✏️ Custom Recommendation / Other
                            </option>
                        </select>

                        <div id="custom_recommendation_box" class="hidden">
                            <label class="text-xs text-gray-600 font-bold uppercase">Custom Recommendation Details:</label>
                                <textarea name="custom_recommendation" rows="3" 
                                    class="w-full border rounded px-3 py-2 mt-1 focus:ring focus:ring-green-200"
                                    placeholder="Describe the recommendation...">{{ old('custom_recommendation', $photoReport->custom_recommendation ?? '') }}</textarea>

                                <div class="mt-2 flex items-center">
                                    <input type="checkbox" name="save_custom_recommendation_to_master" id="save_recommendation_check" value="1" 
                                        class="rounded border-gray-300 text-green-600 shadow-sm focus:border-green-300 focus:ring focus:ring-green-200 focus:ring-opacity-50">
                                    <label for="save_recommendation_check" class="ml-2 text-sm text-gray-600 font-medium">
                                        Save to Standard List? (For future use)
                                    </label>
                                </div>
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="bg-blue-600 text-white px-6 py-3 rounded-lg font-bold hover:bg-blue-700 shadow-lg transform hover:scale-105 transition">
                            <i class="fas fa-save mr-2"></i>Save Report
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function() {
    
    // 1. Initialize Finding Select2
    $('#finding_select').select2({
        placeholder: "Select Standard Finding", // Text set here
        allowClear: true,
        width: '100%'
    });

    // 2. Initialize Recommendation Select2
    $('#recommendation_select').select2({
        placeholder: "Select Standard Recommendation", // Text set here
        allowClear: true,
        width: '100%'
    });

    // 3. Logic to Show/Hide Custom Boxes
    function toggleCustom(type) {
        var selectId = '#' + type + '_select';
        var boxId = '#custom_' + type + '_box';
        var value = $(selectId).val();

        if (value === 'custom') {
            $(boxId).removeClass('hidden');
        } else {
            $(boxId).addClass('hidden');
        }
    }

    // 4. Attach Event Listeners
    $('#finding_select').on('change', function() {
        toggleCustom('finding');
    });

    $('#recommendation_select').on('change', function() {
        toggleCustom('recommendation');
    });

    // 5. Run on Page Load (to handle validation errors/old input)
    toggleCustom('finding');
    toggleCustom('recommendation');
});
</script>

<style>
/* 1. Container Styling */
.select2-container--default .select2-selection--single {
    height: 42px;
    border: 1px solid #d1d5db;
    border-radius: 0.5rem;
    display: flex;
    align-items: center;
    position: relative; /* Ensure child elements align relative to this */
}

/* 2. Text Styling */
.select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 42px;
    padding-left: 12px;
    /* ADDED: Padding right to prevent text from overlapping the X and Arrow */
    padding-right: 50px; 
    color: #374151;
    width: 100%;
}

/* 3. Arrow Styling (Existing) */
.select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 40px;
    right: 8px; /* Arrow sits 8px from the right edge */
    position: absolute; /* Ensure it stays pinned */
}

/* 4. NEW: 'X' (Clear Button) Positioning */
.select2-container--default .select2-selection--single .select2-selection__clear {
    cursor: pointer;
    float: none;             /* Disable default Select2 floating */
    position: absolute;      /* Take it out of flow to position it manually */
    right: 35px;             /* Place it to the left of the arrow (8px arrow + 20px width + gap) */
    top: 0;
    bottom: 0;
    height: 100%;            /* Full height to assist centering */
    display: flex;           /* Flexbox to center the X vertically */
    align-items: center;     /* Center vertically */
    color: #9ca3af;          /* Tailwind gray-400 */
    font-weight: bold;
    font-size: 16px;
    z-index: 10;             /* Ensure it is clickable above other elements */
}

/* Optional: Make the X red when hovered */
.select2-container--default .select2-selection--single .select2-selection__clear:hover {
    color: #dc2626; /* Tailwind red-600 */
}

/* Dropdown styling (Existing) */
.select2-dropdown {
    border: 1px solid #d1d5db;
    border-radius: 0.5rem;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    z-index: 50;
}

.select2-search--dropdown .select2-search__field {
    border: 1px solid #d1d5db;
    border-radius: 0.375rem;
    padding: 8px;
}

.select2-container--default .select2-results__option--highlighted[aria-selected] {
    background-color: #2563eb;
}

.select2-container--default .select2-selection--single .select2-selection__placeholder {
    color: #6b7280;
}
</style>
@endpush
@endsection