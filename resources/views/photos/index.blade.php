@extends('layouts.app')

@section('title', 'Manage Photos')

@section('content')

<div class="mb-6">
    <a href="{{ route('inspections.index') }}" class="text-blue-600 hover:text-blue-800">
        <i class="fas fa-arrow-left mr-2"></i>Back to inspections
    </a>
</div>

@if(session('scroll_to'))
<script>
    // Scroll to specific element after page load
    window.addEventListener('load', function() {
        const element = document.getElementById('{{ session('scroll_to') }}');
        if (element) {
            setTimeout(function() {
                element.scrollIntoView({ behavior: 'smooth', block: 'center' });
                element.classList.add('ring-4', 'ring-blue-400');
                setTimeout(function() {
                    element.classList.remove('ring-4', 'ring-blue-400');
                }, 2000);
            }, 300);
        }
    });
</script>
@endif

<div class="bg-white rounded-lg shadow p-6 mb-6">
    <div class="flex justify-between items-center mb-4">
        <h2 class="text-2xl font-bold">{{ $inspection->report_no }}</h2>
        <div>
            <span class="px-3 py-1 rounded text-sm font-semibold
                @if($inspection->status === 'approved') bg-green-100 text-green-800
                @elseif($inspection->status === 'rejected') bg-red-100 text-red-800
                @elseif($inspection->status === 'pending') bg-yellow-100 text-yellow-800
                @else bg-gray-100 text-gray-800
                @endif">
                {{ ucfirst($inspection->status) }}
            </span>
        </div>
    </div>
    <div class="grid grid-cols-3 gap-4 text-sm">
        <div><span class="font-semibold">Equipment:</span> {{ $inspection->equipment->tag_no ?? 'N/A' }}</div>
        <div><span class="font-semibold">Inspector:</span> {{ $inspection->inspector->name ?? 'N/A' }}</div>
        <div><span class="font-semibold">Date:</span> {{ $inspection->report_date ? $inspection->report_date->format('d M Y') : 'N/A' }}</div>
    </div>

    @if($inspection->status === 'approved' && Auth::user()->isManager())
        <div class="mt-4 p-3 bg-yellow-50 border border-yellow-200 rounded">
            <p class="text-sm text-yellow-800 mb-2"><i class="fas fa-lock mr-1"></i>Approved. Locked.</p>
            <form method="POST" action="{{ route('inspections.update', $inspection) }}" class="inline">
                @csrf @method('PUT')
                <input type="hidden" name="status" value="pending">
                <button type="submit" class="px-4 py-2 bg-yellow-600 text-white rounded hover:bg-yellow-700 text-sm" onclick="return confirm('Revert to pending?')">
                    <i class="fas fa-undo mr-1"></i>Revert to Pending
                </button>
            </form>
        </div>
    @elseif($inspection->status === 'approved')
        <div class="mt-4 p-3 bg-blue-50 border border-blue-200 rounded">
            <p class="text-sm text-blue-800"><i class="fas fa-info-circle mr-1"></i>Inspection approved. Contact manager to revert.</p>
        </div>
    @endif
</div>

@if($inspection->status !== 'approved')
<div class="bg-white rounded-lg shadow p-6 mb-6 border-2 border-blue-500">
    <div class="flex justify-between items-center mb-4">
        <h3 class="text-xl font-bold text-blue-900"><i class="fas fa-magic mr-2"></i>New Batch Upload & Sort</h3>
        <button id="saveBtn" class="bg-green-600 text-white px-6 py-2 rounded shadow hover:bg-green-700 transition font-bold">
            <i class="fas fa-save mr-2"></i>Save New Photos
        </button>
    </div>

    <div class="mb-6 p-4 bg-blue-50 rounded border border-blue-200">
        <label class="block font-bold text-blue-900 mb-2">
            <i class="fas fa-calendar-alt mr-2"></i>Date Taken (Required)
        </label>
        <input type="date" id="batchDateInput" 
               class="border-2 border-blue-300 rounded px-3 py-2 w-full md:w-64 font-bold text-gray-700 focus:outline-none focus:border-blue-500" 
               value="{{ date('Y-m-d') }}">
    </div>

    <div class="mb-6">
        <label class="block font-bold text-gray-700 mb-2">📸 Staging Area (Unsorted)</label>
        <p class="text-xs text-gray-500 mb-2">1. Click "Add" to select photos. 2. Create Groups. 3. Drag photos into groups.</p>
        
        <div id="staging-area" class="flex flex-wrap gap-3 p-4 bg-gray-100 rounded min-h-[140px] border-2 border-dashed border-gray-400">
            <div class="static-add-btn w-24 h-24 bg-white border-2 border-blue-400 border-dashed rounded flex flex-col items-center justify-center cursor-pointer hover:bg-blue-50 transition shadow-sm"
                 onclick="document.getElementById('fileInput').click()">
                <i class="fas fa-plus text-2xl text-blue-500 mb-1"></i>
                <span class="text-xs font-bold text-blue-500">Add Photos</span>
                <input type="file" id="fileInput" multiple accept="image/*" class="hidden">
            </div>
        </div>
    </div>

    <div class="mb-4">
        <button type="button" onclick="createNewGroup()" class="w-full py-3 border-2 border-dashed border-gray-300 text-gray-500 font-bold rounded hover:bg-gray-50 hover:border-blue-400 hover:text-blue-500 transition">
            <i class="fas fa-folder-plus mr-2"></i>Create New Photo Group
        </button>
    </div>

    <div id="dynamic-groups-container" class="grid grid-cols-1 md:grid-cols-3 gap-6"></div>
