@extends('layouts.app')

@section('title', 'Create Inspection')

@section('content')
<div class="max-w-2xl mx-auto">
    <h1 class="text-3xl font-bold mb-6">Create New Inspection</h1>

    <div class="bg-white rounded-lg shadow p-6">
        <form method="POST" action="{{ route('inspections.store') }}">
            @csrf

            <div class="mb-4">
                <label class="block text-gray-700 font-bold mb-2">Equipment</label>
                <select name="equipment_id" required class="w-full border rounded px-3 py-2" id="equipment-select">
                    <option value="">Select Equipment</option>
                    @foreach($equipment as $equip)
                        <option value="{{ $equip->id }}" 
                                data-status="{{ $equip->status }}"
                                data-type="{{ $equip->equipment_type }}"
                                data-manufacturer="{{ $equip->manufacturer }}"
                                data-serial="{{ $equip->serial_number }}"
                                {{ $equip->status == 'out_of_service' ? 'disabled' : '' }}>
                            {{ $equip->tag_no }} - {{ $equip->description }} ({{ $equip->plant->name }})
                            @if($equip->equipment_type) - {{ $equip->equipment_type }} @endif
                            @if($equip->status == 'standby') ⚠️ Standby @endif
                            @if($equip->status == 'out_of_service') ❌ Out of Service @endif
                        </option>
                    @endforeach
                </select>
                @error('equipment_id')
                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                @enderror
                
                <!-- Equipment Status Warning -->
                <div id="equipment-warning" class="hidden mt-2 p-3 rounded-lg"></div>
                
                <!-- Equipment Details -->
                <div id="equipment-details" class="hidden mt-3 p-3 bg-gray-50 rounded-lg">
                    <h4 class="text-sm font-semibold text-gray-700 mb-2">Equipment Details</h4>
                    <div class="grid grid-cols-2 gap-2 text-sm">
                        <div>
                            <span class="text-gray-600">Type:</span>
                            <span id="detail-type" class="font-medium text-gray-900"></span>
                        </div>
                        <div>
                            <span class="text-gray-600">Manufacturer:</span>
                            <span id="detail-manufacturer" class="font-medium text-gray-900"></span>
                        </div>
                        <div class="col-span-2">
                            <span class="text-gray-600">Serial Number:</span>
                            <span id="detail-serial" class="font-medium text-gray-900"></span>
                        </div>
                    </div>
                </div>
            </div>

            <script>
            document.getElementById('equipment-select').addEventListener('change', function() {
                const selected = this.options[this.selectedIndex];
                const status = selected.dataset.status;
                const type = selected.dataset.type;
                const manufacturer = selected.dataset.manufacturer;
                const serial = selected.dataset.serial;
                
                const warning = document.getElementById('equipment-warning');
                const details = document.getElementById('equipment-details');
                
                if (this.value) {
                    // Show details
                    details.classList.remove('hidden');
                    document.getElementById('detail-type').textContent = type || 'Not specified';
                    document.getElementById('detail-manufacturer').textContent = manufacturer || 'Not specified';
                    document.getElementById('detail-serial').textContent = serial || 'Not specified';
                    
                    // Show warning if needed
                    if (status === 'standby') {
                        warning.className = 'mt-2 p-3 rounded-lg bg-yellow-50 border-l-4 border-yellow-400';
                        warning.innerHTML = '<p class="text-sm text-yellow-700"><i class="fas fa-exclamation-triangle mr-2"></i>This equipment is currently on standby.</p>';
                        warning.classList.remove('hidden');
                    } else if (status === 'out_of_service') {
                        warning.className = 'mt-2 p-3 rounded-lg bg-red-50 border-l-4 border-red-400';
                        warning.innerHTML = '<p class="text-sm text-red-700"><i class="fas fa-ban mr-2"></i>This equipment is out of service and cannot be inspected.</p>';
                        warning.classList.remove('hidden');
                    } else {
                        warning.classList.add('hidden');
                    }
                } else {
                    warning.classList.add('hidden');
                    details.classList.add('hidden');
                }
            });
            </script>

            <div class="mb-4">
                <label class="block text-gray-700 font-bold mb-2">Inspector</label>
                <select name="inspector_id" required class="w-full border rounded px-3 py-2" id="inspector-select">
                    <option value="">Select Inspector</option>
                    @foreach($inspectors as $inspector)
                        <option value="{{ $inspector->id }}">
                            {{ $inspector->name }}
                            @if($inspector->qualification)
                                - {{ $inspector->qualification }}
                            @endif
                        </option>
                    @endforeach
                </select>
                @error('inspector_id')
                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="mb-4">
                <label class="block text-gray-700 font-bold mb-2">Report Date</label>
                <input type="date" name="report_date" required value="{{ old('report_date', date('Y-m-d')) }}"
                    class="w-full border rounded px-3 py-2">
                @error('report_date')
                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="mb-6">
                <label class="block text-gray-700 font-bold mb-2">Due Date</label>
                <input type="date" name="due_date" required value="{{ old('due_date') }}"
                    class="w-full border rounded px-3 py-2">
                @error('due_date')
                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex justify-between">
                <a href="{{ route('inspections.index') }}" class="bg-gray-500 text-white px-4 py-2 rounded hover:bg-gray-600">
                    Cancel
                </a>
                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                    Create Inspection
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<!-- Select2 CSS -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<!-- Select2 JS -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function() {
    // Initialize Select2 for Equipment dropdown
    $('#equipment-select').select2({
        placeholder: 'Search equipment by tag, description, or plant...',
        allowClear: true,
        width: '100%',
        matcher: function(params, data) {
            // If there are no search terms, return all data
            if ($.trim(params.term) === '') {
                return data;
            }

            // Do not display the item if there is no 'text' property
            if (typeof data.text === 'undefined') {
                return null;
            }

            // Search in text and data attributes
            var searchText = params.term.toLowerCase();
            var optionText = data.text.toLowerCase();
            
            // Get additional data attributes
            var $option = $(data.element);
            var type = ($option.data('type') || '').toString().toLowerCase();
            var manufacturer = ($option.data('manufacturer') || '').toString().toLowerCase();
            var serial = ($option.data('serial') || '').toString().toLowerCase();
            
            // Check if search term matches any field
            if (optionText.indexOf(searchText) > -1 || 
                type.indexOf(searchText) > -1 || 
                manufacturer.indexOf(searchText) > -1 || 
                serial.indexOf(searchText) > -1) {
                return data;
            }

            return null;
        }
    });

    // Initialize Select2 for Inspector dropdown
    $('#inspector-select').select2({
        placeholder: 'Search inspector by name or qualification...',
        allowClear: true,
        width: '100%'
    });

    // Trigger change event on equipment select to show details
    $('#equipment-select').on('select2:select', function(e) {
        $(this).trigger('change');
    });
});
</script>

<style>
/* Style Select2 to match existing form styling */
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

.select2-dropdown {
    border: 1px solid #d1d5db;
    border-radius: 0.375rem;
}

.select2-container--default .select2-results__option--highlighted[aria-selected] {
    background-color: #3b82f6;
}

.select2-search--dropdown .select2-search__field {
    border: 1px solid #d1d5db;
    border-radius: 0.375rem;
    padding: 8px 12px;
}

.select2-container--default .select2-selection--single .select2-selection__placeholder {
    color: #9ca3af;
}
</style>
@endpush
@endsection