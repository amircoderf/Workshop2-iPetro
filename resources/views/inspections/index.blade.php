@extends('layouts.app')

@section('title', 'Inspections')

@section('content')

{{-- HEADER SECTION --}}
<div class="flex flex-col md:flex-row justify-between items-center mb-6 gap-4">
    <h1 class="text-3xl font-bold">
        @if(request('status') === 'approved') Approved Inspections
        @elseif(request('status') === 'rejected') Rejected Inspections
        @elseif(request('status') === 'pending') Pending Inspections
        @elseif(request('status') === 'draft') Unfinished Assignments
        @else All Inspections
        @endif
    </h1>

    <div class="flex gap-2">
        @if(Auth::user()->isManager())
            <a href="{{ route('inspections.create') }}" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-all">
                <i class="fas fa-plus mr-2"></i>New Inspection
            </a>
        @endif

        {{-- DOWNLOAD BUTTON: ONLY SHOW ON 'APPROVED' PAGE --}}
        @if(request('status') === 'approved')
            <button type="submit" form="bulk-form" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-all">
                <i class="fas fa-file-archive mr-2"></i>Download Selected
            </button>
        @endif
    </div>
</div>

{{-- SEARCH & FILTER SECTION --}}
<div class="bg-white rounded-lg shadow-sm p-4 mb-4 border border-gray-200">
    <form action="{{ route('inspections.index') }}" method="GET" id="filter-form">
        
        {{-- Preserve Status --}}
        @if(request('status'))
            <input type="hidden" name="status" value="{{ request('status') }}">
        @endif

        {{-- Hidden inputs for multi-select filters --}}
        <input type="hidden" name="equipment_types" id="equipment_types_input" value="{{ is_array(request('equipment_types')) ? implode(',', request('equipment_types')) : request('equipment_types') }}">
        <input type="hidden" name="plants" id="plants_input" value="{{ is_array(request('plants')) ? implode(',', request('plants')) : request('plants') }}">
        <input type="hidden" name="inspectors" id="inspectors_input" value="{{ is_array(request('inspectors')) ? implode(',', request('inspectors')) : request('inspectors') }}">
        
        <div class="flex gap-3">
            {{-- Search Box --}}
            <div class="flex-1">
                <div class="relative">
                    <input type="text" name="search" value="{{ request('search') }}" 
                           placeholder="Search by Report No or Equipment Tag..." 
                           class="w-full pl-10 pr-4 py-2.5 rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                    <i class="fas fa-search absolute left-3 top-3.5 text-gray-400"></i>
                </div>
            </div>

            {{-- Advanced Filter Button --}}
            <button type="button" id="open-filter-modal" 
                    class="px-4 py-2.5 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-all shadow-sm flex items-center gap-2">
                <i class="fas fa-sliders-h"></i>
                <span>Filters</span>
                @php
                    $activeFilters = 0;
                    if(request('equipment_types')) $activeFilters++;
                    if(request('plants')) $activeFilters++;
                    if(request('inspectors')) $activeFilters++;
                    if(request('date_from')) $activeFilters++;
                    if(request('date_to')) $activeFilters++;
                @endphp
                @if($activeFilters > 0)
                    <span class="bg-white text-blue-600 px-2 py-0.5 rounded-full text-xs font-bold">{{ $activeFilters }}</span>
                @endif
            </button>

            {{-- Apply/Search Button --}}
            <button type="submit" class="px-6 py-2.5 bg-gray-800 text-white rounded-lg hover:bg-gray-700 transition-all shadow-sm">
                <i class="fas fa-search mr-1"></i> Search
            </button>

            {{-- Reset Button --}}
            <a href="{{ route('inspections.index', ['status' => request('status')]) }}" 
               class="px-4 py-2.5 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-all flex items-center" 
               title="Reset All Filters">
                <i class="fas fa-undo"></i>
            </a>
        </div>
    </form>
</div>

{{-- ACTIVE FILTERS DISPLAY --}}
@php
    $activeEquipmentTypes = request('equipment_types') ? (is_array(request('equipment_types')) ? request('equipment_types') : explode(',', request('equipment_types'))) : [];
    $activePlants = request('plants') ? (is_array(request('plants')) ? request('plants') : explode(',', request('plants'))) : [];
    $activeInspectors = request('inspectors') ? (is_array(request('inspectors')) ? request('inspectors') : explode(',', request('inspectors'))) : [];
@endphp