</div>
@endif

@if($groupedPhotos->count() > 0)
<div class="bg-white rounded-lg shadow p-6">
    <div class="flex justify-between items-center mb-4">
        <h3 class="text-xl font-bold">Uploaded Photos</h3>
        
        @php
            $allGroupsValid = true;
            foreach($groupedPhotos as $groupNumber => $photos) {
                // Check if EVERY photo has a finding AND a recommendation
                $isGroupComplete = $photos->every(function($p) {
                    if (!$p->photoReport) return false;
                    
                    // Allow either standard ID OR custom text
                    $hasFinding = $p->photoReport->finding_id || !empty($p->photoReport->custom_finding) || !empty($p->photoReport->finding_text);
                    $hasRec = $p->photoReport->recommendation_id || !empty($p->photoReport->custom_recommendation) || !empty($p->photoReport->recommendation_text);
                    
                    return $hasFinding && $hasRec;
                });

                if(!$isGroupComplete) {
                    $allGroupsValid = false;
                    break;
                }
            }
        @endphp
        
        @if(!$allGroupsValid)
        <div class="bg-red-100 text-red-800 px-4 py-2 rounded text-sm font-bold animate-pulse">
            <i class="fas fa-exclamation-triangle mr-2"></i>Action Required: Submit incomplete photo group
        </div>
        @endif
    </div>

    <div class="space-y-6">
        @foreach($groupedPhotos as $groupNumber => $photos)
        
        @php
            $isGroupComplete = $photos->every(function($p) {
                if (!$p->photoReport) return false;
                
                $hasFinding = $p->photoReport->finding_id || !empty($p->photoReport->custom_finding) || !empty($p->photoReport->finding_text);
                $hasRec = $p->photoReport->recommendation_id || !empty($p->photoReport->custom_recommendation) || !empty($p->photoReport->recommendation_text);
                
                return $hasFinding && $hasRec;
            });
                
            $statusColor = $isGroupComplete ? 'green' : 'red';
            $statusText = $isGroupComplete ? 'Complete (Ready)' : 'Incomplete (Photos Missing Data)';
        @endphp
        
        <div id="group-{{ $groupNumber }}" class="border-4 border-{{ $statusColor }}-200 rounded-lg p-4 bg-{{ $statusColor }}-50 group-container" data-group-number="{{ $groupNumber }}">
            {{-- Header Section --}}
            <div class="flex justify-between items-center mb-4">
                {{-- Left Side: Title and Status --}}
                <div>
                    <h4 class="text-lg font-bold text-{{ $statusColor }}-800">
                        <i class="fas fa-layer-group mr-2"></i>Photo Group {{ $groupNumber }}
                    </h4>
                    <span class="text-xs font-bold text-{{ $statusColor }}-600 uppercase tracking-wide">
                        <i class="fas fa-{{ $isGroupComplete ? 'check-circle' : 'times-circle' }}"></i> {{ $statusText }}
                    </span>
                </div>

                {{-- Right Side: Action Buttons --}}
                @if($inspection->status !== 'approved')
                <div class="flex gap-2">
                    @php
                        // Get all photo IDs in this group and join them with commas (e.g., "1,2,3")
                        $groupIds = $photos->pluck('id')->implode(',');
                    @endphp
                    
                    <a href="{{ route('photo-reports.bulk-edit', ['photo_ids' => $groupIds]) }}" 
                       class="bg-indigo-600 text-white px-4 py-2 rounded shadow hover:bg-indigo-700 transition text-sm font-bold flex items-center">
                        <i class="fas fa-pen-to-square mr-2"></i> Edit Findings
                    </a>
                    
                    <form method="POST" 
                          action="{{ route('photos.delete-group', $inspection) }}" 
                          class="inline delete-group-form">
                        @csrf @method('DELETE')
                        <input type="hidden" name="group_number" value="{{ $groupNumber }}">
                        <button type="button" 
                                onclick="confirmDeleteGroup(this, {{ $groupNumber }})" 
                                class="delete-group-btn bg-red-600 text-white px-4 py-2 rounded shadow hover:bg-red-700 transition text-sm font-bold">
                            <i class="fas fa-trash mr-2"></i> Delete Group
                        </button>
                    </form>
                </div>
                @endif
            </div>
            
            {{-- Photos Grid --}}            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 sortable-existing-photos p-2" data-group="{{ $groupNumber }}">
                @php
                    // 1. Initialize 3 empty slots
                    $slots = [1 => null, 2 => null, 3 => null];
                    $unassigned = [];

                    // 2. Assign photos to their specific slots
                    foreach($photos as $p) {
                        if($p->group_position >= 1 && $p->group_position <= 3 && is_null($slots[$p->group_position])) {
                             $slots[$p->group_position] = $p;
                        } else {
                             $unassigned[] = $p;
                        }
                    }

                    // 3. Fill remaining null slots
                    foreach($unassigned as $p) {
                        foreach($slots as $key => $val) {
                            if(is_null($val)) {
                                $slots[$key] = $p;
                                break;
                            }
                        }
                    }
                @endphp

                @foreach($slots as $position => $photo)
                    @if($photo)
                        {{-- RENDER EXISTING PHOTO --}}
                        @php
                            $hasReport = $photo->photoReport && 
                                        ($photo->photoReport->finding_id || !empty($photo->photoReport->custom_finding) || !empty($photo->photoReport->finding_text)) &&
                                        ($photo->photoReport->recommendation_id || !empty($photo->photoReport->custom_recommendation) || !empty($photo->photoReport->recommendation_text));
                        @endphp

                        <div id="photo-{{ $photo->id }}" 
                             data-photo-id="{{ $photo->id }}" 
                             class="existing-photo-item border border-gray-300 rounded-lg p-3 bg-white relative flex flex-col h-full {{ !$hasReport ? 'ring-2 ring-red-300' : '' }} cursor-move shadow-sm">
                            
                            <div class="mb-2 flex justify-between items-center">
                                <span class="font-semibold text-gray-700 text-sm">
                                    <i class="fas fa-grip-vertical text-gray-400 mr-1"></i>
                                    Photo {{ $groupNumber }}.{{ $position }}
                                </span>
                                @if($inspection->status !== 'approved')
                                <div class="flex gap-1">
                                    <button type="button" onclick="openReplaceModal({{ $photo->id }}, '{{ $groupNumber }}.{{ $position }}')" class="text-blue-400 hover:text-blue-600 text-xs" title="Replace"><i class="fas fa-sync-alt"></i></button>
                                    <button type="button" onclick="openFilerobot('{{ asset('storage/' . $photo->path) }}', {{ $photo->id }})" class="text-green-500 hover:text-green-600 text-xs" title="Annotate"><i class="fas fa-pencil-alt"></i></button> 
                                    <form method="POST" action="{{ route('photos.destroy', $photo) }}" onsubmit="return confirm('Delete this photo?')" class="inline">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-red-400 hover:text-red-600 text-xs" title="Delete"><i class="fas fa-trash"></i></button>
                                    </form>
                                </div>
                                @endif
                            </div>
                            
                            <a href="{{ asset('storage/' . $photo->path) }}" target="_blank" class="block mb-2">
                                <img src="{{ asset('storage/' . $photo->path) }}" alt="Photo" class="w-full h-40 object-cover rounded border">
                            </a>
                            
                            {{-- Text Area: Added 'flex-grow' and 'flex-col justify-center' to balance heights --}}
                            <div class="text-xs bg-gray-50 p-2 rounded flex-grow mb-3 flex flex-col justify-center">
                                @if($hasReport)
                                    <div class="space-y-1">
                                        <p><strong class="text-blue-800">F:</strong> {{ Str::limit($photo->photoReport->finding_text ?? $photo->photoReport->custom_finding, 80) }}</p>
                                        <p><strong class="text-green-800">R:</strong> {{ Str::limit($photo->photoReport->recommendation_text ?? $photo->photoReport->custom_recommendation, 80) }}</p>
                                    </div>
                                @else
                                    <div class="text-center py-2 text-red-500 font-bold bg-red-50 rounded"><i class="fas fa-exclamation-circle"></i> Missing Data</div>
                                @endif
                            </div>

                            @if($inspection->status !== 'approved')
                            <div class="mt-auto"> {{-- Pushes button to very bottom --}}
                                <a href="{{ route('photo-reports.edit', $photo) }}" class="w-full block text-center bg-blue-600 text-white px-2 py-2 rounded text-xs hover:bg-blue-700 font-bold transition">
                                    <i class="fas fa-edit mr-1"></i> Edit Findings
                                </a>
                            </div>
                            @endif
                        </div>

                    @else
                        {{-- RENDER EMPTY SLOT BUTTON --}}
                        @if($inspection->status !== 'approved')
                        <div class="border-2 border-dashed border-gray-300 rounded-lg p-3 bg-gray-50 flex flex-col items-center justify-center h-full min-h-[300px] text-gray-400 hover:border-blue-400 hover:text-blue-500 hover:bg-blue-50 transition cursor-pointer group"
                             onclick="document.getElementById('upload-group-{{ $groupNumber }}-pos-{{ $position }}').click()">
                            
                            <div class="w-16 h-16 rounded-full bg-white border-2 border-dashed border-current flex items-center justify-center mb-3 group-hover:scale-110 transition-transform">
                                <i class="fas fa-plus text-2xl"></i>
                            </div>
                            <span class="text-sm font-bold">Add to Position {{ $groupNumber }}.{{ $position }}</span>
                            
                            <input type="file" 
                                   id="upload-group-{{ $groupNumber }}-pos-{{ $position }}" 
                                   class="hidden" 
                                   accept="image/*"
                                   onchange="uploadDirectlyToGroup(this, {{ $groupNumber }}, {{ $position }})">
                        </div>
                        @endif
                    @endif
                @endforeach
            </div>
        </div>
        @endforeach
    </div>

    {{-- LOGIC: Calculate Percentage --}}
    @php
        // 1. Get all photos as a single list (Flatten the groups)
        $allPhotos = $groupedPhotos->flatten();
        $totalPhotos = $allPhotos->count();

        // 2. Filter to find completed photos
        $completedPhotos = $allPhotos->filter(function($p) {
            if (!$p->photoReport) return false;
            $hasFinding = $p->photoReport->finding_id || !empty($p->photoReport->custom_finding) || !empty($p->photoReport->finding_text);
            $hasRec = $p->photoReport->recommendation_id || !empty($p->photoReport->custom_recommendation) || !empty($p->photoReport->recommendation_text);
            return $hasFinding && $hasRec;
        })->count();

        // 3. Calculate Stats
        $percent = $totalPhotos > 0 ? round(($completedPhotos / $totalPhotos) * 100) : 0;
        $missingCount = $totalPhotos - $completedPhotos;
    @endphp

    {{-- MODERN PILL DESIGN --}}
    <div class="mt-8 flex justify-end">
        <div class="inline-flex items-center bg-white border border-gray-200 shadow-lg rounded-full p-2 pl-6 gap-6 max-w-2xl w-full sm:w-auto transition-all hover:shadow-xl">
            
            {{-- Info Section --}}
            <div class="flex-grow flex flex-col justify-center min-w-[200px]">
                <div class="flex justify-between items-center text-xs font-bold mb-1.5">
                    <span class="text-gray-400 uppercase tracking-wider">Report Progress</span>
                    <span class="{{ $percent < 100 ? 'text-gray-800' : 'text-green-600' }}">{{ $percent }}%</span>
                </div>
                
                {{-- Thin Bar --}}
                <div class="w-full bg-gray-100 rounded-full h-1.5 overflow-hidden">
                    <div class="bg-gradient-to-r from-blue-500 to-purple-600 h-full transition-all duration-1000 ease-out" style="width: {{ $percent }}%"></div>
                </div>

                {{-- Status Text --}}
                @if($percent < 100)
                    <div class="mt-1 text-[10px] text-red-500 font-semibold animate-pulse">
                        <i class="fas fa-circle text-[6px] mr-1 align-middle"></i> Complete {{ $missingCount }} photo(s) details to download report
                    </div>
                @endif
            </div>

            {{-- BUTTONS GROUP --}}
            <div class="flex items-center gap-2">
                
                {{-- 1. PREVIEW BUTTON (Always Active) --}}
                <a href="{{ route('inspections.report.preview', $inspection) }}" 
                   class="w-10 h-10 flex items-center justify-center rounded-full bg-gray-100 text-gray-500 hover:bg-purple-100 hover:text-purple-600 transition"
                   title="Preview Draft">
                    <i class="fas fa-eye"></i>
                </a>

                {{-- 2. DOWNLOAD BUTTON (Locked if Incomplete) --}}
                @if($percent < 100)
                    <button type="button" 
                            onclick="alert('Report Locked 🔒\n\nYou must complete {{ $missingCount }} photo(s) before you can download the final Word document.')" 
                            class="bg-gray-100 text-gray-400 px-6 py-3 rounded-full font-bold text-sm cursor-not-allowed flex items-center transition whitespace-nowrap">
                        <span>Download</span>
                        <i class="fas fa-lock ml-2 text-xs"></i>
                    </button>
                @else
                    <a href="{{ route('inspections.generate', $inspection) }}" 
                       class="bg-gray-900 text-white px-6 py-3 rounded-full font-bold text-sm hover:bg-black transition shadow-md flex items-center transform hover:scale-105 active:scale-95 whitespace-nowrap">
                        <span>Download Report</span>
                        <i class="fas fa-file-word ml-2 text-lg"></i>
                    </a>
                @endif
            </div>
        </div>
    </div>
