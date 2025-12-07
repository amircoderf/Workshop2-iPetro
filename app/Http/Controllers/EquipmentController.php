<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\Plant;
use Illuminate\Http\Request;

class EquipmentController extends Controller
{
    public function index()
    {
        $equipment = Equipment::with('plant')->latest()->get();
        return view('equipment.index', compact('equipment'));
    }

    public function create()
    {
        $plants = Plant::orderBy('name')->get();
        return view('equipment.create', compact('plants'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'plant_id' => 'required|exists:plants,id',
            'type' => 'nullable|string|max:255',
            'serial_number' => 'nullable|string|max:255',
            'description' => 'nullable|string',
        ]);

        Equipment::create($validated);

        return redirect()->route('equipment.index')
            ->with('success', 'Equipment created successfully');
    }

    public function show(Equipment $equipment)
    {
        $equipment->load(['plant', 'inspections']);
        return view('equipment.show', compact('equipment'));
    }

    public function edit(Equipment $equipment)
    {
        $plants = Plant::orderBy('name')->get();
        return view('equipment.edit', compact('equipment', 'plants'));
    }

    public function update(Request $request, Equipment $equipment)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'plant_id' => 'required|exists:plants,id',
            'type' => 'nullable|string|max:255',
            'serial_number' => 'nullable|string|max:255',
            'description' => 'nullable|string',
        ]);

        $equipment->update($validated);

        return redirect()->route('equipment.index')
            ->with('success', 'Equipment updated successfully');
    }

    public function destroy(Equipment $equipment)
    {
        if ($equipment->inspections()->count() > 0) {
            return redirect()->route('equipment.index')
                ->with('error', 'Cannot delete equipment with associated inspections');
        }

        $equipment->delete();

        return redirect()->route('equipment.index')
            ->with('success', 'Equipment deleted successfully');
    }
}
