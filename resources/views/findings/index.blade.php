@extends('layouts.app')

@section('title', 'Finding Library')

@section('content')
<div class="mb-6 flex justify-between items-center">
    <h1 class="text-3xl font-bold text-gray-900">Finding Library</h1>
    @if(Auth::user()->isManager())
    <a href="{{ route('findings.create') }}" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
        <i class="fas fa-plus mr-2"></i>Add New Finding
    </a>
    @endif
</div>

<div class="bg-white rounded-lg shadow-md overflow-hidden">
    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Code</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Description</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Severity</th>
                @if(Auth::user()->isManager())
                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
                @endif
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            @forelse($findings as $finding)
            <tr class="hover:bg-gray-50">
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="text-sm font-mono font-semibold text-gray-900">{{ $finding->code }}</span>
                </td>
                <td class="px-6 py-4">
                    <div class="text-sm text-gray-900">{{ $finding->description }}</div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    @if($finding->severity)
                    <span class="px-2 py-1 text-xs font-semibold rounded-full
                        @if($finding->severity === 'critical') bg-red-100 text-red-800
                        @elseif($finding->severity === 'high') bg-orange-100 text-orange-800
                        @elseif($finding->severity === 'medium') bg-yellow-100 text-yellow-800
                        @else bg-green-100 text-green-800
                        @endif">
                        {{ ucfirst($finding->severity) }}
                    </span>
                    @else
                    <span class="text-gray-400">-</span>
                    @endif
                </td>
                @if(Auth::user()->isManager())
                <td class="px-6 py-4 whitespace-nowrap text-right text-sm">
                    <a href="{{ route('findings.edit', $finding) }}" class="text-green-600 hover:text-green-900 mr-3">
                        <i class="fas fa-edit"></i>
                    </a>
                    <form action="{{ route('findings.destroy', $finding) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure?');">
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
                <td colspan="{{ Auth::user()->isManager() ? 4 : 3 }}" class="px-6 py-4 text-center text-gray-500">
                    <i class="fas fa-search text-4xl mb-2 text-gray-300"></i>
                    <p>No findings in the library yet.</p>
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
