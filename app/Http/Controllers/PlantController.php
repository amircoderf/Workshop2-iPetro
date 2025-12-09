<?php

namespace App\Http\Controllers;

use App\Models\Plant;
use Illuminate\Http\Request;

class PlantController extends Controller
{
    public function index()
    {
        $plants = Plant::withCount('equipment')->latest()->get();
        return view('plants.index', compact('plants'));
    }

    public function create()
    {
        return view('plants.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'location' => 'nullable|string|max:255',
            'address' => 'nullable|string',
            'description' => 'nullable|string',
        ]);

        Plant::create($validated);

        return redirect()->route('plants.index')
            ->with('success', 'Plant created successfully');
    }

    public function show(Plant $plant)
    {
        $plant->load('equipment');
        return view('plants.show', compact('plant'));
    }

    public function edit(Plant $plant)
    {
        return view('plants.edit', compact('plant'));
    }

    public function update(Request $request, Plant $plant)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'location' => 'nullable|string|max:255',
            'address' => 'nullable|string',
            'description' => 'nullable|string',
        ]);

        $plant->update($validated);

        return redirect()->route('plants.index')
            ->with('success', 'Plant updated successfully');
    }

    public function destroy(Plant $plant)
    {
        if ($plant->equipment()->count() > 0) {
            return redirect()->route('plants.index')
                ->with('error', 'Cannot delete plant with associated equipment');
        }

        $plant->delete();

        return redirect()->route('plants.index')
            ->with('success', 'Plant deleted successfully');
    }
}
