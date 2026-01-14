@extends('layouts.app')

@php
    // 1. Fetch Recent Activities (FIXED: Added ->where('user_id', ...))
    $activities = \App\Models\Activity::with('user')
                    ->where('user_id', Auth::id()) // <--- THIS LINE FIXES THE BUG
                    ->latest()
                    ->take(5)
                    ->get();

    // 2. Calculate Statistics based on User Role
    $user = Auth::user();
    
    // Default values
    $draft = 0; $approved = 0; $rejected = 0; $pending = 0; $total = 0;

    if($user->isManager()) {
        // MANAGER LOGIC
        if($user->relationLoaded('inspectionsAsManager') || method_exists($user, 'inspectionsAsManager')) {
            $inspections = $user->inspectionsAsManager; 
            $pending   = $inspections->where('status', 'pending')->count();
            $approved  = $inspections->where('status', 'approved')->count();
            $rejected  = $inspections->where('status', 'rejected')->count();
            $total     = $inspections->count();
        }
    } else {
        // INSPECTOR LOGIC
        if($user->relationLoaded('inspectionsAsInspector') || method_exists($user, 'inspectionsAsInspector')) {
            $inspections = $user->inspectionsAsInspector; 
            $draft     = $inspections->where('status', 'draft')->count();     // Assignments
            $pending   = $inspections->where('status', 'pending')->count();   // Submitted / waiting
            $approved  = $inspections->where('status', 'approved')->count();
            $rejected  = $inspections->where('status', 'rejected')->count();
            $total     = $inspections->count();
        }
    }
@endphp

@section('content')

{{-- Load Chart.js --}}
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

@if(Auth::user()->isAdmin())
    <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-900">Admin Dashboard</h1>
        <p class="text-gray-600 mt-2">Manage users, plants, equipment, and inspection libraries</p>
    </div>
    {{-- ... Admin Quick Actions (omitted for brevity) ... --}}
    <div>
        <h2 class="text-xl font-semibold text-gray-800 mb-4">Quick Actions</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <a href="{{ route('users.index') }}" class="bg-purple-50 hover:bg-purple-100 border-2 border-purple-200 rounded-lg p-6">
                <i class="fas fa-users text-3xl text-purple-600 mb-3"></i>
                <h3 class="font-semibold text-gray-900">Manage Users</h3>
                <p class="text-sm text-gray-600 mt-1">Add or edit managers and inspectors</p>
            </a>
            <a href="{{ route('plants.index') }}" class="bg-blue-50 hover:bg-blue-100 border-2 border-blue-200 rounded-lg p-6">
                <i class="fas fa-industry text-3xl text-blue-600 mb-3"></i>
                <h3 class="font-semibold text-gray-900">Manage Plants</h3>
                <p class="text-sm text-gray-600 mt-1">Configure plant locations</p>
            </a>
            <a href="{{ route('equipment.index') }}" class="bg-green-50 hover:bg-green-100 border-2 border-green-200 rounded-lg p-6">
                <i class="fas fa-cogs text-3xl text-green-600 mb-3"></i>
                <h3 class="font-semibold text-gray-900">Manage Equipment</h3>
                <p class="text-sm text-gray-600 mt-1">Add and configure equipment</p>
            </a>
            <a href="{{ route('findings.index') }}" class="bg-orange-50 hover:bg-orange-100 border-2 border-orange-200 rounded-lg p-6">
                <i class="fas fa-book text-3xl text-orange-600 mb-3"></i>
                <h3 class="font-semibold text-gray-900">Inspection Libraries</h3>
                <p class="text-sm text-gray-600 mt-1">Manage findings and recommendations</p>
            </a>
        </div>
    </div>