</div>
@else
<div class="bg-white rounded-lg shadow p-6 text-center text-gray-500 mt-6">
    <i class="fas fa-images text-4xl mb-4"></i>
    <p>No photos uploaded yet.</p>
</div>
@endif

{{-- Replace Photo Modal --}}
@if($inspection->status !== 'approved')
<div id="replacePhotoModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <h3 class="text-lg font-bold text-gray-900 mb-4">Replace Photo <span id="replacePhotoNumber"></span></h3>
            <form id="replacePhotoForm" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" id="replacePhotoId" value="">
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Select New Photo</label>
                    <input type="file" 
                           name="photo" 
                           id="replacePhotoInput"
                           accept="image/*" 
                           required
                           class="block w-full text-sm text-gray-900 border border-gray-300 rounded-lg cursor-pointer bg-gray-50 focus:outline-none">
                    <p class="mt-1 text-xs text-gray-500">Max size: 10MB</p>
                </div>
                
                <div id="replacePreview" class="mb-4 hidden">
                    <img id="replacePreviewImg" class="w-full h-48 object-cover rounded border">
                </div>
                
                <div class="flex gap-3">
                    <button type="submit" 
                            class="flex-1 px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                        <i class="fas fa-sync-alt mr-2"></i>Replace
                    </button>
                    <button type="button" 
                            onclick="closeReplaceModal()"
                            class="flex-1 px-4 py-2 bg-gray-300 text-gray-700 rounded hover:bg-gray-400">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

