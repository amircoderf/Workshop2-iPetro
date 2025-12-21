@extends('layouts.app')

@section('title', 'Inspectors')

@section('content')
<div class="max-w-6xl mx-auto">

    <h1 class="text-2xl font-bold mb-6">Inspectors</h1>

    <div class="bg-white shadow rounded overflow-hidden">
        <table class="w-full">
            <thead class="bg-gray-100">
                <tr>
                    <th class="px-4 py-3 text-left">Name</th>
                    <th class="px-4 py-3 text-left">Email</th>
                    <th class="px-4 py-3 text-left">Qualification</th>
                    <th class="px-4 py-3 text-left">Inspections</th>
                    <th class="px-4 py-3 text-right">Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach($inspectors as $inspector)
                <tr class="border-t">
                    <td class="px-4 py-3">{{ $inspector->name }}</td>
                    <td class="px-4 py-3">{{ $inspector->email }}</td>
                    <td class="px-4 py-3">
                        {{ $inspector->qualification ?? '—' }}
                    </td>
                    <td class="px-4 py-3">
                        @php
                            $unfinished = $inspector->inspectionsAsInspector->where('status', 'draft')->count();
                            $pending = $inspector->inspectionsAsInspector->where('status', 'pending')->count();
                            $approved = $inspector->inspectionsAsInspector->where('status', 'approved')->count();
                            $rejected = $inspector->inspectionsAsInspector->where('status', 'rejected')->count();
                        @endphp

                        <span class="px-2 py-1 rounded text-xs bg-gray-100 text-gray-800">Unfinished: {{ $unfinished }}</span>
                        <span class="px-2 py-1 rounded text-xs bg-yellow-100 text-yellow-800">Pending: {{ $pending }}</span>
                        <span class="px-2 py-1 rounded text-xs bg-green-100 text-green-800">Approved: {{ $approved }}</span>
                        <span class="px-2 py-1 rounded text-xs bg-red-100 text-red-800">Rejected: {{ $rejected }}</span>
                    </td>
                    <td class="px-4 py-3 text-right">
                        <a href="{{ route('inspectors.show', $inspector) }}"
                           class="text-blue-600 hover:underline">
                            View
                        </a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

</div>
@endsection
