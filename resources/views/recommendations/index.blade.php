@extends('layouts.app')

@section('title', 'Recommendations Library')

@section('content')
<div class="mb-6 flex justify-between items-center">
    <h1 class="text-3xl font-bold text-gray-900">Recommendations Library</h1>
    
    {{-- MODIFIED: Allow Managers AND Admins to see these buttons --}}
    @if(Auth::user()->role !== 'inspector')
    <div class="flex gap-2">
        <a href="{{ route('recommendations.download-csv-template') }}" class="bg-green-600 text-white px-4 py-2 rounded-lg">
            <i class="fas fa-download mr-2"></i>Download Template
        </a>
        <button type="button" onclick="document.getElementById('csvImportModal').classList.remove('hidden')" class="bg-purple-600 text-white px-4 py-2 rounded-lg">
            <i class="fas fa-file-csv mr-2"></i>Import CSV
        </button>
        <a href="{{ route('recommendations.create') }}" class="bg-blue-600 text-white px-4 py-2 rounded-lg">
            <i class="fas fa-plus mr-2"></i>Add New Recommendation
        </a>
    </div>
    @endif
</div>

@if(session('success'))
<div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
    {{ session('success') }}
</div>
@endif

@if(session('error'))
<div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
    {{ session('error') }}
</div>
@endif

<div class="bg-white rounded-lg shadow-md p-4 mb-4">
    <form method="GET" action="{{ route('recommendations.index') }}" class="flex gap-3">
        <div class="flex-1">
            <input type="text" name="search" value="{{ request('search') }}" 
                   placeholder="Search recommendations by description..." 
                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
        </div>
        <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg">
            <i class="fas fa-search mr-2"></i>Search
        </button>
        @if(request('search'))
        <a href="{{ route('recommendations.index') }}" class="px-6 py-2 bg-gray-500 text-white rounded-lg">
            <i class="fas fa-times mr-2"></i>Clear
        </a>
        @endif
    </form>
</div>

<div class="bg-white rounded-lg shadow-md overflow-hidden">
    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Description</th>
                
                {{-- NEW COLUMN HEADER --}}
                <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Status</th>

                {{-- STRICT: Only Admins can see Action Header --}}
                @if(Auth::user()->role === 'admin')
                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
                @endif
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            @forelse($recommendations as $recommendation)
            <tr class="hover:bg-gray-50">
                <td class="px-6 py-4">
                    <div class="text-sm text-gray-900">{{ $recommendation->description }}</div>
                </td>

                {{-- NEW COLUMN: STATUS DROPDOWN --}}
                <td class="px-6 py-4 whitespace-nowrap text-center">
                    @if(Auth::user()->role !== 'inspector')
                        <form action="{{ route('recommendations.update', $recommendation) }}" method="POST">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="description" value="{{ $recommendation->description }}">

                            <select name="is_active" onchange="this.form.submit()" 
                                class="text-xs font-bold rounded-full px-3 py-1 border-0 cursor-pointer focus:ring-2 focus:ring-blue-500 {{ $recommendation->is_active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800' }}">
                                <option value="1" {{ $recommendation->is_active ? 'selected' : '' }}>Active</option>
                                <option value="0" {{ !$recommendation->is_active ? 'selected' : '' }}>Hidden</option>
                            </select>
                        </form>
                    @else
                        <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full {{ $recommendation->is_active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800' }}">
                            {{ $recommendation->is_active ? 'Active' : 'Hidden' }}
                        </span>
                    @endif
                </td>

                {{-- STRICT: Only Admins can see Edit/Delete buttons --}}
                @if(Auth::user()->role === 'admin')
                <td class="px-6 py-4 whitespace-nowrap text-right text-sm">
                    <a href="{{ route('recommendations.edit', $recommendation) }}" class="text-green-600 mr-3">
                        <i class="fas fa-edit"></i>
                    </a>
                    <form action="{{ route('recommendations.destroy', $recommendation) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-red-600">
                            <i class="fas fa-trash"></i>
                        </button>
                    </form>
                </td>
                @endif
            </tr>
            @empty
            <tr>
                <td colspan="{{ Auth::user()->role === 'admin' ? 3 : 2 }}" class="px-6 py-4 text-center text-gray-500">
                    <i class="fas fa-lightbulb text-4xl mb-2 text-gray-300"></i>
                    <p>No recommendations in the library yet.</p>
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">
    {{ $recommendations->links() }}
</div>

<div id="csvImportModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-semibold">Import Recommendations from CSV</h3>
            <button type="button" onclick="document.getElementById('csvImportModal').classList.add('hidden')" class="text-gray-500">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        
        <form action="{{ route('recommendations.import-csv') }}" method="POST" enctype="multipart/form-data">
            @csrf
            
            <div class="mb-4">
                <label class="block text-sm font-semibold text-gray-700 mb-2">CSV File *</label>
                <input type="file" name="csv_file" accept=".csv" class="w-full px-3 py-2 border border-gray-300 rounded-lg" required>
                <p class="text-xs text-gray-500 mt-1">Format: Description</p>
            </div>
            
            <div class="bg-blue-50 border border-blue-200 rounded p-3 mb-4">
                <p class="text-sm text-blue-800">
                    <i class="fas fa-info-circle mr-1"></i>
                    Download the template first to see the correct format.
                </p>
            </div>
            
            <div class="flex justify-end gap-2">
                <button type="button" onclick="document.getElementById('csvImportModal').classList.add('hidden')" class="px-4 py-2 bg-gray-500 text-white rounded-lg">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg">
                    <i class="fas fa-upload mr-2"></i>Import
                </button>
            </div>
        </form>
    </div>
</div>
@endsection