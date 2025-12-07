@extends('layouts.app')

@section('title', $equipment->name)

@section('content')
<div class="mb-6">
    <a href="{{ route('equipment.index') }}" class="text-blue-600 hover:text-blue-800">
        <i class="fas fa-arrow-left mr-2"></i>Back to Equipment
    </a>
</div>

<div class="bg-white rounded-lg shadow-md p-6">
    <div class="flex justify-between items-start mb-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-900">{{ $equipment->name }}</h2>
            <p class="text-gray-600 mt-1">
                <i class="fas fa-industry mr-2"></i>{{ $equipment->plant->name }}
            </p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('equipment.edit', $equipment) }}" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                <i class="fas fa-edit mr-2"></i>Edit
            </a>
            <form action="{{ route('equipment.destroy', $equipment) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700">
                    <i class="fas fa-trash mr-2"></i>Delete
                </button>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-4 mb-6">
        <div>
            <h3 class="text-sm font-semibold text-gray-700">Type</h3>
            <p class="text-gray-900">{{ $equipment->type ?? 'N/A' }}</p>
        </div>
        <div>
            <h3 class="text-sm font-semibold text-gray-700">Serial Number</h3>
            <p class="text-gray-900">{{ $equipment->serial_number ?? 'N/A' }}</p>
        </div>
    </div>

    @if($equipment->description)
    <div class="mb-6">
        <h3 class="text-sm font-semibold text-gray-700 mb-2">Description</h3>
        <p class="text-gray-600">{{ $equipment->description }}</p>
    </div>
    @endif

    <div class="border-t pt-6">
        <h3 class="text-xl font-bold text-gray-900 mb-4">Inspections ({{ $equipment->inspections->count() }})</h3>
        @if($equipment->inspections->count() > 0)
        <div class="space-y-2">
            @foreach($equipment->inspections->take(10) as $inspection)
            <a href="{{ route('inspections.show', $inspection) }}" class="block p-3 bg-gray-50 rounded-lg hover:bg-gray-100">
                <div class="flex justify-between items-center">
                    <span class="font-medium">{{ $inspection->report_no }}</span>
                    <span class="text-sm text-gray-500">{{ $inspection->report_date ? $inspection->report_date->format('d M Y') : 'N/A' }}</span>
                </div>
            </a>
            @endforeach
        </div>
        @else
        <p class="text-gray-500 text-center py-4">No inspections yet.</p>
        @endif
    </div>
</div>
@endsection