@if(!empty($activeEquipmentTypes) || !empty($activePlants) || !empty($activeInspectors) || request('date_from') || request('date_to'))
<div class="bg-blue-50 border border-blue-200 rounded-lg p-3 mb-4">
    <div class="flex items-center justify-between mb-2">
        <span class="text-sm font-semibold text-blue-900">
            <i class="fas fa-filter mr-1"></i>Active Filters:
        </span>
        <a href="{{ route('inspections.index', ['status' => request('status')]) }}" 
           class="text-xs text-blue-600 hover:text-blue-800 font-medium">
            Clear All
        </a>
    </div>
    <div class="flex flex-wrap gap-2">
        @foreach($activeEquipmentTypes as $typeId)
            <span class="inline-flex items-center gap-1 px-3 py-1 bg-white border border-blue-300 rounded-full text-xs font-medium text-blue-800">
                <i class="fas fa-cog"></i>
                {{ $typeId }}
                <button type="button" onclick="removeFilter('equipment_types', '{{ $typeId }}')" class="ml-1 text-blue-600 hover:text-blue-800">
                    <i class="fas fa-times"></i>
                </button>
            </span>
        @endforeach
        @foreach($activePlants as $plantId)
            @php $plant = $plants->find($plantId); @endphp
            @if($plant)
            <span class="inline-flex items-center gap-1 px-3 py-1 bg-white border border-green-300 rounded-full text-xs font-medium text-green-800">
                <i class="fas fa-industry"></i>
                {{ $plant->name }}
                <button type="button" onclick="removeFilter('plants', '{{ $plantId }}')" class="ml-1 text-green-600 hover:text-green-800">
                    <i class="fas fa-times"></i>
                </button>
            </span>
            @endif
        @endforeach
        @foreach($activeInspectors as $inspectorId)
            @php $inspector = $inspectors->find($inspectorId); @endphp
            @if($inspector)
            <span class="inline-flex items-center gap-1 px-3 py-1 bg-white border border-purple-300 rounded-full text-xs font-medium text-purple-800">
                <i class="fas fa-user"></i>
                {{ $inspector->name }}
                <button type="button" onclick="removeFilter('inspectors', '{{ $inspectorId }}')" class="ml-1 text-purple-600 hover:text-purple-800">
                    <i class="fas fa-times"></i>
                </button>
            </span>
            @endif
        @endforeach
        @if(request('date_from'))
            <span class="inline-flex items-center gap-1 px-3 py-1 bg-white border border-gray-300 rounded-full text-xs font-medium text-gray-800">
                <i class="fas fa-calendar"></i>
                From: {{ request('date_from') }}
            </span>
        @endif
        @if(request('date_to'))
            <span class="inline-flex items-center gap-1 px-3 py-1 bg-white border border-gray-300 rounded-full text-xs font-medium text-gray-800">
                <i class="fas fa-calendar"></i>
                To: {{ request('date_to') }}
            </span>
        @endif
    </div>
</div>
@endif

{{-- TABLE SECTION --}}
<form id="bulk-form" action="{{ route('inspections.bulk_download') }}" method="POST">
    @csrf
    <div class="bg-white rounded-lg shadow-lg overflow-hidden">
        <table class="min-w-full">
            <thead class="bg-gradient-to-r from-gray-50 to-gray-100">
                <tr>
                    {{-- CHECKBOX HEADER: ONLY ON 'APPROVED' PAGE --}}
                    @if(request('status') === 'approved')
                        <th class="px-6 py-3 text-left w-10">
                            <input type="checkbox" id="select-all" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                        </th>
                    @endif

                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Report No</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Equipment</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Inspector</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @forelse($inspections as $inspection)
                    <tr class="hover:bg-blue-50 transition-all duration-200">
                        
                        {{-- CHECKBOX ROW: ONLY ON 'APPROVED' PAGE --}}
                        @if(request('status') === 'approved')
                            <td class="px-6 py-4">
                                <input type="checkbox" name="selected_inspections[]" value="{{ $inspection->id }}" class="inspection-checkbox rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                            </td>
                        @endif
                        
                        <td class="px-6 py-4 font-semibold text-gray-900 cursor-pointer" onclick="window.location='{{ route('inspections.show', $inspection) }}'">
                            {{ $inspection->report_no }}
                        </td>
                        <td class="px-6 py-4 cursor-pointer" onclick="window.location='{{ route('inspections.show', $inspection) }}'">
                            <div class="font-medium text-gray-900">{{ $inspection->equipment->tag_no }}</div>
                            <div class="text-sm text-gray-500">{{ $inspection->equipment->description }}</div>
                        </td>
                        <td class="px-6 py-4 text-gray-700">{{ $inspection->inspector->name }}</td>
                        <td class="px-6 py-4 text-gray-700">{{ $inspection->report_date->format('d M Y') }}</td>
                        <td class="px-6 py-4">
                            <span class="px-3 py-1 text-xs font-semibold rounded-full shadow-sm
                                @if($inspection->status === 'approved') bg-green-100 text-green-800
                                @elseif($inspection->status === 'rejected') bg-red-100 text-red-800
                                @elseif($inspection->status === 'pending') bg-yellow-100 text-yellow-800
                                @else bg-gray-100 text-gray-800
                                @endif">
                                {{ ucfirst($inspection->status) }}
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            <a href="{{ route('inspections.show', $inspection) }}" class="text-blue-600 hover:text-blue-800 mr-3 inline-block transition-transform hover:scale-110">
                                <i class="fas fa-eye"></i>
                            </a>
                            <a href="{{ route('photos.index', $inspection) }}" class="text-green-600 hover:text-green-800 inline-block transition-transform hover:scale-110">
                                <i class="fas fa-images"></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        {{-- COLSPAN ADJUSTMENT --}}
                        <td colspan="{{ request('status') === 'approved' ? '7' : '6' }}" class="px-6 py-12 text-center text-gray-500">
                            <i class="fas fa-search text-4xl mb-3 text-gray-300"></i>
                            <p class="text-lg">No inspections found matching filters</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</form>

