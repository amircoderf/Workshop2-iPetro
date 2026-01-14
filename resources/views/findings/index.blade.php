@extends('layouts.app')

@section('title', 'Finding Library')

@section('content')
<div class="mb-6 flex justify-between items-center">
    <h1 class="text-3xl font-bold text-gray-900">Finding Library</h1>
    
    {{-- Managers and Admins can see the management buttons --}}
    @if(Auth::user()->role !== 'inspector')
    <div class="flex gap-2">
        <a href="{{ route('findings.download-csv-template') }}" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition">
            <i class="fas fa-download mr-2"></i>Download Template
        </a>
        <button type="button" onclick="document.getElementById('csvImportModal').classList.remove('hidden')" class="bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700 transition">
            <i class="fas fa-file-csv mr-2"></i>Import CSV
        </button>
        <a href="{{ route('findings.create') }}" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">
            <i class="fas fa-plus mr-2"></i>Add New Finding
        </a>
    </div>
    @endif
</div>

{{-- Success/Error Alerts --}}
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

{{-- Search and Filter --}}
<div class="bg-white rounded-lg shadow-md p-4 mb-4 border border-gray-100">
    <form method="GET" action="{{ route('findings.index') }}" class="flex gap-3">
        <div class="flex-1">
            <input type="text" name="search" value="{{ request('search') }}" 
                   placeholder="Search findings by description..." 
                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
        </div>
        <div class="w-48">
            <select name="category" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                <option value="">All Categories</option>
                <option value="internal" {{ request('category') === 'internal' ? 'selected' : '' }}>Internal</option>
                <option value="external" {{ request('category') === 'external' ? 'selected' : '' }}>External</option>
            </select>
        </div>
        <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
            <i class="fas fa-search mr-2"></i>Search
        </button>
        @if(request('search') || request('category'))
        <a href="{{ route('findings.index') }}" class="px-6 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600">
            <i class="fas fa-times mr-2"></i>Clear
        </a>
        @endif
    </form>
</div>

{{-- Main Table --}}
<div class="bg-white rounded-lg shadow-md overflow-hidden border border-gray-200">
    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Description</th>
                <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Category</th>
                <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                @if(Auth::user()->role === 'admin')
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                @endif
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            @forelse($findings as $finding)
            <tr class="hover:bg-gray-50">
                <td class="px-6 py-4">
                    <div class="text-sm text-gray-900">{{ $finding->description }}</div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-center">
                    <span class="px-2 py-1 text-xs font-semibold rounded-full {{ $finding->category === 'internal' ? 'bg-blue-100 text-blue-800' : 'bg-purple-100 text-purple-800' }}">
                        {{ ucfirst($finding->category) }}
                    </span>
                </td>

                {{-- Status Dropdown logic for Manager/Admin --}}
                <td class="px-6 py-4 whitespace-nowrap text-center">
                    @if(Auth::user()->role !== 'inspector')
                        <form action="{{ route('findings.update', $finding) }}" method="POST">
                            @csrf
                            @method('PUT')
                            {{-- We need these hidden inputs so the validation doesn't bitch --}}
                            <input type="hidden" name="description" value="{{ $finding->description }}">
                            <input type="hidden" name="category" value="{{ $finding->category }}">

                            <select name="is_active" onchange="this.form.submit()" 
                                class="text-xs font-bold rounded-full px-3 py-1 border-0 cursor-pointer focus:ring-2 focus:ring-blue-500 transition {{ $finding->is_active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800' }}">
                                <option value="1" {{ $finding->is_active ? 'selected' : '' }}>Active</option>
                                <option value="0" {{ !$finding->is_active ? 'selected' : '' }}>Hidden</option>
                            </select>
                        </form>
                    @else
                        {{-- Inspector just sees static badge --}}
                        <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full {{ $finding->is_active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800' }}">
                            {{ $finding->is_active ? 'Active' : 'Hidden' }}
                        </span>
                    @endif
                </td>

                {{-- Admin-only Actions --}}
                @if(Auth::user()->role === 'admin')
                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                        <a href="{{ route('findings.edit', $finding) }}" class="text-indigo-600 hover:text-indigo-900 mr-3">
                            <i class="fas fa-edit"></i>
                        </a>
                        <form action="{{ route('findings.destroy', $finding) }}" method="POST" class="inline" onsubmit="return confirm('Delete this shit forever?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-red-600 hover:text-red-900">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </td>
                @endif
            </tr>
            @empty
            <tr>
                <td colspan="4" class="px-6 py-4 text-center text-gray-500">
                    No findings found.
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">
    {{ $findings->links() }}
</div>

{{-- CSV Import Modal --}}
<div id="csvImportModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="flex justify-between items-center mb-4 border-b pb-2">
            <h3 class="text-lg font-semibold">Import Findings</h3>
            <button type="button" onclick="document.getElementById('csvImportModal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <form action="{{ route('findings.import-csv') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="mb-4">
                <label class="block text-sm font-semibold text-gray-700 mb-2">Select CSV File</label>
                <input type="file" name="csv_file" accept=".csv" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm" required>
            </div>
            
            <div class="flex justify-end gap-2">
                <button type="button" onclick="document.getElementById('csvImportModal').classList.add('hidden')" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg text-sm">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-purple-600 text-white rounded-lg text-sm hover:bg-purple-700">Upload</button>
            </div>
        </form>
    </div>
</div>
@endsection