@extends('layouts.app')

@section('title', 'Equipment Management')

@section('content')
<div class="mb-6 flex justify-between items-center">
    <h1 class="text-3xl font-bold text-gray-900">Equipment Management</h1>
    @if(Auth::user()->isAdmin())
    <a href="{{ route('equipment.create') }}" class="bg-blue-600 text-white px-4 py-2 rounded-lg">
        <i class="fas fa-plus mr-2"></i>Add New Equipment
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

<!-- Statistics -->
<div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
    <div class="bg-blue-50 p-4 rounded-lg">
        <div class="text-2xl font-bold text-blue-600">{{ $stats['total'] }}</div>
        <div class="text-sm text-gray-600">Total Equipment</div>
    </div>
    <div class="bg-green-50 p-4 rounded-lg">
        <div class="text-2xl font-bold text-green-600">{{ $stats['active'] }}</div>
        <div class="text-sm text-gray-600">Active</div>
    </div>
    <div class="bg-yellow-50 p-4 rounded-lg">
        <div class="text-2xl font-bold text-yellow-600">{{ $stats['standby'] }}</div>
        <div class="text-sm text-gray-600">Standby</div>
    </div>
    <div class="bg-red-50 p-4 rounded-lg">
        <div class="text-2xl font-bold text-red-600">{{ $stats['out_of_service'] }}</div>
        <div class="text-sm text-gray-600">Out of Service</div>
    </div>
</div>

<!-- Search and Filters -->
<div class="bg-white rounded-lg shadow-md p-4 mb-6">
    <form method="GET" action="{{ route('equipment.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" 
                   placeholder="Tag, Description, Manufacturer..."
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Equipment Type</label>
            <select name="type" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                <option value="">All Types</option>
                <option value="Pressure Vessel" {{ request('type') == 'Pressure Vessel' ? 'selected' : '' }}>Pressure Vessel</option>
                <option value="Heat Exchanger" {{ request('type') == 'Heat Exchanger' ? 'selected' : '' }}>Heat Exchanger</option>
                <option value="Storage Tank" {{ request('type') == 'Storage Tank' ? 'selected' : '' }}>Storage Tank</option>
                <option value="Boiler" {{ request('type') == 'Boiler' ? 'selected' : '' }}>Boiler</option>
                <option value="Reactor" {{ request('type') == 'Reactor' ? 'selected' : '' }}>Reactor</option>
                <option value="Column" {{ request('type') == 'Column' ? 'selected' : '' }}>Column</option>
                <option value="Other" {{ request('type') == 'Other' ? 'selected' : '' }}>Other</option>
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
            <select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                <option value="">All Status</option>
                <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
                <option value="standby" {{ request('status') == 'standby' ? 'selected' : '' }}>Standby</option>
                <option value="out_of_service" {{ request('status') == 'out_of_service' ? 'selected' : '' }}>Out of Service</option>
            </select>
        </div>
        <div class="flex items-end gap-2">
            <button type="submit" class="flex-1 bg-blue-600 text-white px-4 py-2 rounded-lg">
                <i class="fas fa-search mr-2"></i>Filter
            </button>
            <a href="{{ route('equipment.index') }}" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg">
                <i class="fas fa-redo"></i>
            </a>
        </div>
    </form>
</div>

<div class="bg-white rounded-lg shadow-md overflow-hidden">
    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tag No</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Description</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Manufacturer</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Plant</th>
                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            @forelse($equipment as $equip)
            <tr>
                <td class="px-6 py-4 whitespace-nowrap">
                    <div class="text-sm font-medium text-gray-900">{{ $equip->tag_no }}</div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    @if($equip->equipment_type)
                        <span class="px-2 py-1 text-xs font-semibold rounded-full 
                            @if($equip->equipment_type == 'Pressure Vessel') bg-purple-100 text-purple-800
                            @elseif($equip->equipment_type == 'Heat Exchanger') bg-orange-100 text-orange-800
                            @elseif($equip->equipment_type == 'Storage Tank') bg-blue-100 text-blue-800
                            @elseif($equip->equipment_type == 'Boiler') bg-red-100 text-red-800
                            @else bg-gray-100 text-gray-800
                            @endif">
                            {{ $equip->equipment_type }}
                        </span>
                    @else
                        <span class="text-xs text-gray-400">-</span>
                    @endif
                </td>
                <td class="px-6 py-4">
                    <div class="text-sm text-gray-900">{{ Str::limit($equip->description, 50) }}</div>
                    @if($equip->serial_number)
                        <div class="text-xs text-gray-500">S/N: {{ $equip->serial_number }}</div>
                    @endif
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <div class="text-sm text-gray-500">{{ $equip->manufacturer ?? '-' }}</div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="px-2 py-1 text-xs font-semibold rounded-full
                        @if($equip->status == 'active') bg-green-100 text-green-800
                        @elseif($equip->status == 'standby') bg-yellow-100 text-yellow-800
                        @else bg-red-100 text-red-800
                        @endif">
                        {{ ucfirst(str_replace('_', ' ', $equip->status)) }}
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <div class="text-sm text-gray-500">{{ $equip->plant->name }}</div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                    <a href="{{ route('equipment.show', $equip) }}" class="text-blue-600 mr-3" title="View">
                        <i class="fas fa-eye"></i>
                    </a>
                    @if(Auth::user()->isAdmin())
                    <a href="{{ route('equipment.edit', $equip) }}" class="text-green-600 mr-3" title="Edit">
                        <i class="fas fa-edit"></i>
                    </a>
                    <form action="{{ route('equipment.destroy', $equip) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure?');">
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
                <td colspan="7" class="px-6 py-4 text-center text-gray-500">
                    <i class="fas fa-cogs text-4xl mb-2 text-gray-300"></i>
                    <p>No equipment found. Add your first equipment to get started.</p>
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