<div class="mt-6">
    {{ $inspections->links() }}
</div>

@if(request('status') === 'approved')
<script>
    document.getElementById('select-all').addEventListener('change', function() {
        var checkboxes = document.querySelectorAll('.inspection-checkbox');
        for (var checkbox of checkboxes) {
            checkbox.checked = this.checked;
        }
    });
</script>
@endif

{{-- FILTER MODAL POPUP --}}
<div id="filter-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center">
    <div class="bg-white rounded-lg shadow-xl max-w-4xl w-full mx-4 max-h-[90vh] overflow-hidden">
        {{-- Modal Header --}}
        <div class="bg-gradient-to-r from-blue-600 to-blue-700 px-6 py-4 flex items-center justify-between">
            <h3 class="text-xl font-bold text-white">
                <i class="fas fa-sliders-h mr-2"></i>Advanced Filters
            </h3>
            <button type="button" id="close-modal" class="text-white hover:text-gray-200 text-2xl">
                <i class="fas fa-times"></i>
            </button>
        </div>

        {{-- Modal Body --}}
        <div class="p-6 overflow-y-auto" style="max-height: calc(90vh - 140px);">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                
                {{-- Equipment Type Filter --}}
                <div class="border border-gray-200 rounded-lg p-4">
                    <label class="block text-sm font-semibold text-gray-700 mb-3">
                        <i class="fas fa-cog text-blue-600 mr-2"></i>Equipment Type
                    </label>
                    <div class="mb-3">
                        <input type="text" id="equipment-type-search" 
                               placeholder="Type to search equipment types..." 
                               class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div id="equipment-type-list" class="space-y-2 max-h-48 overflow-y-auto border border-gray-200 rounded p-2">
                        @foreach($equipmentTypes as $type)
                        <label class="flex items-center p-2 hover:bg-gray-50 rounded cursor-pointer equipment-type-item">
                            <input type="checkbox" 
                                   class="equipment-type-checkbox rounded border-gray-300 text-blue-600 focus:ring-blue-500" 
                                   value="{{ $type }}" 
                                   {{ in_array($type, $activeEquipmentTypes) ? 'checked' : '' }}>
                            <span class="ml-2 text-sm text-gray-700">{{ $type }}</span>
                        </label>
                        @endforeach
                    </div>
                    <div class="mt-2 text-xs text-gray-500">
                        <span id="equipment-type-count">{{ count($activeEquipmentTypes) }}</span> selected
                    </div>
                </div>

                {{-- Plant Filter --}}
                <div class="border border-gray-200 rounded-lg p-4">
                    <label class="block text-sm font-semibold text-gray-700 mb-3">
                        <i class="fas fa-industry text-green-600 mr-2"></i>Plant
                    </label>
                    <div class="mb-3">
                        <input type="text" id="plant-search" 
                               placeholder="Type to search plants..." 
                               class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div id="plant-list" class="space-y-2 max-h-48 overflow-y-auto border border-gray-200 rounded p-2">
                        @foreach($plants as $plant)
                        <label class="flex items-center p-2 hover:bg-gray-50 rounded cursor-pointer plant-item">
                            <input type="checkbox" 
                                   class="plant-checkbox rounded border-gray-300 text-green-600 focus:ring-green-500" 
                                   value="{{ $plant->id }}" 
                                   {{ in_array($plant->id, $activePlants) ? 'checked' : '' }}>
                            <span class="ml-2 text-sm text-gray-700">{{ $plant->name }}</span>
                        </label>
                        @endforeach
                    </div>
                    <div class="mt-2 text-xs text-gray-500">
                        <span id="plant-count">{{ count($activePlants) }}</span> selected
                    </div>
                </div>

                {{-- Inspector Filter (Manager Only) --}}
                @if(Auth::user()->isManager())
                <div class="border border-gray-200 rounded-lg p-4">
                    <label class="block text-sm font-semibold text-gray-700 mb-3">
                        <i class="fas fa-user text-purple-600 mr-2"></i>Inspector
                    </label>
                    <div class="mb-3">
                        <input type="text" id="inspector-search" 
                               placeholder="Type to search inspectors..." 
                               class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div id="inspector-list" class="space-y-2 max-h-48 overflow-y-auto border border-gray-200 rounded p-2">
                        @foreach($inspectors as $inspector)
                        <label class="flex items-center p-2 hover:bg-gray-50 rounded cursor-pointer inspector-item">
                            <input type="checkbox" 
                                   class="inspector-checkbox rounded border-gray-300 text-purple-600 focus:ring-purple-500" 
                                   value="{{ $inspector->id }}" 
                                   {{ in_array($inspector->id, $activeInspectors) ? 'checked' : '' }}>
                            <span class="ml-2 text-sm text-gray-700">{{ $inspector->name }}</span>
                        </label>
                        @endforeach
                    </div>
                    <div class="mt-2 text-xs text-gray-500">
                        <span id="inspector-count">{{ count($activeInspectors) }}</span> selected
                    </div>
                </div>
                @endif

                {{-- Date Range Filter --}}
                <div class="border border-gray-200 rounded-lg p-4">
                    <label class="block text-sm font-semibold text-gray-700 mb-3">
                        <i class="fas fa-calendar text-orange-600 mr-2"></i>Date Range
                    </label>
                    <div class="space-y-3">
                        <div>
                            <label class="block text-xs text-gray-600 mb-1">From Date</label>
                            <input type="date" id="date-from" value="{{ request('date_from') }}" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-xs text-gray-600 mb-1">To Date</label>
                            <input type="date" id="date-to" value="{{ request('date_to') }}" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm focus:ring-2 focus:ring-blue-500">
                        </div>
                    </div>
                </div>

            </div>
        </div>

        {{-- Modal Footer --}}
        <div class="bg-gray-50 px-6 py-4 flex items-center justify-between border-t border-gray-200">
            <button type="button" id="clear-all-filters" class="text-sm text-red-600 hover:text-red-800 font-medium">
                <i class="fas fa-trash mr-1"></i>Clear All Filters
            </button>
            <div class="flex gap-3">
                <button type="button" id="cancel-modal" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-all">
                    Cancel
                </button>
                <button type="button" id="apply-filters" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-all shadow-sm">
                    <i class="fas fa-check mr-1"></i>Apply Filters
                </button>
            </div>
        </div>
    </div>
