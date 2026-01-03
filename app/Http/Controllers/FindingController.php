<?php

namespace App\Http\Controllers;

use App\Models\Finding;
use Illuminate\Http\Request;

class FindingController extends Controller
{
    public function index(Request $request)
    {
        $query = Finding::query();
        
        // Search by description
        if ($request->filled('search')) {
            $query->where('description', 'like', '%' . $request->search . '%');
        }
        
        // Filter by category
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }
        
        $findings = $query->latest()->paginate(15)->withQueryString();
        return view('findings.index', compact('findings'));
    }

    public function create()
    {
        return view('findings.create');
    }

    public function store(Request $request)
    {
        // We added 'is_active' => 'boolean' to the list below
        $validated = $request->validate([
            'description' => 'required|string',
            'category' => 'required|in:internal,external',
            'is_active' => 'boolean', 
        ]);

        // Default to true (Active) if not specified
        if (!isset($validated['is_active'])) {
            $validated['is_active'] = true;
        }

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
        // 1. Remove the dd() so the code can finish running.

        // 2. Update Validation to allow any category string (since you use 'General')
        $validated = $request->validate([
            'description' => 'required|string',
            'category' => 'required|string', // Changed from strict list to just 'string'
            'is_active' => 'boolean',
        ]);

        // 3. Force update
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

    public function downloadCsvTemplate()
    {
        $filename = 'findings_template.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function() {
            $file = fopen('php://output', 'w');
            
            // Header row
            fputcsv($file, ['Description', 'Category']);
            
            // Sample data rows
            fputcsv($file, ['Corrosion detected on vessel wall', 'internal']);
            fputcsv($file, ['External coating degradation observed', 'external']);
            fputcsv($file, ['Pipe wall thinning due to erosion', 'internal']);
            
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function importCsv(Request $request)
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:2048',
        ]);

        try {
            $file = $request->file('csv_file');
            $handle = fopen($file->getRealPath(), 'r');
            
            // Skip header row
            $header = fgetcsv($handle);
            
            $imported = 0;
            $errors = [];
            $row = 1;
            
            while (($data = fgetcsv($handle)) !== false) {
                $row++;
                
                if (count($data) < 2) {
                    $errors[] = "Row {$row}: Invalid data format";
                    continue;
                }
                
                $description = trim($data[0]);
                $category = trim(strtolower($data[1]));
                
                // Validate data
                if (empty($description)) {
                    $errors[] = "Row {$row}: Description is required";
                    continue;
                }
                
                if (!in_array($category, ['internal', 'external'])) {
                    $errors[] = "Row {$row}: Category must be 'internal' or 'external'";
                    continue;
                }
                
                // Create finding
                Finding::create([
                    'description' => $description,
                    'category' => $category,
                ]);
                
                $imported++;
            }
            
            fclose($handle);
            
            if ($imported > 0) {
                $message = "{$imported} finding(s) imported successfully";
                if (count($errors) > 0) {
                    $message .= ". " . count($errors) . " row(s) had errors.";
                }
                return redirect()->route('findings.index')->with('success', $message);
            } else {
                return redirect()->route('findings.index')->with('error', 'No findings imported. ' . implode(' ', $errors));
            }
            
        } catch (\Exception $e) {
            return redirect()->route('findings.index')->with('error', 'Import failed: ' . $e->getMessage());
        }
    }
}
