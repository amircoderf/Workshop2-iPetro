@extends('layouts.app')

@section('title', 'Activity History')

@section('content')
<div class="mb-6">
    <a href="{{ route('dashboard') }}" class="text-blue-600 hover:text-blue-800">
        <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
    </a>
</div>

<div class="bg-white rounded-lg shadow overflow-hidden">
    <div class="p-6 border-b border-gray-100">
        <h1 class="text-2xl font-bold text-gray-900">Activity History</h1>
        <p class="text-sm text-gray-600 mt-1">Complete log of all your activities</p>
    </div>
    
    <div class="overflow-x-auto">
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
                            @elseif(Str::contains($activity->action, 'Submitted'))
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                    <i class="fas fa-paper-plane"></i> {{ $activity->action }}
                                </span>
                            @elseif(Str::contains($activity->action, 'Delete'))
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800">
                                    <i class="fas fa-trash"></i> {{ $activity->action }}
                                </span>
                            @elseif(Str::contains($activity->action, 'Created'))
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-purple-100 text-purple-800">
                                    <i class="fas fa-plus-circle"></i> {{ $activity->action }}
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                    <i class="fas fa-circle"></i> {{ $activity->action }}
                                </span>
                            @endif
                        </td>

                        {{-- COLUMN 2: DETAILS --}}
                        <td class="px-6 py-4">
                            <div class="text-sm text-gray-700 leading-snug whitespace-normal max-w-2xl">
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
                                        <i class="fas fa-location-arrow text-lg"></i>
                                    </a>
                                @else
                                    <span class="text-gray-300" title="Photo deleted">-</span>
                                @endif

                            @elseif(Str::contains($activity->action, 'Submitted') && !empty($activity->subject_id))
                                {{-- Link to inspection details --}}
                                <a href="{{ route('inspections.show', $activity->subject_id) }}" 
                                   class="text-gray-400 hover:text-blue-600 transition-colors transform hover:scale-110 inline-block" 
                                   title="View Inspection">
                                    <i class="fas fa-chevron-right text-lg"></i>
                                </a>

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
                            No activity history found.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    
    {{-- Pagination --}}
    @if($activities->hasPages())
    <div class="p-6 border-t border-gray-100">
        {{ $activities->links() }}
    </div>
    @endif
</div>
@endsection
