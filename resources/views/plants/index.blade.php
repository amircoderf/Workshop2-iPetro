@extends('layouts.app')

@section('title', 'Plants Management')

@section('content')
<div class="mb-6 flex justify-between items-center">
    <h1 class="text-3xl font-bold text-gray-900">Plants Management</h1>
    @if(Auth::user()->isAdmin())
    <a href="{{ route('plants.create') }}" class="bg-blue-600 text-white px-4 py-2 rounded-lg">
        <i class="fas fa-plus mr-2"></i>Add New Plant
    </a>
    @endif
</div>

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

<div class="bg-white rounded-lg shadow-md overflow-hidden">
    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Plant Name</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Location</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Address</th>
                <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Equipment</th>
                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            @forelse($plants as $plant)
            <tr>
                <td class="px-6 py-4">
                    <div class="text-sm font-medium text-gray-900">{{ $plant->name }}</div>
                    @if($plant->description)
                        <div class="text-xs text-gray-500 mt-1">{{ Str::limit($plant->description, 50) }}</div>
                    @endif
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <div class="text-sm text-gray-900">{{ $plant->location ?? '-' }}</div>
                </td>
                <td class="px-6 py-4">
                    @if($plant->address)
                        <div class="text-sm text-gray-900 max-w-xs">{{ Str::limit($plant->address, 60) }}</div>
                    @else
                        <span class="text-sm text-gray-400">No address</span>
                    @endif
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-center">
                    <span class="px-3 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">
                        {{ $plant->equipment_count }}
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                    <a href="{{ route('plants.show', $plant) }}" class="text-blue-600 mr-3" title="View">
                        <i class="fas fa-eye"></i>
                    </a>
                    @if(Auth::user()->isAdmin())
                    <a href="{{ route('plants.edit', $plant) }}" class="text-green-600 mr-3" title="Edit">
                        <i class="fas fa-edit"></i>
                    </a>
                    <form action="{{ route('plants.destroy', $plant) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this plant?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-red-600" title="Delete">
                            <i class="fas fa-trash"></i>
                        </button>
                    </form>
                    @endif
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="5" class="px-6 py-4 text-center text-gray-500">
                    <i class="fas fa-industry text-4xl mb-2 text-gray-300"></i>
                    <p>No plants found. Add your first plant to get started.</p>
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
