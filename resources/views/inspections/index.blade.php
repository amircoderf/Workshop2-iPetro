@extends('layouts.app')

@section('title', 'Inspections')

@section('content')
<div class="flex justify-between items-center mb-6">
    <h1 class="text-3xl font-bold">Inspections</h1>
    @if(Auth::user()->isManager())
        <a href="{{ route('inspections.create') }}" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
            <i class="fas fa-plus mr-2"></i>New Inspection
        </a>
    @endif
</div>

<div class="bg-white rounded-lg shadow overflow-hidden">
    <table class="min-w-full">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Report No</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Equipment</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Inspector</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-200">
            @forelse($inspections as $inspection)
                <tr>
                    <td class="px-6 py-4">{{ $inspection->report_no }}</td>
                    <td class="px-6 py-4">
                        <div class="font-medium">{{ $inspection->equipment->tag_no }}</div>
                        <div class="text-sm text-gray-500">{{ $inspection->equipment->description }}</div>
                    </td>
                    <td class="px-6 py-4">{{ $inspection->inspector->name }}</td>
                    <td class="px-6 py-4">{{ $inspection->report_date->format('d M Y') }}</td>
                    <td class="px-6 py-4">
                        <span class="px-2 py-1 text-xs rounded 
                            @if($inspection->status === 'approved') bg-green-100 text-green-800
                            @elseif($inspection->status === 'pending') bg-yellow-100 text-yellow-800
                            @else bg-gray-100 text-gray-800
                            @endif">
                            {{ ucfirst($inspection->status) }}
                        </span>
                    </td>
                    <td class="px-6 py-4">
                        <a href="{{ route('inspections.show', $inspection) }}" class="text-blue-600 hover:text-blue-800 mr-3">
                            <i class="fas fa-eye"></i>
                        </a>
                        <a href="{{ route('photos.index', $inspection) }}" class="text-green-600 hover:text-green-800">
                            <i class="fas fa-images"></i>
                        </a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-6 py-4 text-center text-gray-500">No inspections found</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">
    {{ $inspections->links() }}
</div>
@endsection@extends('layouts.app')

@section('title', 'Inspections')

@section('content')
<div class="flex justify-between items-center mb-6">
    <h1 class="text-3xl font-bold">Inspections</h1>
    @if(Auth::user()->isManager())
        <a href="{{ route('inspections.create') }}" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
            <i class="fas fa-plus mr-2"></i>New Inspection
        </a>
    @endif
</div>

<div class="bg-white rounded-lg shadow overflow-hidden">
    <table class="min-w-full">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Report No</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Equipment</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Inspector</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-200">
            @forelse($inspections as $inspection)
                <tr>
                    <td class="px-6 py-4">{{ $inspection->report_no }}</td>
                    <td class="px-6 py-4">
                        <div class="font-medium">{{ $inspection->equipment->tag_no }}</div>
                        <div class="text-sm text-gray-500">{{ $inspection->equipment->description }}</div>
                    </td>
                    <td class="px-6 py-4">{{ $inspection->inspector->name }}</td>
                    <td class="px-6 py-4">{{ $inspection->report_date->format('d M Y') }}</td>
                    <td class="px-6 py-4">
                        <span class="px-2 py-1 text-xs rounded 
                            @if($inspection->status === 'approved') bg-green-100 text-green-800
                            @elseif($inspection->status === 'pending') bg-yellow-100 text-yellow-800
                            @else bg-gray-100 text-gray-800
                            @endif">
                            {{ ucfirst($inspection->status) }}
                        </span>
                    </td>
                    <td class="px-6 py-4">
                        <a href="{{ route('inspections.show', $inspection) }}" class="text-blue-600 hover:text-blue-800 mr-3">
                            <i class="fas fa-eye"></i>
                        </a>
                        <a href="{{ route('photos.index', $inspection) }}" class="text-green-600 hover:text-green-800">
                            <i class="fas fa-images"></i>
                        </a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-6 py-4 text-center text-gray-500">No inspections found</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">
    {{ $inspections->links() }}
</div>
@endsection