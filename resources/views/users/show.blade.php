@extends('layouts.app')

@section('title', 'User Details')

@section('content')
<div class="mb-6">
    <a href="{{ route('users.index') }}" class="text-blue-600 hover:text-blue-800">
        <i class="fas fa-arrow-left mr-2"></i>Back to Users
    </a>
</div>

<div class="max-w-4xl mx-auto">
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <!-- Header -->
        <div class="bg-gradient-to-r from-blue-500 to-blue-600 px-6 py-8">
            <div class="flex items-center">
                <div class="h-20 w-20 bg-white rounded-full flex items-center justify-center">
                    <span class="text-3xl font-bold text-blue-600">{{ substr($user->name, 0, 1) }}</span>
                </div>
                <div class="ml-6 text-white">
                    <h1 class="text-3xl font-bold">{{ $user->name }}</h1>
                    <p class="text-blue-100">{{ $user->email }}</p>
                </div>
            </div>
        </div>

        <!-- Content -->
        <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- User Information -->
                <div>
                    <h2 class="text-lg font-semibold text-gray-900 mb-4">User Information</h2>
                    
                    <div class="space-y-3">
                        <div>
                            <label class="text-sm font-medium text-gray-500">Role</label>
                            <div class="mt-1">
                                <span class="px-3 py-1 text-sm font-semibold rounded-full
                                    @if($user->role === 'admin') bg-purple-100 text-purple-800
                                    @elseif($user->role === 'manager') bg-blue-100 text-blue-800
                                    @else bg-green-100 text-green-800
                                    @endif">
                                    {{ ucfirst($user->role) }}
                                </span>
                            </div>
                        </div>

                        <div>
                            <label class="text-sm font-medium text-gray-500">Qualification</label>
                            <div class="mt-1 text-gray-900">
                                {{ $user->qualification ?? 'Not specified' }}
                            </div>
                        </div>

                        <div>
                            <label class="text-sm font-medium text-gray-500">Member Since</label>
                            <div class="mt-1 text-gray-900">
                                {{ $user->created_at->format('F d, Y') }}
                            </div>
                        </div>

                        <div>
                            <label class="text-sm font-medium text-gray-500">Last Updated</label>
                            <div class="mt-1 text-gray-900">
                                {{ $user->updated_at->format('F d, Y h:i A') }}
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Activity Statistics -->
                <div>
                    <h2 class="text-lg font-semibold text-gray-900 mb-4">Activity Statistics</h2>
                    
                    <div class="space-y-4">
                        <div class="bg-blue-50 p-4 rounded-lg">
                            <div class="flex items-center justify-between">
                                <div>
                                    <div class="text-sm text-gray-600">Inspections as Inspector</div>
                                    <div class="text-2xl font-bold text-blue-600">
                                        {{ $user->inspectionsAsInspector->count() }}
                                    </div>
                                </div>
                                <i class="fas fa-clipboard-check text-3xl text-blue-300"></i>
                            </div>
                        </div>

                        <div class="bg-green-50 p-4 rounded-lg">
                            <div class="flex items-center justify-between">
                                <div>
                                    <div class="text-sm text-gray-600">Inspections as Manager</div>
                                    <div class="text-2xl font-bold text-green-600">
                                        {{ $user->inspectionsAsManager->count() }}
                                    </div>
                                </div>
                                <i class="fas fa-tasks text-3xl text-green-300"></i>
                            </div>
                        </div>

                        <div class="bg-purple-50 p-4 rounded-lg">
                            <div class="flex items-center justify-between">
                                <div>
                                    <div class="text-sm text-gray-600">Total Inspections</div>
                                    <div class="text-2xl font-bold text-purple-600">
                                        {{ $user->inspectionsAsInspector->count() + $user->inspectionsAsManager->count() }}
                                    </div>
                                </div>
                                <i class="fas fa-chart-line text-3xl text-purple-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Actions -->
            <div class="mt-8 pt-6 border-t border-gray-200 flex justify-end gap-3">
                <a href="{{ route('users.index') }}" class="px-6 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50">
                    Close
                </a>
                <a href="{{ route('users.edit', $user) }}" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                    <i class="fas fa-edit mr-2"></i>Edit User
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
