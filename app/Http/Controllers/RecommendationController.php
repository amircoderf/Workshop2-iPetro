<?php

namespace App\Http\Controllers;

use App\Models\Recommendation;
use Illuminate\Http\Request;

class RecommendationController extends Controller
{
    public function index(Request $request)
    {
        $query = Recommendation::query();
        
        // Search by description
        if ($request->filled('search')) {
            $query->where('description', 'like', '%' . $request->search . '%');
        }
        
        $recommendations = $query->latest()->paginate(15)->withQueryString();
        return view('recommendations.index', compact('recommendations'));
    }

    public function create()
    {
        return view('recommendations.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'description' => 'required|string',
            'is_active' => 'boolean', 
        ]);

        // Default to Active if missing
        if (!isset($validated['is_active'])) {
            $validated['is_active'] = true;
        }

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
            'description' => 'required|string',
            // If you have a category, keep it simple like this:
            // 'category' => 'nullable|string', 
            'is_active' => 'boolean', // <--- THIS IS THE KEY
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

    public function downloadCsvTemplate()
    {
        $filename = 'recommendations_template.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function() {
            $file = fopen('php://output', 'w');
            
            // Header row
            fputcsv($file, ['Description']);
            
            // Sample data rows
            fputcsv($file, ['Repair or replace corroded section within 6 months']);
            fputcsv($file, ['Apply protective coating to external surface']);
            fputcsv($file, ['Monitor thickness measurements every 3 months']);
            fputcsv($file, ['Conduct ultrasonic testing on affected area']);
            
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
                
                if (count($data) < 1 || empty(trim($data[0]))) {
                    $errors[] = "Row {$row}: Description is required";
                    continue;
                }
                
                $description = trim($data[0]);
                
                // Create recommendation
                Recommendation::create([
                    'description' => $description,
                ]);
                
                $imported++;
            }
            
            fclose($handle);
            
            if ($imported > 0) {
                $message = "{$imported} recommendation(s) imported successfully";
                if (count($errors) > 0) {
                    $message .= ". " . count($errors) . " row(s) had errors.";
                }
                return redirect()->route('recommendations.index')->with('success', $message);
            } else {
                return redirect()->route('recommendations.index')->with('error', 'No recommendations imported. ' . implode(' ', $errors));
            }
            
        } catch (\Exception $e) {
            return redirect()->route('recommendations.index')->with('error', 'Import failed: ' . $e->getMessage());
        }
    }
}