{{-- FILEROBOT CONTAINER --}}
<div id="filerobot-container" class="fixed inset-0 z-[60] hidden"></div>
<input type="hidden" id="editingPhotoId">

@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.14.0/Sortable.min.js"></script>

{{-- FILEROBOT SCRIPT --}}
<script src="https://scaleflex.cloudimg.io/v7/plugins/filerobot-image-editor/latest/filerobot-image-editor.min.js"></script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        
        let filerobotEditor = null;

        // --- FILEROBOT LOGIC ---
        window.openFilerobot = function(imageUrl, photoId) {
            const container = document.getElementById('filerobot-container');
            const editingIdInput = document.getElementById('editingPhotoId');
            
            // Set State
            container.classList.remove('hidden');
            editingIdInput.value = photoId;

            const { TilerobotImageEditor } = window.FilerobotImageEditor;
            
            // Configuration
            const config = {
                source: imageUrl,
                onSave: (editedImageObject, designState) => {
                    // 1. Get Data
                    const base64Data = editedImageObject.imageBase64;
                    const id = document.getElementById('editingPhotoId').value;
                    const saveBtn = document.querySelector('.Filerobot-save-button'); // Internal class usually

                    // 2. Prepare Form Data
                    const formData = new FormData();
                    formData.append('image', base64Data);
                    formData.append('_token', '{{ csrf_token() }}');

                    // 3. Send to Backend
                    fetch(`/photos/${id}/save-edit`, {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            // Close editor and reload to see changes
                            filerobotEditor.terminate();
                            document.getElementById('filerobot-container').classList.add('hidden');
                            window.location.reload(); 
                        } else {
                            alert('Error saving image: ' + data.message);
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('System error occurred while saving.');
                    });
                },
                onClose: (closingReason) => {
                    console.log('Closing reason', closingReason);
                    // Terminate the editor instance to clean up
                    filerobotEditor.terminate();
                    container.classList.add('hidden');
                },
                annotationsCommon: {
                    fill: '#ff0000', // Default red color for shapes
                },
                Text: { text: 'Note...' },
                tabsIds: ['Adjust', 'Annotate', 'Watermark'], // Only show useful tabs
                defaultTabId: 'Annotate', // Open directly to drawing tools
                defaultToolId: 'Text',
            };

            // Initialize
            filerobotEditor = new FilerobotImageEditor(container, config);
            filerobotEditor.render();
        };
        
        let allFiles = []; 
        let uniqueIdCounter = 0;
        let currentGroupIndex = {{ ($groupedPhotos->keys()->max() ?? 0) + 1 }};

        function saveScrollPosition() {
            sessionStorage.setItem('photoPageScrollPos', window.scrollY);
        }

        @if(!session('scroll_to'))
        const savedScrollPos = sessionStorage.getItem('photoPageScrollPos');
        if (savedScrollPos) {
            window.scrollTo(0, parseInt(savedScrollPos));
            sessionStorage.removeItem('photoPageScrollPos');
        }
        @endif

        document.querySelectorAll('a[href*="photo-reports"]').forEach(link => {
            link.addEventListener('click', saveScrollPosition);
        });

        const fileInput = document.getElementById('fileInput');
        if (fileInput) {
            fileInput.addEventListener('change', function(e) {
                const files = Array.from(e.target.files);
                const staging = document.getElementById('staging-area');
                if (!staging) return;

                files.forEach(file => {
                    const id = uniqueIdCounter++;
                    allFiles.push({ id: id, file: file });
                    const div = document.createElement('div');
                    div.className = 'relative group w-24 h-24 cursor-grab photo-item animate-fade-in';
                    div.setAttribute('data-id', id);
                    div.innerHTML = `
                        <img src="${URL.createObjectURL(file)}" class="w-full h-full object-cover rounded border border-gray-300 shadow-sm">
                        <button type="button" class="absolute -top-2 -right-2 bg-red-500 text-white rounded-full w-5 h-5 flex items-center justify-center text-xs opacity-0 group-hover:opacity-100 transition shadow" 
                            onclick="removePhoto(this, ${id})">&times;</button>
                    `;
                    staging.appendChild(div);
                });
                this.value = ''; 
                if(document.querySelectorAll('.sortable-group').length === 0) createNewGroup();
            });
        }

        window.confirmDeleteGroup = function(btn, groupNumber) {
            if (confirm(`Delete entire Photo Group ${groupNumber}? This will renumber all subsequent groups.\n\nThis action cannot be undone.`)) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Deleting...';
                btn.closest('form').submit();
            }
        };

        window.createNewGroup = function() {
            const container = document.getElementById('dynamic-groups-container');
            const groupNum = currentGroupIndex++;
            const groupDiv = document.createElement('div');
            groupDiv.className = 'bg-white rounded border shadow-sm flex flex-col h-full animate-fade-in';
            groupDiv.innerHTML = `
                <div class="bg-gray-800 text-white p-3 rounded-t font-bold flex justify-between items-center">
                    <span>New Group ${groupNum}</span>
                    <div class="flex items-center space-x-2">
                        <span class="text-xs bg-gray-600 px-2 py-1 rounded counter-span">0/3</span>
                        <button onclick="deleteGroup(this)" class="text-red-400 hover:text-red-200 text-sm"><i class="fas fa-trash"></i></button>
                    </div>
                </div>
                <div class="sortable-group p-3 flex flex-wrap gap-2 flex-grow min-h-[150px] bg-gray-50" data-group="${groupNum}"></div>
            `;
            container.appendChild(groupDiv);
            initSortable(groupDiv.querySelector('.sortable-group'));
        };

        window.deleteGroup = function(btn) {
            const card = btn.closest('.bg-white');
            const photos = card.querySelectorAll('.photo-item');
            if(photos.length > 0) {
                const staging = document.getElementById('staging-area');
                photos.forEach(photo => staging.appendChild(photo));
                alert("Photos returned to staging.");
            }
            card.remove();
            renumberDynamicGroups();
        };

        function renumberDynamicGroups() {
            const container = document.getElementById('dynamic-groups-container');
            const allGroups = container.querySelectorAll('.bg-white');
            let newGroupNum = {{ ($groupedPhotos->keys()->max() ?? 0) + 1 }};
            allGroups.forEach((groupCard, index) => {
                const sortableDiv = groupCard.querySelector('.sortable-group');
                const titleSpan = groupCard.querySelector('.bg-gray-800 span');
                sortableDiv.setAttribute('data-group', newGroupNum);
                titleSpan.textContent = `New Group ${newGroupNum}`;
                newGroupNum++;
            });
            currentGroupIndex = newGroupNum;
        }

        window.removePhoto = function(btn, id) {
            const itemDiv = btn.parentElement; // The photo container
            const container = itemDiv.parentElement; // The group container (or staging area)
            
            itemDiv.remove();
            
            const index = allFiles.findIndex(f => f.id === id);
            if (index > -1) allFiles.splice(index, 1);

            if (container && !container.id.includes('staging-area')) {
                updateCount(container);
            }
        };

        function initSortable(el) {
            new Sortable(el, {
                group: { name: 'photos', pull: true, put: true },
                animation: 150,
                onAdd: function (evt) {
                    updateCount(evt.to);
                    if (evt.to.children.length > 3) {
                        alert("⚠️ Max 3 photos per group!");
                        evt.from.appendChild(evt.item); 
                        updateCount(evt.to);
                    }
                },
                onRemove: function (evt) { updateCount(evt.from); }
            });
        }

        function updateCount(el) {
            const card = el.closest('.bg-white');
            const countSpan = card.querySelector('.counter-span');
            if(countSpan) {
                const count = el.querySelectorAll('.photo-item, .existing-photo-item').length;
                
                countSpan.innerText = count + '/3';
                
                // Toggle green color if full
                if(count >= 3) {
                    countSpan.classList.add('bg-green-500');
                    countSpan.classList.remove('bg-gray-600');
                } else {
                    countSpan.classList.remove('bg-green-500');
                    countSpan.classList.add('bg-gray-600');
                }
            }
        }

        const stagingArea = document.getElementById('staging-area');
        if(stagingArea) {
            new Sortable(stagingArea, {
                group: { name: 'photos', pull: true, put: true },
                animation: 150,
                filter: '.static-add-btn',
                onMove: function (evt) { return evt.related.className.indexOf('static-add-btn') === -1; }
            });
        }

        const saveBtn = document.getElementById('saveBtn');
        if (saveBtn) {
            saveBtn.addEventListener('click', function() {
                const btn = this;
                const dateInput = document.getElementById('batchDateInput');
                if (!dateInput || !dateInput.value) { alert("⚠️ Date Taken is required!"); dateInput.focus(); return; }
                const itemsInGroups = document.querySelectorAll('#dynamic-groups-container .photo-item');
                if (itemsInGroups.length === 0) { alert('Please add photos to groups first!'); return; }
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
                const formData = new FormData();
                let hasData = false;
                formData.append('date_taken', dateInput.value);
                document.querySelectorAll('.sortable-group').forEach(groupDiv => {
                    const groupNum = groupDiv.getAttribute('data-group');
                    const items = groupDiv.querySelectorAll('.photo-item');
                    if(items.length > 0) {
                        items.forEach(item => {
                            const id = parseInt(item.getAttribute('data-id'));
                            const fileObj = allFiles.find(f => f.id === id);
                            if (fileObj) {
                                formData.append(`photos[${groupNum}][]`, fileObj.file);
                                hasData = true;
                            }
                        });
                    }
                });
                if (!hasData) { alert("System Error: No files found."); btn.disabled = false; return; }
                formData.append('_token', '{{ csrf_token() }}');
                fetch("{{ route('photos.upload', $inspection->id) }}", {
                    method: 'POST', body: formData, headers: { 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(res => res.json())
                .then(data => {
                    if(data.success) window.location.reload();
                    else { alert('Error: ' + (data.message || 'Unknown')); btn.disabled = false; btn.innerHTML = 'Save New Photos'; }
                })
                .catch(err => { console.error(err); alert('Failed.'); btn.disabled = false; btn.innerHTML = 'Save New Photos'; });
            });
        }

        @if($inspection->status !== 'approved' && $groupedPhotos->count() > 0)
        const existingPhotoGroups = document.querySelectorAll('.sortable-existing-photos');
        existingPhotoGroups.forEach(group => {
            new Sortable(group, {
                group: 'existing-photos', // Allow dragging between groups
                animation: 150,
                handle: '.existing-photo-item',
                ghostClass: 'bg-blue-100',
                
                onAdd: function (evt) {
                    updateCount(evt.to);
                    savePhotoPositions();
                },
                
                onRemove: function (evt) {
                    updateCount(evt.from);
                    savePhotoPositions();
                },

                onEnd: function(evt) {
                    updateCount(evt.to);
                    savePhotoPositions();
                }
            });
        });

        function savePhotoPositions() {
            const groups = document.querySelectorAll('.sortable-existing-photos');
            const photoData = [];
            groups.forEach(group => {
                const groupNumber = parseInt(group.getAttribute('data-group'));
                const photos = group.querySelectorAll('.existing-photo-item');
                photos.forEach((photo, index) => {
                    const photoId = parseInt(photo.getAttribute('data-photo-id'));
                    photoData.push({
                        id: photoId,
                        photo_group: groupNumber,
                        group_position: index + 1
                    });
                });
            });
            fetch("{{ route('photos.update-positions', $inspection) }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ photos: photoData })
            })
            .then(res => res.json())
            .then(data => {
                if(data.success) {
                    const notification = document.createElement('div');
                    notification.className = 'fixed top-4 right-4 bg-green-500 text-white px-6 py-3 rounded shadow-lg z-50';
                    notification.innerHTML = '<i class="fas fa-check mr-2"></i>Photos reordered successfully!';
                    document.body.appendChild(notification);
                    setTimeout(() => {
                        notification.remove();
                        window.location.reload();
                    }, 1500);
                }
            })
            .catch(err => {
                console.error(err);
                alert('Failed to save new positions. Please try again.');
            });
        }
        @endif

        window.openReplaceModal = function(photoId, photoNumber) {
            document.getElementById('replacePhotoId').value = photoId;
            document.getElementById('replacePhotoNumber').textContent = photoNumber;
            document.getElementById('replacePhotoModal').classList.remove('hidden');
            document.getElementById('replacePreview').classList.add('hidden');
        };

        window.closeReplaceModal = function() {
            document.getElementById('replacePhotoModal').classList.add('hidden');
            document.getElementById('replacePhotoForm').reset();
            document.getElementById('replacePreview').classList.add('hidden');
        };

        const replacePhotoInput = document.getElementById('replacePhotoInput');
        if (replacePhotoInput) {
            replacePhotoInput.addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        document.getElementById('replacePreviewImg').src = e.target.result;
                        document.getElementById('replacePreview').classList.remove('hidden');
                    };
                    reader.readAsDataURL(file);
                }
            });
        }

        const replacePhotoForm = document.getElementById('replacePhotoForm');
        if (replacePhotoForm) {
            replacePhotoForm.addEventListener('submit', function(e) {
                e.preventDefault();
                const photoId = document.getElementById('replacePhotoId').value;
                const formData = new FormData(this);
                const submitBtn = this.querySelector('button[type="submit"]');
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Replacing...';
                
                fetch(`/photos/${photoId}/replace`, {
                    method: 'POST',
                    body: formData,
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success || data.message) { window.location.reload(); }
                })
                .catch(err => {
                    console.error(err);
                    alert('Failed to replace photo. Please try again.');
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = '<i class="fas fa-sync-alt mr-2"></i>Replace';
                });
            });
        }

        // Add 'position' parameter
        window.uploadDirectlyToGroup = function(input, groupNumber, position = null) {
            if (!input.files || input.files.length === 0) return;

            const file = input.files[0];
            const formData = new FormData();
            
            formData.append(`photos[${groupNumber}][]`, file);
            
            // Add the specific position to the request
            if(position) {
                formData.append('group_position', position);
            }
            
            const today = new Date().toISOString().split('T')[0];
            formData.append('date_taken', today);
            formData.append('_token', '{{ csrf_token() }}');

            // Optional: Show loading state on the clicked box
            const parentDiv = input.closest('div');
            const originalContent = parentDiv.innerHTML;
            parentDiv.innerHTML = '<i class="fas fa-spinner fa-spin text-3xl text-blue-500"></i><span class="mt-2 font-bold text-blue-500">Uploading...</span>';
            parentDiv.classList.remove('cursor-pointer');

            fetch("{{ route('photos.upload', $inspection->id) }}", {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(res => res.json())
            .then(data => {
                if(data.success) {
                    window.location.reload();
                } else {
                    alert('Error: ' + (data.message || 'Unknown error'));
                    parentDiv.innerHTML = originalContent; // Revert on error
                    parentDiv.classList.add('cursor-pointer');
                }
            })
            .catch(err => {
                console.error(err);
                alert('Upload failed.');
                parentDiv.innerHTML = originalContent;
                parentDiv.classList.add('cursor-pointer');
            });
        };
    });
</script>
@endpush