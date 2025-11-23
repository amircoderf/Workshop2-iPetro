@extends('layouts.app')

@section('title', 'Bulk Edit Photo Reports')

@section('content')
<div class="mb-6">
    <button onclick="history.back()" class="text-blue-600 hover:text-blue-800">
        <i class="fas fa-arrow-left mr-2"></i>Back
    </button>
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
                    <p class="text-sm text-gray-600 text-center">Photo {{ $index + 1 }}</p>
                </div>

                <!-- Form Fields -->
                <div class="lg:col-span-2">
                    <input type="hidden" name="reports[{{ $index }}][photo_id]" value="{{ $photo->id }}">

                    <div class="mb-4">
                        <label class="block text-gray-700 font-bold mb-2">Caption</label>
                        <input type="text" name="reports[{{ $index }}][caption]" 
                            value="{{ old("reports.$index.caption", $photo->caption) }}"
                            class="w-full border rounded px-3 py-2">
                    </div>

                    <div class="mb-4">
                        <label class="block text-gray-700 font-bold mb-2">Finding</label>
                        <select name="reports[{{ $index }}][finding_id]" 
                            class="w-full border rounded px-3 py-2 mb-2 finding-select"
                            data-index="{{ $index }}"
                            onchange="toggleCustomField(this, 'finding')">
                            <option value="">Select a finding</option>
                            @foreach($findings as $finding)
                                <option value="{{ $finding->id }}" 
                                    {{ old("reports.$index.finding_id", $photo->photoReport?->finding_id) == $finding->id ? 'selected' : '' }}>
                                    {{ Str::limit($finding->description, 100) }}
                                </option>
                            @endforeach
                            <option value="custom">Other (Custom)</option>
                        </select>
                        
                        <textarea name="reports[{{ $index }}][custom_finding]" rows="2"
                            class="w-full border rounded px-3 py-2 custom-finding-{{ $index }} hidden"
                            placeholder="Enter custom finding">{{ old("reports.$index.custom_finding", $photo->photoReport?->custom_finding) }}</textarea>
                    </div>

                    <div class="mb-4">
                        <label class="block text-gray-700 font-bold mb-2">Recommendation</label>
                        <select name="reports[{{ $index }}][recommendation_id]" 
                            class="w-full border rounded px-3 py-2 mb-2 recommendation-select"
                            data-index="{{ $index }}"
                            onchange="toggleCustomField(this, 'recommendation')">
                            <option value="">Select a recommendation</option>
                            @foreach($recommendations as $recommendation)
                                <option value="{{ $recommendation->id }}"
                                    {{ old("reports.$index.recommendation_id", $photo->photoReport?->recommendation_id) == $recommendation->id ? 'selected' : '' }}>
                                    {{ Str::limit($recommendation->description, 100) }}
                                </option>
                            @endforeach
                            <option value="custom">Other (Custom)</option>
                        </select>
                        
                        <textarea name="reports[{{ $index }}][custom_recommendation]" rows="2"
                            class="w-full border rounded px-3 py-2 custom-recommendation-{{ $index }} hidden"
                            placeholder="Enter custom recommendation">{{ old("reports.$index.custom_recommendation", $photo->photoReport?->custom_recommendation) }}</textarea>
                    </div>
                </div>
            </div>
        </div>
        @endforeach

        <div class="flex justify-between mt-6">
            <button type="button" onclick="history.back()" 
                class="bg-gray-500 text-white px-6 py-2 rounded hover:bg-gray-600">
                Cancel
            </button>
            <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded hover:bg-blue-700">
                <i class="fas fa-save mr-2"></i>Save All Changes
            </button>
        </div>
    </form>
</div>

@push('scripts')
<script>
function toggleCustomField(select, type) {
    const index = select.dataset.index;
    const textarea = document.querySelector(`.custom-${type}-${index}`);
    textarea.classList.toggle('hidden', select.value !== 'custom');
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.finding-select').forEach(select => {
        toggleCustomField(select, 'finding');
    });
    document.querySelectorAll('.recommendation-select').forEach(select => {
        toggleCustomField(select, 'recommendation');
    });
});
</script>
@endpush
@endsection