</div>

<script>
// Filter Modal Management
const modal = document.getElementById('filter-modal');
const openModalBtn = document.getElementById('open-filter-modal');
const closeModalBtn = document.getElementById('close-modal');
const cancelModalBtn = document.getElementById('cancel-modal');
const applyFiltersBtn = document.getElementById('apply-filters');
const clearAllBtn = document.getElementById('clear-all-filters');

// Open modal
openModalBtn?.addEventListener('click', () => {
    modal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
});

// Close modal
function closeModal() {
    modal.classList.add('hidden');
    document.body.style.overflow = '';
}

closeModalBtn?.addEventListener('click', closeModal);
cancelModalBtn?.addEventListener('click', closeModal);
modal?.addEventListener('click', (e) => {
    if (e.target === modal) closeModal();
});

// Search functionality for Equipment Types
const equipmentTypeSearch = document.getElementById('equipment-type-search');
const equipmentTypeItems = document.querySelectorAll('.equipment-type-item');

equipmentTypeSearch?.addEventListener('input', (e) => {
    const searchTerm = e.target.value.toLowerCase();
    equipmentTypeItems.forEach(item => {
        const text = item.textContent.toLowerCase();
        item.style.display = text.includes(searchTerm) ? '' : 'none';
    });
});

// Search functionality for Plants
const plantSearch = document.getElementById('plant-search');
const plantItems = document.querySelectorAll('.plant-item');

