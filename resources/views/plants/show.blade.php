@extends('layouts.app')

@section('title', $plant->name)

@section('content')
@if(session('success'))
<div class="bg-green-50 border-l-4 border-green-400 p-4 mb-6">
    <div class="flex">
        <i class="fas fa-check-circle text-green-400 mr-3"></i>
        <p class="text-sm text-green-700">{{ session('success') }}</p>
    </div>
</div>
@endif

@if(session('error'))
<div class="bg-red-50 border-l-4 border-red-400 p-4 mb-6">
    <div class="flex">
        <i class="fas fa-exclamation-circle text-red-400 mr-3"></i>
        <p class="text-sm text-red-700">{{ session('error') }}</p>
    </div>
</div>
@endif

@if($errors->any())
<div class="bg-red-50 border-l-4 border-red-400 p-4 mb-6">
    <div class="flex">
        <i class="fas fa-exclamation-circle text-red-400 mr-3"></i>
        <div>
            <p class="text-sm text-red-700 font-semibold mb-2">Please fix the following errors:</p>
            <ul class="list-disc list-inside text-sm text-red-600">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
</div>
@endif

<div class="mb-6">
    <a href="{{ route('plants.index') }}" class="text-blue-600 hover:text-blue-800">
        <i class="fas fa-arrow-left mr-2"></i>Back to Plants
    </a>
</div>

<div class="bg-white rounded-lg shadow-md p-6 mb-6">
    <div class="flex justify-between items-start mb-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-900">{{ $plant->name }}</h2>
            <p class="text-gray-600 mt-1">
                <i class="fas fa-map-marker-alt mr-2"></i>{{ $plant->location ?? 'Location not specified' }}
            </p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('plants.edit', $plant) }}" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                <i class="fas fa-edit mr-2"></i>Edit
            </a>
            <form action="{{ route('plants.destroy', $plant) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this plant?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition">
                    <i class="fas fa-trash mr-2"></i>Delete
                </button>
            </form>
        </div>
    </div>

    @if($plant->description)
    <div class="mb-6">
        <h3 class="text-sm font-semibold text-gray-700 mb-2">Description</h3>
        <p class="text-gray-600">{{ $plant->description }}</p>
    </div>
    @endif
</div>

<div class="bg-white rounded-lg shadow-md p-6">
    <div class="flex justify-between items-center mb-4">
        <h3 class="text-xl font-bold text-gray-900">Equipment ({{ $plant->equipment->count() }})</h3>
        <div class="flex gap-2">
            <button type="button" onclick="openBulkImportModal()" 
                class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition text-sm">
                <i class="fas fa-file-upload mr-2"></i>Bulk Import
            </button>
            <button type="button" onclick="openQuickAddModal()" 
                class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm">
                <i class="fas fa-plus mr-2"></i>Quick Add
            </button>
        </div>
    </div>

    @if($plant->equipment->count() > 0)
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tag No</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Description</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">DOSH Reg No</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @foreach($plant->equipment as $equip)
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm font-medium text-gray-900">{{ $equip->tag_no }}</div>
                    </td>
                    <td class="px-6 py-4">
                        <div class="text-sm text-gray-500">{{ $equip->description }}</div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm text-gray-500">{{ $equip->dosh_reg_no }}</div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                        <a href="{{ route('equipment.show', $equip) }}" class="text-blue-600 hover:text-blue-900 mr-3">
                            <i class="fas fa-eye"></i>
                        </a>
                        <a href="{{ route('equipment.edit', $equip) }}" class="text-green-600 hover:text-green-900">
                            <i class="fas fa-edit"></i>
                        </a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @else
    <div class="text-center py-8 text-gray-500">
        <i class="fas fa-cogs text-4xl mb-2 text-gray-300"></i>
        <p>No equipment added yet.</p>
    </div>
    @endif
</div>

