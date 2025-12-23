@extends('layouts.app')

@section('title', 'Inspection Details')

@section('content')
<div class="mb-6">
    <a href="{{ route('inspections.index') }}" class="text-blue-600 hover:text-blue-800">
        <i class="fas fa-arrow-left mr-2"></i>Back to Inspections
    </a>
</div>

<div class="bg-white rounded-lg shadow p-6 mb-6">
    <div class="flex justify-between items-start mb-6">
        <div>
            <h1 class="text-3xl font-bold mb-2">{{ $inspection->report_no }}</h1>
            <span class="px-3 py-1 rounded text-sm
                @if($inspection->status === 'approved') bg-green-100 text-green-800
                @elseif($inspection->status === 'rejected') bg-red-100 text-red-800
                @elseif($inspection->status === 'pending') bg-yellow-100 text-yellow-800
                @else bg-gray-100 text-gray-800
                @endif">
                {{ ucfirst($inspection->status) }}
            </span>
            
            @if($inspection->status === 'approved' && Auth::user()->isManager())
            <div class="mt-3">
                <form method="POST" action="{{ route('inspections.update', $inspection) }}" class="inline">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="status" value="pending">
                    <button type="submit" class="px-4 py-2 bg-yellow-600 text-white rounded hover:bg-yellow-700 text-sm"
                            onclick="return confirm('Revert this inspection to pending status? This will allow editing again.')">
                        <i class="fas fa-undo mr-1"></i>Revert to Pending
                    </button>
                </form>
            </div>
            @endif
        </div>
        <div class="text-right">
            <div class="space-x-2">
                <a href="{{ route('photos.index', $inspection) }}" 
                    class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 inline-block">
                    <i class="fas fa-images mr-2"></i>Manage Photos
                </a>
                @if($inspection->photos->count() > 0)
                    <a href="{{ route('inspections.report.preview', $inspection) }}" 
                        class="bg-purple-600 text-white px-4 py-2 rounded hover:bg-purple-700 inline-block">
                        <i class="fas fa-eye mr-2"></i>Preview Report
                    </a>
                    <a href="{{ route('inspections.generate', $inspection) }}" 
                        class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700 inline-block">
                        <i class="fas fa-file-word mr-2"></i>Download DOCX
                    </a>
                @endif
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <!-- Equipment Information -->
        <div>
            <h3 class="text-lg font-bold mb-3 border-b pb-2">Equipment Information</h3>
            
            @php
                $equipmentPhoto = $inspection->equipment->photos->first();
            @endphp
            
            @if($equipmentPhoto)
            <div class="mb-4">
                <img src="{{ $equipmentPhoto->thumb_url }}" alt="{{ $inspection->equipment->tag_no }}" class="w-full h-48 object-cover rounded-lg border border-gray-200">
            </div>
            @endif
            
            <div class="space-y-2">
                <div>
                    <span class="font-semibold">Tag No:</span>
                    <span class="ml-2">{{ $inspection->equipment->tag_no }}</span>
                </div>
                <div>
                    <span class="font-semibold">Description:</span>
                    <span class="ml-2">{{ $inspection->equipment->description }}</span>
                </div>
                <div>
                    <span class="font-semibold">DOSH Reg No:</span>
                    <span class="ml-2">{{ $inspection->equipment->dosh_reg_no }}</span>
                </div>
                <div>
                    <span class="font-semibold">Plant/Location:</span>
                    <span class="ml-2">{{ $inspection->equipment->plant->name }} - {{ $inspection->equipment->plant->location }}</span>
                </div>
            </div>
        </div>

        <!-- Inspection Information -->
        <div>
            <h3 class="text-lg font-bold mb-3 border-b pb-2">Inspection Information</h3>
            <div class="space-y-2">
                <div>
                    <span class="font-semibold">Report Date:</span>
                    <span class="ml-2">{{ $inspection->report_date->format('d M Y') }}</span>
                </div>
                <div>
                    <span class="font-semibold">Due Date:</span>
                    <span class="ml-2">{{ $inspection->due_date->format('d M Y') }}</span>
                </div>
                <div>
                    <span class="font-semibold">Inspector:</span>
                    <span class="ml-2">{{ $inspection->inspector->name }}</span>
                    @if($inspection->inspector->qualification)
                        <span class="text-sm text-gray-600">({{ $inspection->inspector->qualification }})</span>
                    @endif
                </div>
                @if($inspection->manager)
                <div>
                    <span class="font-semibold">Manager:</span>
                    <span class="ml-2">{{ $inspection->manager->name }}</span>
                </div>
                @endif
                <div>
                    <span class="font-semibold">Created:</span>
                    <span class="ml-2">{{ $inspection->created_at->format('d M Y H:i') }}</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Photos Summary -->