plantSearch?.addEventListener('input', (e) => {
    const searchTerm = e.target.value.toLowerCase();
    plantItems.forEach(item => {
        const text = item.textContent.toLowerCase();
        item.style.display = text.includes(searchTerm) ? '' : 'none';
    });
});

// Search functionality for Inspectors
const inspectorSearch = document.getElementById('inspector-search');
const inspectorItems = document.querySelectorAll('.inspector-item');

inspectorSearch?.addEventListener('input', (e) => {
    const searchTerm = e.target.value.toLowerCase();
    inspectorItems.forEach(item => {
        const text = item.textContent.toLowerCase();
        item.style.display = text.includes(searchTerm) ? '' : 'none';
    });
});

// Update count on checkbox change
document.querySelectorAll('.equipment-type-checkbox').forEach(cb => {
    cb.addEventListener('change', () => {
        const count = document.querySelectorAll('.equipment-type-checkbox:checked').length;
        document.getElementById('equipment-type-count').textContent = count;
    });
});

document.querySelectorAll('.plant-checkbox').forEach(cb => {
    cb.addEventListener('change', () => {
        const count = document.querySelectorAll('.plant-checkbox:checked').length;
        document.getElementById('plant-count').textContent = count;
    });
});

document.querySelectorAll('.inspector-checkbox').forEach(cb => {
    cb.addEventListener('change', () => {
        const count = document.querySelectorAll('.inspector-checkbox:checked').length;
        document.getElementById('inspector-count').textContent = count;
    });
});

// Apply filters
applyFiltersBtn?.addEventListener('click', () => {
    // Get selected equipment types
    const selectedTypes = Array.from(document.querySelectorAll('.equipment-type-checkbox:checked'))
        .map(cb => cb.value);
    document.getElementById('equipment_types_input').value = selectedTypes.join(',');
    
    // Get selected plants
    const selectedPlants = Array.from(document.querySelectorAll('.plant-checkbox:checked'))
        .map(cb => cb.value);
    document.getElementById('plants_input').value = selectedPlants.join(',');
    
    // Get selected inspectors
    const selectedInspectors = Array.from(document.querySelectorAll('.inspector-checkbox:checked'))
        .map(cb => cb.value);
    document.getElementById('inspectors_input').value = selectedInspectors.join(',');
    
    // Get dates
    const dateFrom = document.getElementById('date-from')?.value;
    const dateTo = document.getElementById('date-to')?.value;
    
    // Update form with dates
    if (dateFrom) {
        let dateFromInput = document.querySelector('input[name="date_from"]');
        if (!dateFromInput) {
            dateFromInput = document.createElement('input');
            dateFromInput.type = 'hidden';
            dateFromInput.name = 'date_from';
            document.getElementById('filter-form').appendChild(dateFromInput);
        }
        dateFromInput.value = dateFrom;
    }
    
    if (dateTo) {
        let dateToInput = document.querySelector('input[name="date_to"]');
        if (!dateToInput) {
            dateToInput = document.createElement('input');
            dateToInput.type = 'hidden';
            dateToInput.name = 'date_to';
            document.getElementById('filter-form').appendChild(dateToInput);
        }
        dateToInput.value = dateTo;
    }
    
    // Submit form
    document.getElementById('filter-form').submit();
});

// Clear all filters
clearAllBtn?.addEventListener('click', () => {
    document.querySelectorAll('.equipment-type-checkbox').forEach(cb => cb.checked = false);
    document.querySelectorAll('.plant-checkbox').forEach(cb => cb.checked = false);
    document.querySelectorAll('.inspector-checkbox').forEach(cb => cb.checked = false);
    document.getElementById('date-from').value = '';
    document.getElementById('date-to').value = '';
    
    // Update counts
    document.getElementById('equipment-type-count').textContent = '0';
    document.getElementById('plant-count').textContent = '0';
    document.getElementById('inspector-count').textContent = '0';
});

// Remove individual filter
function removeFilter(filterType, value) {
    const input = document.getElementById(filterType + '_input');
    if (input) {
        const values = input.value.split(',').filter(v => v && v !== value);
        input.value = values.join(',');
    }
    document.getElementById('filter-form').submit();
}
</script>

@endsection