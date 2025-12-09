<?php

namespace App\Http\Controllers;

use App\Models\Recommendation;
use Illuminate\Http\Request;

class RecommendationController extends Controller
{
    public function index()
    {
        $recommendations = Recommendation::latest()->get();
        return view('recommendations.index', compact('recommendations'));
    }

    public function create()
    {
        return view('recommendations.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:recommendations',
            'description' => 'required|string',
            'priority' => 'nullable|in:low,medium,high',
        ]);

        Recommendation::create($validated);

        return redirect()->route('recommendations.index')
            ->with('success', 'Recommendation created successfully');
    }

    public function show(Recommendation $recommendation)
    {
        return view('recommendations.show', compact('recommendation'));
    }

    public function edit(Recommendation $recommendation)
    {
        return view('recommendations.edit', compact('recommendation'));
    }

    public function update(Request $request, Recommendation $recommendation)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:recommendations,code,' . $recommendation->id,
            'description' => 'required|string',
            'priority' => 'nullable|in:low,medium,high',
        ]);

        $recommendation->update($validated);

        return redirect()->route('recommendations.index')
            ->with('success', 'Recommendation updated successfully');
    }

    public function destroy(Recommendation $recommendation)
    {
        // Check if recommendation is used in any photo reports
        if ($recommendation->photoReports()->count() > 0) {
            return redirect()->route('recommendations.index')
                ->with('error', 'Cannot delete recommendation that is currently used in ' . $recommendation->photoReports()->count() . ' photo report(s)');
        }
        
        $recommendation->delete();

        return redirect()->route('recommendations.index')
            ->with('success', 'Recommendation deleted successfully');
    }
}