<div class="bg-white rounded-lg shadow p-6 mb-6">
    <h3 class="text-xl font-bold mb-4">Photos Summary</h3>
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="bg-blue-50 p-4 rounded text-center">
            <div class="text-3xl font-bold text-blue-600">{{ $inspection->photos->count() }}</div>
            <div class="text-sm text-gray-600">Total Photos</div>
        </div>
        <div class="bg-green-50 p-4 rounded text-center">
            <div class="text-3xl font-bold text-green-600">{{ $inspection->photos->filter(fn($p) => $p->photoReport)->count() }}</div>
            <div class="text-sm text-gray-600">With Reports</div>
        </div>
        <div class="bg-yellow-50 p-4 rounded text-center">
            <div class="text-3xl font-bold text-yellow-600">{{ $inspection->photos->filter(fn($p) => !$p->photoReport)->count() }}</div>
            <div class="text-sm text-gray-600">Pending</div>
        </div>
        <div class="bg-purple-50 p-4 rounded text-center">
            <div class="text-3xl font-bold text-purple-600">
                {{ $inspection->photos->filter(fn($p) => $p->photoReport)->count() > 0 ? number_format(($inspection->photos->filter(fn($p) => $p->photoReport)->count() / $inspection->photos->count()) * 100, 0) : 0 }}%
            </div>
            <div class="text-sm text-gray-600">Completion</div>
        </div>
    </div>
</div>

<!-- Photo Gallery Preview -->
@if($inspection->photos->count() > 0)
<div class="bg-white rounded-lg shadow p-6">
    <h3 class="text-xl font-bold mb-4">Photo Gallery</h3>
    <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-4">
        @foreach($inspection->photos->take(12) as $photo)
        <div class="relative group">
            <img src="{{ $photo->url }}" alt="Photo" class="w-full h-32 object-cover rounded border">
            @if($photo->photoReport)
                <div class="absolute top-2 right-2 bg-green-500 text-white rounded-full w-6 h-6 flex items-center justify-center text-xs">
                    <i class="fas fa-check"></i>
                </div>
            @else
                <div class="absolute top-2 right-2 bg-yellow-500 text-white rounded-full w-6 h-6 flex items-center justify-center text-xs">
                    <i class="fas fa-exclamation"></i>
                </div>
            @endif
        </div>
        @endforeach
    </div>
    @if($inspection->photos->count() > 12)
        <p class="text-center text-gray-600 mt-4">
            ... and {{ $inspection->photos->count() - 12 }} more photos
        </p>
    @endif
    <div class="text-center mt-4">
        <a href="{{ route('photos.index', $inspection) }}" 
            class="text-blue-600 hover:text-blue-800 font-semibold">
            View All Photos <i class="fas fa-arrow-right ml-1"></i>
        </a>
    </div>
</div>
@else
<div class="bg-white rounded-lg shadow p-6 text-center">
    <i class="fas fa-images text-6xl text-gray-300 mb-4"></i>
    <p class="text-gray-600 mb-4">No photos uploaded yet</p>
    <a href="{{ route('photos.index', $inspection) }}" 
        class="bg-blue-600 text-white px-6 py-2 rounded hover:bg-blue-700 inline-block">
        <i class="fas fa-upload mr-2"></i>Upload Photos
    </a>
