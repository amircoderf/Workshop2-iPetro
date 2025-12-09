@extends('layouts.app')

@section('content')
@if(Auth::user()->isAdmin())
    <!-- Admin Dashboard -->
    <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-900">Admin Dashboard</h1>
        <p class="text-gray-600 mt-2">Manage users, plants, equipment, and inspection libraries</p>
    </div>

    <!-- Quick Actions -->
    <div>
        <h2 class="text-xl font-semibold text-gray-800 mb-4">Quick Actions</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <a href="{{ route('users.index') }}" class="bg-purple-50 hover:bg-purple-100 border-2 border-purple-200 rounded-lg p-6 transition">
                <i class="fas fa-users text-3xl text-purple-600 mb-3"></i>
                <h3 class="font-semibold text-gray-900">Manage Users</h3>
                <p class="text-sm text-gray-600 mt-1">Add or edit managers and inspectors</p>
            </a>
            <a href="{{ route('plants.index') }}" class="bg-blue-50 hover:bg-blue-100 border-2 border-blue-200 rounded-lg p-6 transition">
                <i class="fas fa-industry text-3xl text-blue-600 mb-3"></i>
                <h3 class="font-semibold text-gray-900">Manage Plants</h3>
                <p class="text-sm text-gray-600 mt-1">Configure plant locations</p>
            </a>
            <a href="{{ route('equipment.index') }}" class="bg-green-50 hover:bg-green-100 border-2 border-green-200 rounded-lg p-6 transition">
                <i class="fas fa-cogs text-3xl text-green-600 mb-3"></i>
                <h3 class="font-semibold text-gray-900">Manage Equipment</h3>
                <p class="text-sm text-gray-600 mt-1">Add and configure equipment</p>
            </a>
            <a href="{{ route('findings.index') }}" class="bg-orange-50 hover:bg-orange-100 border-2 border-orange-200 rounded-lg p-6 transition">
                <i class="fas fa-book text-3xl text-orange-600 mb-3"></i>
                <h3 class="font-semibold text-gray-900">Inspection Libraries</h3>
                <p class="text-sm text-gray-600 mt-1">Manage findings and recommendations</p>
            </a>
        </div>
    </div>

@else
    <!-- Manager/Inspector Dashboard -->
    <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-900">Inspection Dashboard</h1>
        <p class="text-gray-600 mt-2">{{ Auth::user()->isManager() ? 'Review and approve inspections' : 'Create and manage your inspections' }}</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm">Total Inspections</p>
                    <p class="text-3xl font-bold">{{ Auth::user()->isManager() ? Auth::user()->inspectionsAsManager->count() : Auth::user()->inspectionsAsInspector->count() }}</p>
                </div>
                <i class="fas fa-clipboard-list text-4xl text-blue-500"></i>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm">{{ Auth::user()->isManager() ? 'Pending Reviews' : 'Draft' }}</p>
                    <p class="text-3xl font-bold">
                        {{ Auth::user()->isManager() 
                            ? Auth::user()->inspectionsAsManager->where('status', 'pending')->count() 
                            : Auth::user()->inspectionsAsInspector->where('status', 'draft')->count() }}
                    </p>
                </div>
                <i class="fas fa-clock text-4xl text-yellow-500"></i>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm">Approved</p>
                    <p class="text-3xl font-bold">
                        {{ Auth::user()->isManager() 
                            ? Auth::user()->inspectionsAsManager->where('status', 'approved')->count() 
                            : Auth::user()->inspectionsAsInspector->where('status', 'approved')->count() }}
                    </p>
                </div>
                <i class="fas fa-check-circle text-4xl text-green-500"></i>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm">Rejected</p>
                    <p class="text-3xl font-bold">
                        {{ Auth::user()->isManager() 
                            ? Auth::user()->inspectionsAsManager->where('status', 'rejected')->count() 
                            : Auth::user()->inspectionsAsInspector->where('status', 'rejected')->count() }}
                    </p>
                </div>
                <i class="fas fa-times-circle text-4xl text-red-500"></i>
            </div>
        </div>
    </div>

    <div class="mt-6">
        <a href="{{ route('inspections.index') }}" 
            class="inline-block bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700">
            View All Inspections <i class="fas fa-arrow-right ml-2"></i>
        </a>
    </div>
@endif
@endsection