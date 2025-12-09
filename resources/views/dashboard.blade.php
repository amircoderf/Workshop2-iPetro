@extends('layouts.app')

@section('content')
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
@endsection