@else
    <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-900">Inspection Dashboard</h1>
        <p class="text-gray-600 mt-2">{{ Auth::user()->isManager() ? 'Review and approve inspections' : 'Create and manage your inspections' }}</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 {{ Auth::user()->isManager() ? 'lg:grid-cols-4' : 'lg:grid-cols-5' }} gap-6 mb-8">
        <div class="bg-white rounded-lg shadow p-6 border-l-4 border-blue-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm font-medium">Total Inspections</p>
                    <p class="text-3xl font-bold text-gray-800">{{ $total }}</p>
                </div>
                <div class="p-3 bg-blue-100 rounded-full">
                    <i class="fas fa-clipboard-list text-2xl text-blue-600"></i>
                </div>
            </div>
        </div>

        @if(!Auth::user()->isManager())
    <div class="bg-white rounded-lg shadow p-6 border-l-4 border-blue-500">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-500 text-sm font-medium">Unfinished Assignments</p>
                <p class="text-3xl font-bold text-gray-800">{{ $draft }}</p>
            </div>
            <div class="p-3 bg-purple-100 rounded-full">
                <i class="fas fa-tasks text-2xl text-purple-600"></i>
            </div>
        </div>
    </div>
@endif

        <div class="bg-white rounded-lg shadow p-6 border-l-4 border-yellow-400">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm font-medium">{{ Auth::user()->isManager() ? 'Pending Reviews' : 'Pending to be reviewed' }}</p>
                    <p class="text-3xl font-bold text-gray-800">{{ $pending }}</p>
                </div>
                <div class="p-3 bg-yellow-100 rounded-full">
                    <i class="fas fa-clock text-2xl text-yellow-600"></i>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6 border-l-4 border-green-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm font-medium">Approved</p>
                    <p class="text-3xl font-bold text-gray-800">{{ $approved }}</p>
                </div>
                <div class="p-3 bg-green-100 rounded-full">
                    <i class="fas fa-check-circle text-2xl text-green-600"></i>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6 border-l-4 border-red-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm font-medium">Rejected</p>
                    <p class="text-3xl font-bold text-gray-800">{{ $rejected }}</p>
                </div>
                <div class="p-3 bg-red-100 rounded-full">
                    <i class="fas fa-times-circle text-2xl text-red-600"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <div class="lg:col-span-2 bg-white rounded-lg shadow overflow-hidden flex flex-col h-full">
            <div class="p-6 border-b border-gray-100 flex justify-between items-center">
                <h3 class="font-bold text-gray-900 text-lg">Recent Activity History</h3>
                <a href="{{ route('activities.index') }}" class="text-sm text-blue-600 hover:text-blue-800 font-medium">View All</a>
            </div>
            <div class="flex-grow overflow-x-auto">
                <table class="w-full text-sm text-left text-gray-500">
                    <thead class="text-xs text-gray-700 uppercase bg-gray-50">
                        <tr>
                            <th class="px-6 py-3">Action</th>
                            <th class="px-6 py-3">Details</th>
                            <th class="px-6 py-3">Time</th>
                            <th class="px-6 py-3 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($activities as $activity)
                            <tr class="group hover:bg-blue-50 transition-colors duration-200">
                                
                                {{-- COLUMN 1: ACTION BADGES --}}
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if(Str::contains($activity->action, 'Upload'))
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-indigo-100 text-indigo-800">
                                            <i class="fas fa-cloud-upload-alt"></i> {{ $activity->action }}
                                        </span>
                                    @elseif(Str::contains($activity->action, 'Update'))
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                            <i class="fas fa-edit"></i> {{ $activity->action }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                            <i class="fas fa-circle"></i> {{ $activity->action }}
                                        </span>
                                    @endif
                                </td>

                                {{-- COLUMN 2: DETAILS --}}
                                <td class="px-6 py-4">
                                    <div class="text-sm text-gray-700 leading-snug whitespace-normal max-w-md">
                                        {!! $activity->details !!}
                                    </div>
                                </td>

                                {{-- COLUMN 3: TIME --}}
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 cursor-help" 
                                    title="{{ $activity->created_at->format('d M Y, h:i A') }}">
                                    <div class="flex items-center">
                                        <i class="far fa-clock mr-1.5 text-gray-400"></i>
                                        {{ $activity->created_at->diffForHumans() }}
                                    </div>
                                </td>

                                {{-- COLUMN 4: SMART ACTION BUTTON --}}
                                <td class="px-6 py-4 whitespace-nowrap text-center">
                                    @if($activity->action === 'Updated Report')
                                        {{-- LOGIC: Single Photo Edit --}}
                                        @php 
                                            $photo = \App\Models\Photo::find($activity->subject_id); 
                                        @endphp

                                        @if($photo)
                                            {{-- Link to Inspection Page + Anchor to specific Photo --}}
                                            <a href="{{ route('photos.index', $photo->inspection_id) }}#photo-{{ $photo->id }}" 
                                            class="text-blue-500 hover:text-blue-700 transition-colors transform hover:scale-110 inline-block" 
                                            title="Go to Photo {{ $photo->photo_group }}.{{ $photo->group_position }}">
                                                {{-- CHANGED ICON HERE --}}
                                                <i class="fas fa-location-arrow text-lg"></i>
                                            </a>
                                        @else
                                            <span class="text-gray-300" title="Photo deleted">-</span>
                                        @endif

                                    @elseif(!empty($activity->subject_id))
                                        {{-- LOGIC: Standard Link (Uploads/Bulk/Create) --}}
                                        <a href="{{ route('photos.index', $activity->subject_id) }}" 
                                        class="text-gray-400 hover:text-blue-600 transition-colors transform hover:scale-110 inline-block" 
                                        title="View Inspection Photos">
                                            <i class="fas fa-chevron-right text-lg"></i>
                                        </a>
                                    @else
                                        <span class="text-gray-300">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-12 text-center text-gray-500">
                                    No recent activity.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="lg:col-span-1 bg-white rounded-lg shadow p-6 flex flex-col h-full">
            <h3 class="font-bold text-gray-900 text-lg mb-4">Status Overview</h3>
            
            {{-- Explicit Height Container --}}
            <div class="flex-grow relative w-full" style="height: 300px; min-height: 300px;">
                <canvas id="inspectionChart"></canvas>
            </div>

            <div class="mt-4 text-center">
                 <p class="text-sm text-gray-500">Total Inspections: <span class="font-bold text-gray-900">{{ $total }}</span></p>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const ctx = document.getElementById('inspectionChart').getContext('2d');
            
            // 1. Get PHP Variables (Added 'draft')
            let draft = {{ $draft }};
            let pending = {{ $pending }};
            let approved = {{ $approved }};
            let rejected = {{ $rejected }};
            let isManager = {{ Auth::user()->isManager() ? 'true' : 'false' }};
            
            // 2. Define Data based on User Role
            let chartLabels, chartData, chartColors;
            
            if (isManager) {
                // Manager: Show only Pending, Approved, Rejected
                chartLabels = ['Pending', 'Approved', 'Rejected'];
                chartData = [pending, approved, rejected];
                chartColors = ['#FACC15', '#22C55E', '#EF4444']; // Yellow, Green, Red
                
                // Check if all are zero
                if (pending === 0 && approved === 0 && rejected === 0) {
                    chartLabels = ['No Data'];
                    chartData = [1];
                    chartColors = ['#E5E7EB']; // Light Gray
                }
            } else {
                // Inspector: Show Unfinished Assignments, Pending, Approved, Rejected
                chartLabels = ['Unfinished Assignments', 'Pending', 'Approved', 'Rejected'];
                chartData = [draft, pending, approved, rejected];
                chartColors = ['#9333ea', '#FACC15', '#22C55E', '#EF4444']; // Purple, Yellow, Green, Red
                
                // Check if all are zero
                if (draft === 0 && pending === 0 && approved === 0 && rejected === 0) {
                    chartLabels = ['No Data'];
                    chartData = [1];
                    chartColors = ['#E5E7EB']; // Light Gray
                }
            }

            // 4. Render Chart
            new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: chartLabels,
                    datasets: [{
                        data: chartData,
                        backgroundColor: chartColors,
                        borderWidth: 0,
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { usePointStyle: true, padding: 20 }
                        },
                        tooltip: {
                            callbacks: {
                                // Custom tooltip to hide the dummy "1" value
                                label: function(context) {
                                    let label = context.label || '';
                                    let value = context.raw;
                                    
                                    // If showing the placeholder, just show the label (no number)
                                    if (chartColors[0] === '#E5E7EB') {
                                        return ' No Actions Taken Yet';
                                    }

                                    if (label) label += ': ';
                                    return label + value;
                                }
                            }
                        }
                    }
                }
            });
        });
    </script>
@endif

@endsection