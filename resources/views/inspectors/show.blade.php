@extends('layouts.app')

@section('title', 'Inspector Details')

@section('content')
<div class="max-w-4xl mx-auto">

    <a href="{{ route('inspectors.index') }}"
       class="text-blue-600 hover:underline mb-4 inline-block">
        ← Back to Inspectors
    </a>

    <div class="bg-white shadow rounded p-6">

        <h1 class="text-2xl font-bold mb-2">{{ $inspector->name }}</h1>
        <p class="text-gray-600 mb-4">{{ $inspector->email }}</p>

        @if(Auth::user()->isManager())
            <div class="mb-6">
                <a href="{{ route('inspections.create', $inspector) }}"
                class="inline-flex items-center px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">
                    <i class="fas fa-plus mr-2"></i>
                    Create Inspection
                </a>
            </div>
        @endif


        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

            <div>
                <h3 class="font-semibold mb-2">Inspector Info</h3>

                <p><strong>Qualification:</strong>
                    {{ $inspector->qualification ?? 'Not specified' }}
                </p>

                <p><strong>Joined:</strong>
                    {{ $inspector->created_at->format('d M Y') }}
                </p>
            </div>

            <div>
                <h3 class="font-semibold mb-2">Statistics</h3>

                <p>
                    <strong>Total Inspections:</strong>
                    {{ $inspector->inspectionsAsInspector->count() }}
                </p>

                <p>
                    <strong>Approved:</strong>
                    {{ $inspector->inspectionsAsInspector->where('status','approved')->count() }}
                </p>

                <p>
                    <strong>Rejected:</strong>
                    {{ $inspector->inspectionsAsInspector->where('status','rejected')->count() }}
                </p>

            </div>

        </div>

    </div>

</div>
@endsection
