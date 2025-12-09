<?php

namespace App\Http\Controllers;

use App\Models\Finding;
use Illuminate\Http\Request;

class FindingController extends Controller
{
    public function index()
    {
        $findings = Finding::latest()->get();
        return view('findings.index', compact('findings'));
    }

    public function create()
    {
        return view('findings.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:findings',
            'description' => 'required|string',
            'severity' => 'nullable|in:low,medium,high,critical',
        ]);

        Finding::create($validated);

        return redirect()->route('findings.index')
            ->with('success', 'Finding created successfully');
    }

    public function show(Finding $finding)
    {
        return view('findings.show', compact('finding'));
    }

    public function edit(Finding $finding)
    {
        return view('findings.edit', compact('finding'));
    }

    public function update(Request $request, Finding $finding)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:findings,code,' . $finding->id,
            'description' => 'required|string',
            'severity' => 'nullable|in:low,medium,high,critical',
        ]);

        $finding->update($validated);

        return redirect()->route('findings.index')
            ->with('success', 'Finding updated successfully');
    }

    public function destroy(Finding $finding)
    {
        // Check if finding is used in any photo reports
        if ($finding->photoReports()->count() > 0) {
            return redirect()->route('findings.index')
                ->with('error', 'Cannot delete finding that is currently used in ' . $finding->photoReports()->count() . ' photo report(s)');
        }
        
        $finding->delete();

        return redirect()->route('findings.index')
            ->with('success', 'Finding deleted successfully');
    }
}