</div>
@endif

<!-- Actions -->
<div class="bg-white rounded-lg shadow p-6 mt-6">
    <h3 class="text-xl font-bold mb-4">
        @if(Auth::user()->isInspector())
            Inspector Actions
        @else
            Management Actions
        @endif
    </h3>
    <div class="flex flex-wrap gap-4">
        @if(Auth::user()->isInspector())
            {{-- Inspector can submit draft or resubmit rejected inspection --}}
            @if(in_array($inspection->status, ['draft', 'rejected']))
                @php
                    // Check if all photos have findings and recommendations
                    $allPhotosComplete = $inspection->photos->count() > 0 && $inspection->photos->every(function($p) {
                        if (!$p->photoReport) return false;
                        $hasFinding = $p->photoReport->finding_id || !empty($p->photoReport->custom_finding) || !empty($p->photoReport->finding_text);
                        $hasRec = $p->photoReport->recommendation_id || !empty($p->photoReport->custom_recommendation) || !empty($p->photoReport->recommendation_text);
                        return $hasFinding && $hasRec;
                    });
                @endphp
                
                @if($allPhotosComplete)
                    <form method="POST" action="{{ route('inspections.update', $inspection) }}" class="inline">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="status" value="pending">
                        <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                            <i class="fas fa-paper-plane mr-2"></i>
                            @if($inspection->status === 'rejected')
                                Resubmit for Review
                            @else
                                Submit for Review
                            @endif
                        </button>
                    </form>
                @else
                    <div class="bg-yellow-50 border border-yellow-300 text-yellow-800 px-4 py-2 rounded">
                        <i class="fas fa-info-circle mr-2"></i>
                        @if($inspection->photos->count() == 0)
                            Upload photos and complete all findings before submitting for review.
                        @else
                            Complete all photo findings and recommendations before submitting for review.
                        @endif
                    </div>
                @endif
            @endif
            
            @if($inspection->status === 'rejected')
                <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-2 rounded space-y-1">
                    <div>
                        <i class="fas fa-exclamation-triangle mr-2"></i>
                        This inspection was rejected by the manager. Please review and resubmit.
                    </div>
                    @if($inspection->rejection_reason)
                        <div class="text-sm text-red-700 mt-1">
                            <strong>Reason:</strong> {{ $inspection->rejection_reason }}
                        </div>
                    @endif
                </div>
            @endif
        @endif
        
        @if(Auth::user()->isManager())
            @if(in_array($inspection->status, ['pending', 'rejected']))
                <div>
                    <form method="POST" action="{{ route('inspections.update', $inspection) }}">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="status" value="approved">
                        <button type="submit" 
                            onclick="return confirm('Are you sure you want to approve this inspection?')"
                            class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700">
                            <i class="fas fa-check-circle mr-2"></i>Approve
                        </button>
                    </form>

                </div>

                <div>
                    <form method="POST" action="{{ route('inspections.update', $inspection) }}">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="status" value="rejected">
                        <textarea name="rejection_reason" required
                            class="w-full border rounded px-2 py-1 text-sm mb-2"
                            placeholder="Enter reason for rejection"></textarea>
                        <button type="submit" class="bg-red-600 text-white px-4 py-2 rounded hover:bg-red-700">
                            <i class="fas fa-times-circle mr-2"></i>Reject
                        </button>
                    </form>
                </div>
            @endif

            <div>
                <form method="POST" action="{{ route('inspections.destroy', $inspection) }}"
                    onsubmit="return confirm('Are you sure you want to delete this inspection? All photos and reports will be deleted.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="bg-gray-600 text-white px-4 py-2 rounded hover:bg-gray-700">
                        <i class="fas fa-trash mr-2"></i>Delete
                    </button>
                </form>
            </div>
        @endif

    </div>
</div>
@endsection