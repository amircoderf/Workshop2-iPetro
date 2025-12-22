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

{{-- FILTER SECTION --}}
<div class="bg-white rounded-lg shadow-sm p-4 mb-6 border border-gray-200">
    <form action="{{ route('inspections.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
        
        {{-- Preserve Status in Filter --}}
        @if(request('status'))
            <input type="hidden" name="status" value="{{ request('status') }}">
        @endif

        {{-- 1. Search Input (Everyone sees this) --}}
        <div>
            <label class="block text-xs font-medium text-gray-500 mb-1">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Report No or Equipment Tag" 
                   class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
        </div>

        {{-- 2. Inspector Filter (ONLY MANAGERS see this) --}}
        @if(Auth::user()->isManager())
        <div>
            <label class="block text-xs font-medium text-gray-500 mb-1">Inspector</label>
            <select name="inspector_id" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                <option value="">All Inspectors</option>
                @foreach($inspectors as $inspector)
                    <option value="{{ $inspector->id }}" {{ request('inspector_id') == $inspector->id ? 'selected' : '' }}>
                        {{ $inspector->name }}
                    </option>
                @endforeach
            </select>
        </div>
        @endif

        {{-- 3. Date From (Everyone sees this) --}}
        <div>
            <label class="block text-xs font-medium text-gray-500 mb-1">Date From</label>
            <input type="date" name="date_from" value="{{ request('date_from') }}" 
                   class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
        </div>

        {{-- Filter Buttons --}}
        <div class="flex items-end gap-2">
            <button type="submit" class="bg-gray-800 text-white px-4 py-2 rounded-md text-sm hover:bg-gray-700 w-full">
                <i class="fas fa-filter mr-1"></i> Filter
            </button>
            <a href="{{ route('inspections.index', ['status' => request('status')]) }}" class="bg-gray-200 text-gray-700 px-3 py-2 rounded-md text-sm hover:bg-gray-300" title="Reset">
                <i class="fas fa-undo"></i>
            </a>
        </div>
    </form>
</div>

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

@endsection