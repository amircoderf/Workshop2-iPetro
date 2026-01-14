<?php

namespace App\Http\Controllers;

use App\Models\Finding;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FindingController extends Controller
{
    public function index(Request $request)
    {
        $query = Finding::query();
        
        // ROLE: Inspector only sees Active. Manager/Admin see everything.
        if (Auth::user()->role === 'inspector') {
            $query->where('is_active', true);
        }

        if ($request->filled('search')) {
            $query->where('description', 'like', '%' . $request->search . '%');
        }
        
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }
        
        $findings = $query->latest()->paginate(15)->withQueryString();
        return view('findings.index', compact('findings'));
    }

    public function update(Request $request, Finding $finding)
    {
        // ROLE: Only Managers and Admins can toggle.
        if (Auth::user()->role === 'inspector') { abort(403); }

        // Use direct save to ensure it actually hits the DB without validation traps
        $finding->is_active = $request->boolean('is_active');
        $finding->save();

        return redirect()->route('findings.index')->with('success', 'Status updated.');
    }

    public function destroy(Finding $finding)
    {
        // ROLE: ONLY Admin can delete.
        if (Auth::user()->role !== 'admin') {
            return redirect()->route('findings.index')->with('error', 'Only Admins can delete.');
        }

        if ($finding->photoReports()->count() > 0) {
            return redirect()->route('findings.index')->with('error', 'Finding is currently in use.');
        }
        
        $finding->delete();
        return redirect()->route('findings.index')->with('success', 'Deleted permanently.');
    }

    public function importCsv(Request $request)
    {
        // ONLY Manager/Admin can import
        if (Auth::user()->role === 'inspector') { abort(403); }

        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:2048',
        ]);

        try {
            $file = $request->file('csv_file');
            $handle = fopen($file->getRealPath(), 'r');
            fgetcsv($handle); // Skip header row
            
            $imported = 0;
            while (($data = fgetcsv($handle)) !== false) {
                if (count($data) < 2) continue;
                
                Finding::create([
                    'description' => trim($data[0]),
                    'category' => trim(strtolower($data[1])),
                    'is_active' => true,
                ]);
                $imported++;
            }
            fclose($handle);
            
            return redirect()->route('findings.index')->with('success', "{$imported} finding(s) imported.");
        } catch (\Exception $e) {
            return redirect()->route('findings.index')->with('error', 'Import failed: ' . $e->getMessage());
        }
    }

    public function downloadCsvTemplate()
    {
        $filename = 'findings_template.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function() {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Description', 'Category']);
            fputcsv($file, ['Sample Finding 1', 'internal']);
            fputcsv($file, ['Sample Finding 2', 'external']);
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'description' => 'required|string',
            'category' => 'required|string',
        ]);
        $data['is_active'] = true;
        Finding::create($data);
        return redirect()->route('findings.index')->with('success', 'Finding added.');
    }

    public function create() { return view('findings.create'); }
    public function edit(Finding $finding) { return view('findings.edit', compact('finding')); }
}