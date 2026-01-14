@extends('layouts.app')

@section('title', 'Create Inspection')

@section('content')
<div class="max-w-2xl mx-auto">
    <h1 class="text-3xl font-bold mb-6">Create New Inspection</h1>

    <div class="bg-white rounded-lg shadow p-6">
        <form method="POST" action="{{ route('inspections.store') }}">
            @csrf

            <div class="mb-4">
                <label class="block text-gray-700 font-bold mb-2">Plant</label>
                <select id="plant-select" class="w-full border rounded px-3 py-2">
                    <option value="">Select Plant</option>
                    @foreach($plants as $plant)
                        <option value="{{ $plant->id }}" {{ old('plant_id') == $plant->id ? 'selected' : '' }}>
                            {{ $plant->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="mb-4">
                <label class="block text-gray-700 font-bold mb-2">Equipment</label>
                <select name="equipment_id" required class="w-full border rounded px-3 py-2" id="equipment-select" disabled>
                    <option value="">Select Plant First</option>
                </select>
                @error('equipment_id')
                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                @enderror
                
                <div id="equipment-warning" class="hidden mt-2 p-3 rounded-lg"></div>
                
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
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function() {
    // 1. Initialize Plant Select2
    $('#plant-select').select2({
        placeholder: 'Select Plant',
        allowClear: true,
        width: '100%'
    });

    // 2. Initialize Equipment Select2
    $('#equipment-select').select2({
        placeholder: 'Select Plant First',
        allowClear: true,
        width: '100%'
    });

    // 3. Initialize Inspector Select2
    $('#inspector-select').select2({
        placeholder: 'Search inspector by name or qualification...',
        allowClear: true,
        width: '100%'
    });

    // --- AJAX LOGIC: Handle Plant Change ---
    $('#plant-select').on('change', function() {
        var plantId = $(this).val();
        var $equipSelect = $('#equipment-select');

        // Clear existing options
        $equipSelect.empty().append('<option value="">Select Equipment</option>');
        $equipSelect.prop('disabled', true);
        
        // Hide details box if plant changes
        $('#equipment-details, #equipment-warning').addClass('hidden');

        if (plantId) {
            // Fetch equipment via AJAX
            $.ajax({
                url: '/plants/' + plantId + '/equipment',
                type: 'GET',
                dataType: 'json',
                success: function(data) {
                    if (data.length === 0) {
                        $equipSelect.append('<option value="" disabled>No equipment found</option>');
                    } else {
                        // Loop through data and create options with data-attributes
                        $.each(data, function(index, equip) {
                            var label = equip.tag_no + ' - ' + equip.description;
                            if (equip.equipment_type) label += ' - ' + equip.equipment_type;

                            // Add status icons to text
                            if(equip.status === 'standby') label += ' ⚠️ Standby';
                            if(equip.status === 'out_of_service') label += ' ❌ Out of Service';

                            // Create the option object
                            var $option = $('<option>', {
                                value: equip.id,
                                text: label
                            });

                            // Attach data attributes for the "Details" script
                            $option.attr('data-status', equip.status);
                            $option.attr('data-type', equip.equipment_type);
                            $option.attr('data-manufacturer', equip.manufacturer);
                            $option.attr('data-serial', equip.serial_number);

                            // Disable if out of service
                            if(equip.status === 'out_of_service') {
                                $option.prop('disabled', true);
                            }

                            $equipSelect.append($option);
                        });
                    }
                    $equipSelect.prop('disabled', false);
                    $equipSelect.trigger('change'); // Notify Select2 of updates
                },
                error: function(err) {
                    console.error('Error fetching equipment:', err);
                    $equipSelect.append('<option value="">Error loading data</option>');
                }
            });
        } else {
             $equipSelect.append('<option value="">Select Plant First</option>');
             $equipSelect.trigger('change');
        }
    });

    // --- DETAILS LOGIC: Show details when Equipment is selected ---
    // (This logic remains largely the same, but adapted for jQuery/Select2 events)
    $('#equipment-select').on('change', function() {
        // Get the selected option element
        var selectedOption = $(this).find(':selected');
        var val = $(this).val();

        var details = $('#equipment-details');
        var warning = $('#equipment-warning');

        if (val) {
            // Read data attributes using .data() or .attr()
            var status = selectedOption.attr('data-status');
            var type = selectedOption.attr('data-type');
            var manufacturer = selectedOption.attr('data-manufacturer');
            var serial = selectedOption.attr('data-serial');

            // Populate details
            details.removeClass('hidden');
            $('#detail-type').text(type || 'Not specified');
            $('#detail-manufacturer').text(manufacturer || 'Not specified');
            $('#detail-serial').text(serial || 'Not specified');

            // Handle Warnings
            if (status === 'standby') {
                warning.removeClass('hidden').attr('class', 'mt-2 p-3 rounded-lg bg-yellow-50 border-l-4 border-yellow-400')
                    .html('<p class="text-sm text-yellow-700"><i class="fas fa-exclamation-triangle mr-2"></i>This equipment is currently on standby.</p>');
            } else if (status === 'out_of_service') {
                warning.removeClass('hidden').attr('class', 'mt-2 p-3 rounded-lg bg-red-50 border-l-4 border-red-400')
                    .html('<p class="text-sm text-red-700"><i class="fas fa-ban mr-2"></i>This equipment is out of service.</p>');
            } else {
                warning.addClass('hidden');
            }
        } else {
            details.addClass('hidden');
            warning.addClass('hidden');
        }
    });

    // --- CHECK: If this is a validation error reload, trigger plant change ---
    var oldPlantId = "{{ old('plant_id') }}";
    if(oldPlantId) {
        $('#plant-select').val(oldPlantId).trigger('change');
        // Note: Automatically re-selecting the old equipment ID is tricky with AJAX 
        // because the list loads asynchronously. You might need extra logic here 
        // if preserving the specific equipment selection on error is critical.
    }
});
</script>

<style>
/* Kept your existing styles */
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
</style>
@endpush
@endsection