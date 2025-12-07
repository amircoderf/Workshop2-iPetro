@extends('layouts.app')

@section('title', 'Inspections')

@section('content')
<div class="flex justify-between items-center mb-6">
    <h1 class="text-3xl font-bold">Inspections</h1>
    @if(Auth::user()->isManager())
        <a href="{{ route('inspections.create') }}" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-all">
            <i class="fas fa-plus mr-2"></i>New Inspection
        </a>
    @endif
</div>

<div class="bg-white rounded-lg shadow-lg overflow-hidden">
    <table class="min-w-full">
        <thead class="bg-gradient-to-r from-gray-50 to-gray-100">
            <tr>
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
                <tr class="hover:bg-blue-50 transition-all duration-200 cursor-pointer" onclick="window.location='{{ route('inspections.show', $inspection) }}'">
                    <td class="px-6 py-4 font-semibold text-gray-900">{{ $inspection->report_no }}</td>
                    <td class="px-6 py-4">
                        <div class="font-medium text-gray-900">{{ $inspection->equipment->tag_no }}</div>
                        <div class="text-sm text-gray-500">{{ $inspection->equipment->description }}</div>
                    </td>
                    <td class="px-6 py-4 text-gray-700">{{ $inspection->inspector->name }}</td>
                    <td class="px-6 py-4 text-gray-700">{{ $inspection->report_date->format('d M Y') }}</td>
                    <td class="px-6 py-4">
                        <span class="px-3 py-1 text-xs font-semibold rounded-full shadow-sm
                            @if($inspection->status === 'approved') bg-green-100 text-green-800
                            @elseif($inspection->status === 'pending') bg-yellow-100 text-yellow-800
                            @elseif($inspection->status === 'completed') bg-blue-100 text-blue-800
                            @elseif($inspection->status === 'in_progress') bg-purple-100 text-purple-800
                            @else bg-gray-100 text-gray-800
                            @endif">
                            {{ ucfirst(str_replace('_', ' ', $inspection->status)) }}
                        </span>
                    </td>
                    <td class="px-6 py-4" onclick="event.stopPropagation()">
                        <a href="{{ route('inspections.show', $inspection) }}" class="text-blue-600 hover:text-blue-800 mr-3 inline-block transition-transform hover:scale-110" title="View Details">
                            <i class="fas fa-eye"></i>
                        </a>
                        <a href="{{ route('photos.index', $inspection) }}" class="text-green-600 hover:text-green-800 inline-block transition-transform hover:scale-110" title="Manage Photos">
                            <i class="fas fa-images"></i>
                        </a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                        <i class="fas fa-clipboard-list text-4xl mb-3 text-gray-300"></i>
                        <p class="text-lg">No inspections found</p>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-6">
    {{ $inspections->links() }}
</div>
@endsection