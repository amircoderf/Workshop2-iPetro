@extends('layouts.app')

@section('title', 'Manage Photos')

@section('content')
<div class="mb-6">
    <a href="javascript:history.back()" class="text-blue-600 hover:text-blue-800">
        <i class="fas fa-arrow-left mr-2"></i>Back
    </a>
</div>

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
            <i class="fas fa-exclamation-triangle mr-2"></i>Action Required: Some photos are missing findings/recommendations!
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
        
        <div class="border-4 border-{{ $statusColor }}-200 rounded-lg p-4 bg-{{ $statusColor }}-50 group-container">
            {{-- Header Section --}}
            <div class="flex justify-between items-center mb-4">
                {{-- Left Side: Title and Status --}}
                <div>
                    <h4 class="t    ext-lg font-bold text-{{ $statusColor }}-800">
                        <i class="fas fa-layer-group mr-2"></i>Photo Group {{ $groupNumber }}
                    </h4>
                    <span class="text-xs font-bold text-{{ $statusColor }}-600 uppercase tracking-wide">
                        <i class="fas fa-{{ $isGroupComplete ? 'check-circle' : 'times-circle' }}"></i> {{ $statusText }}
                    </span>
                </div>

                {{-- Right Side: Bulk Edit Button (NEW CODE) --}}
                @if($inspection->status !== 'approved')
                    @php
                        // Get all photo IDs in this group and join them with commas (e.g., "1,2,3")
                        $groupIds = $photos->pluck('id')->implode(',');
                    @endphp
                    
                    <a href="{{ route('photo-reports.bulk-edit', ['photo_ids' => $groupIds]) }}" 
                    class="bg-indigo-600 text-white px-4 py-2 rounded shadow hover:bg-indigo-700 transition text-sm font-bold flex items-center">
                        <i class="fas fa-pen-to-square mr-2"></i> Edit Group Findings
                    </a>
                @endif
            </div>
            {{-- Photos Grid --}}            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @foreach($photos as $photo)
                
                @php
                    $hasReport = $photo->photoReport && 
                                ($photo->photoReport->finding_id || !empty($photo->photoReport->custom_finding) || !empty($photo->photoReport->finding_text)) &&
                                ($photo->photoReport->recommendation_id || !empty($photo->photoReport->custom_recommendation) || !empty($photo->photoReport->recommendation_text));
                @endphp

                <div id="photo-{{ $photo->id }}" class="border border-gray-300 rounded-lg p-3 bg-white relative flex flex-col h-full {{ !$hasReport ? 'ring-2 ring-red-300' : '' }}">
                    
                    <div class="mb-2 flex justify-between">
                        <span class="font-semibold text-gray-700 text-sm">Photo {{ $photo->photo_number }}</span>
                        @if($inspection->status !== 'approved')
                        <form method="POST" action="{{ route('photos.destroy', $photo) }}" onsubmit="return confirm('Delete this photo?')" class="inline">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-red-400 hover:text-red-600 text-xs" title="Delete Photo">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                        @endif
                    </div>
                    
                    <a href="{{ asset('storage/' . $photo->path) }}" target="_blank" class="block mb-2">
                        <img src="{{ asset('storage/' . $photo->path) }}" alt="Photo" class="w-full h-40 object-cover rounded border">
                    </a>
                    
                    <div class="text-xs bg-gray-50 p-2 rounded flex-grow mb-3">
                        @if($hasReport)
                            <p class="mb-1"><strong class="text-blue-800">F:</strong> {{ Str::limit($photo->photoReport->finding_text ?? $photo->photoReport->custom_finding, 80) }}</p>
                            <p><strong class="text-green-800">R:</strong> {{ Str::limit($photo->photoReport->recommendation_text ?? $photo->photoReport->custom_recommendation, 80) }}</p>
                        @else
                            <div class="text-center py-2 text-red-500 font-bold bg-red-50 rounded">
                                <i class="fas fa-exclamation-circle"></i> Missing Data
                            </div>
                        @endif
                    </div>

                    @if($inspection->status !== 'approved')
                    <a href="{{ route('photo-reports.edit', $photo) }}" 
                       class="w-full block text-center bg-blue-600 text-white px-2 py-2 rounded text-xs hover:bg-blue-700 font-bold transition">
                        <i class="fas fa-edit mr-1"></i> Edit Findings
                    </a>
                    @endif
                </div>
                @endforeach
            </div>
        </div>
        @endforeach
    </div>

    <div class="mt-6 flex justify-end">
        @if(!$allGroupsValid)
             <button onclick="alert('You must add findings and recommendations to ALL photos before generating the report.')" class="bg-gray-400 text-white px-6 py-2 rounded cursor-not-allowed mr-2">
                <i class="fas fa-eye mr-2"></i>Preview (Incomplete)
            </button>
        @else
            <a href="{{ route('inspections.report.preview', $inspection) }}" class="bg-purple-600 text-white px-6 py-2 rounded hover:bg-purple-700 mr-2">
                <i class="fas fa-eye mr-2"></i>Preview
            </a>
            <a href="{{ route('inspections.generate', $inspection) }}" class="bg-green-600 text-white px-6 py-2 rounded hover:bg-green-700">
                <i class="fas fa-file-word mr-2"></i>Generate DOCX
            </a>
        @endif
    </div>
</div>
@else
<div class="bg-white rounded-lg shadow p-6 text-center text-gray-500 mt-6">
    <i class="fas fa-images text-4xl mb-4"></i>
    <p>No photos uploaded yet.</p>
</div>
@endif
@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.14.0/Sortable.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        let allFiles = []; 
        let uniqueIdCounter = 0;
        let currentGroupIndex = {{ ($groupedPhotos->keys()->max() ?? 0) + 1 }};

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
        };

        window.removePhoto = function(btn, id) {
            btn.parentElement.remove();
            const index = allFiles.findIndex(f => f.id === id);
            if (index > -1) allFiles.splice(index, 1);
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
                const count = el.querySelectorAll('.photo-item').length;
                countSpan.innerText = count + '/3';
                count === 3 ? countSpan.classList.add('bg-green-500') : countSpan.classList.remove('bg-green-500');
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

        // --- SAVE BUTTON ---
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
    });
</script>
@endpush