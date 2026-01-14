@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-8">
    <div class="max-w-6xl mx-auto">
        <!-- Success Message -->
        @if(session('success'))
        <div class="bg-green-50 border-l-4 border-green-400 p-4 mb-6">
            <div class="flex">
                <div class="flex-shrink-0">
                    <i class="fas fa-check-circle text-green-400"></i>
                </div>
                <div class="ml-3">
                    <p class="text-sm text-green-700">
                        {{ session('success') }}
                    </p>
                </div>
            </div>
        </div>
        @endif

        <!-- Header -->
        <div class="flex justify-between items-center mb-6">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Report Preview</h1>
                <p class="text-gray-600 mt-1">Review and edit before generating final report</p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('photos.index', $inspection) }}" 
                   class="px-4 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Photos
                </a>
                <form action="{{ route('inspections.generate', $inspection) }}" method="GET" class="inline">
                    <button type="submit" 
                            class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                        <i class="fas fa-file-word mr-2"></i>Generate DOCX
                    </button>
                </form>
            </div>
        </div>

        <!-- Inspection Details -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-xl font-bold text-gray-900">Inspection Details</h2>
                <span class="bg-blue-100 text-blue-800 text-sm font-semibold px-3 py-1 rounded-full">
                    {{ $groupedPhotos->count() }} Photo Groups
                </span>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="text-sm font-semibold text-gray-700">Report Number:</label>
                    <p class="text-gray-900">{{ $inspection->report_no }}</p>
                </div>
                <div>
                    <label class="text-sm font-semibold text-gray-700">Report Date:</label>
                    <p class="text-gray-900">{{ $inspection->report_date ? $inspection->report_date->format('d M Y') : 'N/A' }}</p>
                </div>
                <div>
                    <label class="text-sm font-semibold text-gray-700">Due Date:</label>
                    <p class="text-gray-900">{{ $inspection->due_date ? $inspection->due_date->format('d M Y') : 'N/A' }}</p>
                </div>
                <div>
                    <label class="text-sm font-semibold text-gray-700">Equipment:</label>
                    <p class="text-gray-900">{{ $inspection->equipment->name ?? 'N/A' }}</p>
                </div>
                <div>
                    <label class="text-sm font-semibold text-gray-700">Plant:</label>
                    <p class="text-gray-900">{{ $inspection->equipment->plant->name ?? 'N/A' }}</p>
                </div>
                <div>
                    <label class="text-sm font-semibold text-gray-700">Inspector:</label>
                    <p class="text-gray-900">{{ $inspection->inspector->name ?? 'N/A' }}</p>
                </div>
                <div>
                    <label class="text-sm font-semibold text-gray-700">Manager:</label>
                    <p class="text-gray-900">{{ $inspection->manager->name ?? 'N/A' }}</p>
                </div>
                <div>
                    <label class="text-sm font-semibold text-gray-700">Status:</label>
                    <p class="text-gray-900">
                        <span class="px-2 py-1 rounded text-xs font-semibold
                            {{ $inspection->status === 'completed' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' }}">
                            {{ ucfirst($inspection->status ?? 'pending') }}
                        </span>
                    </p>
                </div>
            </div>
        </div>

        <!-- Front Page Summary -->
        <div class="bg-gradient-to-br from-blue-50 to-indigo-50 rounded-lg shadow-md p-6 mb-6 border-2 border-blue-200">
            <h2 class="text-xl font-bold text-gray-900 mb-4 flex items-center">
                <i class="fas fa-file-alt text-blue-600 mr-2"></i>Front Page Summary
            </h2>
            
            @php
                // Initialize arrays
                $externalItems = [];
                $internalItems = [];
                $seenKeys = [];

                foreach($groupedPhotos as $photos) {
                    foreach($photos as $photo) {
                        if($photo->photoReport) {
                            $fText = $photo->photoReport->custom_finding ?? ($photo->photoReport->finding->description ?? null);
                            $rText = $photo->photoReport->custom_recommendation ?? ($photo->photoReport->recommendation->description ?? null);
                            
                            // --- FIX IS HERE ---
                            // 1. Check if the specific report has a category (e.g. for custom findings)
                            // 2. If not, check the standard finding's category
                            // 3. Default to 'external'
                            $rawCategory = $photo->photoReport->category 
                                           ?? $photo->photoReport->finding->category 
                                           ?? 'external';
                            
                            $category = strtolower($rawCategory);
                            // -------------------

                            if($fText) {
                                // Create unique signature
                                $key = md5($fText . $rText . $category);
                                
                                if(!in_array($key, $seenKeys)) {
                                    $item = [
                                        'finding' => $fText,
                                        'recommendation' => $rText
                                    ];

                                    if($category === 'internal') {
                                        $internalItems[] = $item;
                                    } else {
                                        $externalItems[] = $item;
                                    }
                                    $seenKeys[] = $key;
                                }
                            }
                        }
                    }
                }
            @endphp
            
            <div class="mb-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-3 flex items-center">
                    <i class="fas fa-exclamation-triangle text-yellow-600 mr-2"></i>Findings
                </h3>
                
                {{-- 1. EXTERNAL FINDINGS --}}
                @if(count($externalItems) > 0)
                <div class="mb-4 bg-yellow-50 p-3 rounded">
                    <p class="font-bold text-gray-800 mb-2">1. External Findings:</p>
                    <ol class="list-none ml-4 space-y-1">
                        @foreach($externalItems as $index => $item)
                        <li class="text-gray-700">
                            <span class="font-semibold">1.{{ $index + 1 }}</span> {{ $item['finding'] }}
                        </li>
                        @endforeach
                    </ol>
                </div>
                @endif
                
                {{-- 2. INTERNAL FINDINGS --}}
                @if(count($internalItems) > 0)
                <div class="mb-4 bg-orange-50 p-3 rounded">
                    <p class="font-bold text-gray-800 mb-2">2. Internal Findings:</p>
                    <ol class="list-none ml-4 space-y-1">
                        @foreach($internalItems as $index => $item)
                        <li class="text-gray-700">
                            <span class="font-semibold">2.{{ $index + 1 }}</span> {{ $item['finding'] }}
                        </li>
                        @endforeach
                    </ol>
                </div>
                @endif
                
                @if(count($externalItems) === 0 && count($internalItems) === 0)
                <p class="text-gray-500 italic ml-4">No findings documented</p>
                @endif
            </div>
            
            <div>
                <h3 class="text-lg font-semibold text-gray-800 mb-3 flex items-center">
                    <i class="fas fa-lightbulb text-blue-600 mr-2"></i>Recommendations
                </h3>
                
                @if(count($externalItems) > 0 || count($internalItems) > 0)
                <div class="ml-4 space-y-1">
                    {{-- External Recommendations (1.x) --}}
                    @foreach($externalItems as $index => $item)
                        @php
                            // Clean the text to check if it is 'nil'
                            $recText = $item['recommendation'];
                            $isNil = empty($recText) || in_array(strtolower(trim($recText, " .")), ['nil', 'n/a', 'null']);
                        @endphp

                        @if(!$isNil)
                        <div class="text-gray-700">
                            <span class="font-semibold text-blue-800">1.{{ $index + 1 }}</span> {{ $recText }}
                        </div>
                        @endif
                    @endforeach

                    {{-- Internal Recommendations (2.x) --}}
                    @foreach($internalItems as $index => $item)
                        @php
                            $recText = $item['recommendation'];
                            $isNil = empty($recText) || in_array(strtolower(trim($recText, " .")), ['nil', 'n/a', 'null']);
                        @endphp

                        @if(!$isNil)
                        <div class="text-gray-700">
                            <span class="font-semibold text-blue-800">2.{{ $index + 1 }}</span> {{ $recText }}
                        </div>
                        @endif
                    @endforeach
                </div>
                @else
                <p class="text-gray-500 italic ml-4">No recommendations documented</p>
                @endif
            </div>
            
            <div class="mt-4 p-3 bg-blue-100 rounded-lg">
                <p class="text-sm text-blue-800">
                    <i class="fas fa-info-circle mr-1"></i>
                    This summary will appear on the front page of your generated DOCX report.
                </p>
            </div>
        </div>

        <!-- Form for editing -->
        <form action="{{ route('inspections.report.update', $inspection) }}" method="POST" id="reportForm">
            @csrf
            @method('PUT')

            <!-- Photo Groups -->
            @foreach($groupedPhotos as $groupNumber => $photos)
            <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                <h3 class="text-lg font-bold text-gray-900 mb-4">Photo Group {{ $groupNumber }}</h3>
                
                <!-- Photos Display -->
                <div class="grid grid-cols-3 gap-4 mb-6">
                    @foreach($photos as $photo)
                    <div class="text-center">
                        <img src="{{ asset('storage/' . $photo->path) }}" 
                             alt="Photo {{ $groupNumber }}.{{ $loop->iteration }}" 
                             class="w-full h-48 object-cover rounded-lg shadow-sm mb-2">
                        
                        {{-- FIX: Use loop iteration to force sequential numbering (3.1, 3.2, 3.3) --}}
                        <p class="text-sm font-semibold text-gray-700">
                            Photo {{ $groupNumber }}.{{ $loop->iteration }}
                        </p>
                        
                        <p class="text-xs text-gray-500">{{ $photo->description }}</p>
                    </div>
                    @endforeach
                    
                    @if($photos->count() < 3)
                        @for($i = $photos->count(); $i < 3; $i++)
                        <div class="text-center">
                            <div class="w-full h-48 bg-gray-100 rounded-lg flex items-center justify-center">
                                <span class="text-gray-400">No photo</span>
                            </div>
                        </div>
                        @endfor
                    @endif
                </div>

                <div class="mb-6">
                    <label class="block text-sm font-bold text-gray-900 mb-2">
                        <i class="fas fa-exclamation-triangle text-yellow-600 mr-2"></i>FINDINGS
                    </label>
                    <div class="space-y-3">
                        @foreach($photos as $photo)
                        @if($photo->photoReport && ($photo->photoReport->finding_id || $photo->photoReport->custom_finding))
                        <div class="border-l-4 border-yellow-600 pl-4 py-2 bg-yellow-50 rounded">
                            <div class="flex items-start gap-2">
                                {{-- FIX: Use loop iteration here too --}}
                                <span class="font-semibold text-gray-700">
                                    {{ $groupNumber }}.{{ $loop->iteration }}:
                                </span>
                                <textarea 
                                    name="findings[{{ $photo->id }}]" 
                                    rows="2"
                                    class="flex-1 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-yellow-500 focus:border-transparent"
                                >{{ $photo->photoReport->custom_finding ?? $photo->photoReport->finding->description ?? 'No finding documented' }}</textarea>
                            </div>
                        </div>
                        @endif
                        @endforeach
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-bold text-gray-900 mb-2">
                        <i class="fas fa-lightbulb text-blue-600 mr-2"></i>RECOMMENDATIONS
                    </label>
                    <div class="space-y-3">
                        @foreach($photos as $photo)
                        @if($photo->photoReport && ($photo->photoReport->recommendation_id || $photo->photoReport->custom_recommendation))
                        <div class="border-l-4 border-blue-600 pl-4 py-2 bg-blue-50 rounded">
                            <div class="flex items-start gap-2">
                                {{-- FIX: Use loop iteration here as well --}}
                                <span class="font-semibold text-gray-700">
                                    {{ $groupNumber }}.{{ $loop->iteration }}:
                                </span>
                                <textarea 
                                    name="recommendations[{{ $photo->id }}]" 
                                    rows="2"
                                    class="flex-1 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                >{{ $photo->photoReport->custom_recommendation ?? $photo->photoReport->recommendation->description ?? 'No recommendation documented' }}</textarea>
                            </div>
                        </div>
                        @endif
                        @endforeach
                    </div>
                </div>
            </div>
            @endforeach

            @if($groupedPhotos->isEmpty())
            <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 mb-6">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <i class="fas fa-exclamation-triangle text-yellow-400"></i>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm text-yellow-700">
                            No photos have been uploaded for this inspection yet.
                        </p>
                    </div>
                </div>
            </div>
            @endif

            <!-- Action Buttons -->
            <div class="flex justify-between items-center mt-6">
                <a href="{{ route('photos.index', $inspection) }}" 
                   class="px-6 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Photos
                </a>
            </div>
        </form>
    </div>
</div>

<script>
// Auto-resize textareas
document.addEventListener('DOMContentLoaded', function() {
    const textareas = document.querySelectorAll('textarea');
    textareas.forEach(textarea => {
        textarea.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = this.scrollHeight + 'px';
        });
        // Initial resize
        textarea.style.height = 'auto';
        textarea.style.height = textarea.scrollHeight + 'px';
    });
});
</script>
@endsection
