@extends('layouts.app')

@section('title', 'Create Inspection')

@section('content')
<div class="max-w-2xl mx-auto">
    <h1 class="text-3xl font-bold mb-6">Create New Inspection</h1>

    <div class="bg-white rounded-lg shadow p-6">
        <form method="POST" action="{{ route('inspections.store') }}">
            @csrf

            <div class="mb-4">
                <label class="block text-gray-700 font-bold mb-2">Equipment</label>
                <select name="equipment_id" required class="w-full border rounded px-3 py-2">
                    <option value="">Select Equipment</option>
                    @foreach($equipment as $equip)
                        <option value="{{ $equip->id }}">
                            {{ $equip->tag_no }} - {{ $equip->description }} ({{ $equip->plant->name }})
                        </option>
                    @endforeach
                </select>
                @error('equipment_id')
                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="mb-4">
                <label class="block text-gray-700 font-bold mb-2">Inspector</label>
                <select name="inspector_id" required class="w-full border rounded px-3 py-2">
                    <option value="">Select Inspector</option>
                    @foreach($inspectors as $inspector)
                        <option value="{{ $inspector->id }}">
                            {{ $inspector->name }}
                            @if($inspector->qualification)
                                - {{ $inspector->qualification }}
                            @endif
                        </option>
                    @endforeach
                </select>
                @error('inspector_id')
                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="mb-4">
                <label class="block text-gray-700 font-bold mb-2">Report Date</label>
                <input type="date" name="report_date" required value="{{ old('report_date', date('Y-m-d')) }}"
                    class="w-full border rounded px-3 py-2">
                @error('report_date')
                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="mb-6">
                <label class="block text-gray-700 font-bold mb-2">Due Date</label>
                <input type="date" name="due_date" required value="{{ old('due_date') }}"
                    class="w-full border rounded px-3 py-2">
                @error('due_date')
                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex justify-between">
                <a href="{{ route('inspections.index') }}" class="bg-gray-500 text-white px-4 py-2 rounded hover:bg-gray-600">
                    Cancel
                </a>
                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                    Create Inspection
                </button>
            </div>
        </form>
    </div>
</div>
@endsection