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
    <h3 class="text-xl font-bold mb-6">
        @if(Auth::user()->isInspector())
            Inspector Actions
        @else
            Management Actions
        @endif
    </h3>

    {{-- =======================
         INSPECTOR ACTIONS
       ======================= --}}
    @if(Auth::user()->isInspector())
        
        @php
            // Shared Logic: Check if all photos have findings/recommendations
            $allPhotosComplete = $inspection->photos->count() > 0 && $inspection->photos->every(function($p) {
                if (!$p->photoReport) return false;
                $hasFinding = $p->photoReport->finding_id || !empty($p->photoReport->custom_finding) || !empty($p->photoReport->finding_text);
                $hasRec = $p->photoReport->recommendation_id || !empty($p->photoReport->custom_recommendation) || !empty($p->photoReport->recommendation_text);
                return $hasFinding && $hasRec;
            });
        @endphp

        {{-- CASE 1: DRAFT STATUS (Standard Button Location) --}}
        @if($inspection->status === 'draft')
            <div class="mb-6">
                @if($allPhotosComplete)
                    <form method="POST" action="{{ route('inspections.update', $inspection) }}">
                        @csrf @method('PUT')
                        <input type="hidden" name="status" value="pending">
                        <button type="submit" class="w-full sm:w-auto bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 shadow flex items-center justify-center font-semibold transition">
                            <i class="fas fa-paper-plane mr-2"></i> Submit for Review
                        </button>
                    </form>
                @else
                    <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 rounded-r">
                        <div class="flex">
                            <div class="flex-shrink-0"><i class="fas fa-info-circle text-yellow-400"></i></div>
                            <div class="ml-3">
                                <p class="text-sm text-yellow-700 font-medium">Please complete all findings and recommendations before submitting.</p>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        @endif

        {{-- CASE 2: REJECTED STATUS (Button Moved INSIDE the Box) --}}
        @if($inspection->status === 'rejected')
            <div class="bg-white border border-red-200 rounded-lg shadow-sm overflow-hidden mb-6">
                {{-- Header --}}
                <div class="bg-red-50 px-4 py-3 border-b border-red-100 flex items-center">
                    <div class="bg-red-100 rounded-full p-2 mr-3">
                        <i class="fas fa-clipboard-check text-red-600"></i>
                    </div>
                    <div>
                        <h4 class="text-red-800 font-bold">Corrections Required</h4>
                        <p class="text-red-600 text-xs">Please address the following items before resubmitting.</p>
                    </div>
                </div>

                {{-- The Checklist --}}
                <div class="p-4 bg-white">
                    <ul class="space-y-3">
                        @php
                            $reasons = explode(';', $inspection->rejection_reason);
                        @endphp

                        @foreach($reasons as $reason)
                            @if(trim($reason) !== '')
                                <li class="flex items-start text-sm text-gray-700">
                                    <i class="fas fa-exclamation-circle text-red-500 mt-0.5 mr-3 flex-shrink-0"></i>
                                    <span class="leading-snug">{{ trim($reason) }}</span>
                                </li>
                            @endif
                        @endforeach
                    </ul>
                </div>

                {{-- Footer Action Area (Button is here now) --}}
                <div class="bg-gray-50 px-4 py-3 border-t border-gray-100 flex justify-end items-center">
                    @if($allPhotosComplete)
                        <form method="POST" action="{{ route('inspections.update', $inspection) }}">
                            @csrf @method('PUT')
                            <input type="hidden" name="status" value="pending">
                            <button type="submit" class="bg-blue-600 text-white px-5 py-2 rounded hover:bg-blue-700 text-sm font-semibold shadow-sm transition flex items-center">
                                <i class="fas fa-paper-plane mr-2"></i> Resubmit for Review
                            </button>
                        </form>
                    @else
                        <div class="flex items-center text-red-500 text-xs italic">
                            <i class="fas fa-exclamation-circle mr-1"></i>
                            Complete findings to enable resubmission
                        </div>
                    @endif
                </div>
            </div>
        @endif

    @endif

    {{-- =======================
         MANAGEMENT ACTIONS
       ======================= --}}
    @if(Auth::user()->isManager())
        
        {{-- CASE 1: PENDING (Action Required) --}}
        @if($inspection->status === 'pending')
            
            {{-- Top Row: Primary Actions (Approve & Delete) --}}
            <div class="flex items-center justify-between gap-4 mb-6">
                {{-- Approve Button (Prominent) --}}
                <form method="POST" action="{{ route('inspections.update', $inspection) }}">
                    @csrf @method('PUT')
                    <input type="hidden" name="status" value="approved">
                    <button type="submit" 
                        onclick="return confirm('Are you sure you want to approve this inspection?')"
                        class="bg-green-600 text-white px-6 py-2.5 rounded-lg hover:bg-green-700 shadow transition flex items-center font-semibold">
                        <i class="fas fa-check-circle mr-2"></i> Approve Inspection
                    </button>
                </form>

                {{-- Delete Button (Subtle/Secondary) --}}
                <form method="POST" action="{{ route('inspections.destroy', $inspection) }}"
                    onsubmit="return confirm('Are you sure you want to delete this inspection? All photos and reports will be deleted.')">
                    @csrf @method('DELETE')
                    <button type="submit" class="text-gray-400 hover:text-red-600 text-sm font-medium px-4 py-2 flex items-center transition">
                        <i class="fas fa-trash mr-2"></i> Delete
                    </button>
                </form>
            </div>

            {{-- Divider --}}
            <div class="relative mb-6">
                <div class="absolute inset-0 flex items-center" aria-hidden="true">
                    <div class="w-full border-t border-gray-300"></div>
                </div>
                <div class="relative flex justify-center">
                    <span class="px-2 bg-white text-sm text-gray-500">OR</span>
                </div>
            </div>

            {{-- Rejection Section (Using HTML5 Details for Native Toggle) --}}
            <details class="group border border-red-200 bg-red-50 rounded-lg open:shadow-md transition-all">
                {{-- The "Button" Part --}}
                <summary class="flex items-center justify-between cursor-pointer p-4 list-none text-red-700 font-semibold hover:bg-red-100 rounded-lg group-open:rounded-b-none">
                    <span class="flex items-center"><i class="fas fa-times-circle mr-2"></i> Reject Inspection...</span>
                    <span class="transform transition-transform group-open:rotate-180 text-red-400"><i class="fas fa-chevron-down"></i></span>
                </summary>
                
                {{-- The Form Content (Hidden by default, shows when clicked) --}}
                <div class="p-4 border-t border-red-200 bg-white rounded-b-lg">
                    <form method="POST" action="{{ route('inspections.update', $inspection) }}" id="rejectForm">
                        @csrf @method('PUT')
                        <input type="hidden" name="status" value="rejected">
                        
                        <div class="mb-4">
                            <label class="block text-gray-700 text-xs uppercase tracking-wide font-bold mb-2">Select Reason(s):</label>
                            <div class="max-h-48 overflow-y-auto border border-gray-200 rounded bg-gray-50 p-2">
                                @foreach($rejectionReasons as $reason)
                                    <div class="flex items-start mb-2 last:mb-0 hover:bg-white p-1 rounded transition"> 
                                        <input type="checkbox" id="reason_{{ $reason->id }}" name="rejection_reason_ids[]" value="{{ $reason->id }}" 
                                               class="mt-1 mr-3 h-4 w-4 text-red-600 border-gray-300 rounded focus:ring-red-500">
                                        <label for="reason_{{ $reason->id }}" class="text-sm text-gray-700 cursor-pointer select-none">
                                            {{ $reason->reason }}
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="block text-gray-700 text-xs uppercase tracking-wide font-bold mb-2">Custom Note:</label>
                            <textarea name="custom_rejection_reason" 
                                    class="w-full border border-gray-300 rounded-lg p-3 text-sm text-gray-700 placeholder-gray-400 focus:border-red-500 focus:ring-1 focus:ring-red-500 focus:outline-none shadow-sm transition duration-150 ease-in-out" 
                                    rows="3" 
                                    placeholder="Add specific details here..."></textarea>                            <div class="mt-2 flex items-center">
                                <input type="checkbox" id="save_custom" name="save_custom_reason" value="1" class="rounded text-red-600 focus:ring-red-500 mr-2">
                                <label for="save_custom" class="text-xs text-gray-500 cursor-pointer">Save this note to database for future use</label>
                            </div>
                        </div>

                        <div class="flex justify-end">
                            <button type="submit" class="bg-red-600 text-white px-6 py-2 rounded shadow hover:bg-red-700 font-bold text-sm transition"
                                    onclick="return confirm('Confirm rejection of this inspection?')">
                                Confirm Rejection
                            </button>
                        </div>
                    </form>
                </div>
            </details>

        {{-- CASE 2: APPROVED / REJECTED (Static View) --}}
        @else
            <div class="bg-gray-50 rounded-lg border border-gray-200 p-4 flex justify-between items-center">
                @if($inspection->status === 'rejected')
                    <div class="flex items-center text-red-700">
                        <i class="fas fa-ban text-2xl mr-4"></i> 
                        <div>
                            <span class="font-bold block text-lg">Inspection Rejected</span>
                            <span class="text-sm opacity-75">Waiting for inspector resubmission.</span>
                        </div>
                    </div>
                @elseif($inspection->status === 'approved')
                    <div class="flex items-center text-green-700">
                        <i class="fas fa-check-circle text-2xl mr-4"></i> 
                        <span class="font-bold text-lg">Inspection Approved</span>
                    </div>
                @endif

                <div class="flex items-center gap-4">
                     {{-- Revert Button (Only for Approved) --}}
                     @if($inspection->status === 'approved')
                        <form method="POST" action="{{ route('inspections.update', $inspection) }}">
                            @csrf @method('PUT')
                            <input type="hidden" name="status" value="pending">
                            <button type="submit" class="text-sm text-yellow-600 hover:text-yellow-800 underline font-medium" onclick="return confirm('Revert to pending?')">
                                Revert to Pending
                            </button>
                        </form>
                    @endif

                    <form method="POST" action="{{ route('inspections.destroy', $inspection) }}" onsubmit="return confirm('Delete inspection?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="text-gray-400 hover:text-red-600 transition p-2" title="Delete Inspection">
                            <i class="fas fa-trash text-lg"></i>
                        </button>
                    </form>
                </div>
            </div>
        @endif

    @endif
</div>
@endsection