<!-- Quick Add Equipment Modal -->
<div id="quickAddModal" class="hidden fixed inset-0 bg-gray-900 bg-opacity-50 z-50 flex items-center justify-center">
    <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full mx-4 max-h-[90vh] overflow-y-auto">
        <div class="p-6">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-bold text-gray-900">Quick Add Equipment</h3>
                <button type="button" onclick="closeQuickAddModal()" 
                    class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times text-2xl"></i>
                </button>
            </div>

            <form action="{{ route('equipment.store') }}" method="POST">
                @csrf
                <input type="hidden" name="plant_id" value="{{ $plant->id }}">
                <input type="hidden" name="from_plant_modal" value="1">
                
                <div class="mb-4">
                    <label for="modal_tag_no" class="block text-sm font-semibold text-gray-700 mb-2">Tag No *</label>
                    <input type="text" name="tag_no" id="modal_tag_no" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500" required>
                </div>

                <div class="mb-4">
                    <label for="modal_description" class="block text-sm font-semibold text-gray-700 mb-2">Description *</label>
                    <textarea name="description" id="modal_description" rows="3"
                              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500" required></textarea>
                </div>

                <div class="mb-4">
                    <label for="modal_dosh_reg_no" class="block text-sm font-semibold text-gray-700 mb-2">DOSH Reg No *</label>
                    <input type="text" name="dosh_reg_no" id="modal_dosh_reg_no" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500" required>
                </div>

                <div class="flex justify-end gap-3 mt-6">
                    <button type="button" onclick="closeQuickAddModal()" 
                        class="px-6 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600">Cancel</button>
                    <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                        <i class="fas fa-save mr-2"></i>Add Equipment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Bulk Import Modal -->
<div id="bulkImportModal" class="hidden fixed inset-0 bg-gray-900 bg-opacity-50 z-50 flex items-center justify-center">
    <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full mx-4">
        <div class="p-6">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-bold text-gray-900">Bulk Import Equipment</h3>
<button type="button" onclick="closeBulkImportModal()" 
                    class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times text-2xl"></i>
                </button>
            </div>

            <div class="mb-6">
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-4">
                    <h4 class="font-semibold text-blue-900 mb-2"><i class="fas fa-info-circle mr-2"></i>CSV Format</h4>
                    <p class="text-sm text-blue-800 mb-2">Your CSV file must have these columns in order:</p>
                    <code class="bg-white px-2 py-1 rounded text-xs block">tag_no,description,dosh_reg_no</code>
                    <p class="text-sm text-blue-800 mt-2">Example:</p>
                    <code class="bg-white px-2 py-1 rounded text-xs block mt-1">EQ001,Pressure Vessel,DOSH-2024-001<br>EQ002,Boiler System,DOSH-2024-002</code>
                </div>

                <a href="{{ route('equipment.download-template', $plant) }}" 
                   class="inline-block px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 text-sm mb-4">
                    <i class="fas fa-download mr-2"></i>Download Template
                </a>
            </div>

            <form action="{{ route('equipment.bulk-import', $plant) }}" method="POST" enctype="multipart/form-data">
                @csrf
                
                <div class="mb-4">
                    <label for="csv_file" class="block text-sm font-semibold text-gray-700 mb-2">Upload CSV File *</label>
                    <input type="file" name="csv_file" id="csv_file" accept=".csv" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500" required>
                    <p class="text-xs text-gray-500 mt-1">Only .csv files are accepted</p>
                </div>

                <div class="flex justify-end gap-3 mt-6">
                    <button type="button" onclick="closeBulkImportModal()" 
                        class="px-6 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600">Cancel</button>
                    <button type="submit" class="px-6 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">
                        <i class="fas fa-upload mr-2"></i>Import Equipment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@if($errors->any() && old('from_plant_modal'))
<script>
    // Reopen modal if there were validation errors
    document.addEventListener('DOMContentLoaded', function() {
        document.getElementById('quickAddModal').classList.remove('hidden');
    });
</script>
@endif

<script>
// Close modal when clicking outside
document.getElementById('quickAddModal')?.addEventListener('click', function(e) {
    if (e.target === this) {
        this.classList.add('hidden');
    }
});

document.getElementById('bulkImportModal')?.addEventListener('click', function(e) {
    if (e.target === this) {
        this.classList.add('hidden');
    }
});

// Prevent form submission if modal is being closed
function openQuickAddModal() {
    document.getElementById('quickAddModal').classList.remove('hidden');
}

function closeQuickAddModal() {
    document.getElementById('quickAddModal').classList.add('hidden');
}

function openBulkImportModal() {
    document.getElementById('bulkImportModal').classList.remove('hidden');
}

function closeBulkImportModal() {
    document.getElementById('bulkImportModal').classList.add('hidden');
}
</script>
@endsection
