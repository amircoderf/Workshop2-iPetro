<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\EquipmentPhoto;
use App\Models\Plant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EquipmentController extends Controller
{
    public function index(Request $request)
    {
        $query = Equipment::with('plant');

        // Filter by equipment type
        if ($request->filled('type')) {
            $query->where('equipment_type', $request->type);
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Search by tag, description, manufacturer, or serial number
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('tag_no', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('manufacturer', 'like', "%{$search}%")
                  ->orWhere('serial_number', 'like', "%{$search}%");
            });
        }

        $equipment = $query->latest()->get();
        
        // Get statistics
        $stats = [
            'total' => Equipment::count(),
            'active' => Equipment::where('status', 'active')->count(),
            'standby' => Equipment::where('status', 'standby')->count(),
            'out_of_service' => Equipment::where('status', 'out_of_service')->count(),
        ];

        return view('equipment.index', compact('equipment', 'stats'));
    }

    public function create()
    {
        $plants = Plant::orderBy('name')->get();
        return view('equipment.create', compact('plants'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'tag_no' => 'required|string|max:255|unique:equipment,tag_no',
            'description' => 'required|string',
            'equipment_type' => 'nullable|string|max:100',
            'manufacturer' => 'nullable|string|max:255',
            'serial_number' => 'nullable|string|max:100',
            'status' => 'required|in:active,standby,out_of_service',
            'dosh_reg_no' => 'required|string|max:255',
            'plant_id' => 'required|exists:plants,id',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg|max:5120',
        ]);

        $equipment = Equipment::create($validated);

        // Handle photo upload if provided
        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            $sanitizedTagNo = preg_replace('/[^a-zA-Z0-9_-]/', '_', $equipment->tag_no);
            $extension = $file->getClientOriginalExtension();
            $filename = $sanitizedTagNo . '_' . date('Ymd_His') . '.' . $extension;
            $path = $file->storeAs('equipment/' . $equipment->id, $filename, 'public');

            // Create thumbnail
            $img = \Intervention\Image\Laravel\Facades\Image::read($file);
            $img->scale(width: 400);
            Storage::disk('public')->put(
                'equipment/' . $equipment->id . '/thumb_' . $filename,
                $img->encode()
            );

            EquipmentPhoto::create([
                'equipment_id' => $equipment->id,
                'filename' => $filename,
                'path' => $path,
                'order' => 0,
            ]);
        }

        // If coming from Quick Add modal on plant page, redirect back to plant
        if ($request->has('from_plant_modal')) {
            return redirect()->route('plants.show', $equipment->plant_id)
                ->with('success', 'Equipment added successfully');
        }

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
            'tag_no' => 'required|string|max:255|unique:equipment,tag_no,' . $equipment->id,
            'description' => 'required|string',
            'equipment_type' => 'nullable|string|max:100',
            'manufacturer' => 'nullable|string|max:255',
            'serial_number' => 'nullable|string|max:100',
            'status' => 'required|in:active,standby,out_of_service',
            'dosh_reg_no' => 'required|string|max:255',
            'plant_id' => 'required|exists:plants,id',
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

        // Delete all equipment photos and their files
        foreach ($equipment->photos as $photo) {
            Storage::disk('public')->delete($photo->path);
            Storage::disk('public')->delete(str_replace('.', '_thumb.', $photo->path));
        }

        $equipment->delete();

        return redirect()->route('equipment.index')
            ->with('success', 'Equipment deleted successfully');
    }

    public function downloadTemplate(Plant $plant)
    {
        $filename = 'equipment_import_template.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function() {
            $file = fopen('php://output', 'w');
            // CSV Header
            fputcsv($file, ['tag_no', 'description', 'dosh_reg_no', 'equipment_type', 'manufacturer', 'serial_number', 'status']);
            // Example rows
            fputcsv($file, ['EQ-001', 'Heat Exchanger - Shell and Tube', 'DOSH-2024-001', 'Heat Exchanger', 'Alfa Laval', 'SN-12345', 'active']);
            fputcsv($file, ['EQ-002', 'Pressure Vessel - Horizontal', 'DOSH-2024-002', 'Pressure Vessel', 'Pressure Systems Inc', 'PSI-67890', 'active']);
            fputcsv($file, ['EQ-003', 'Storage Tank - Vertical', 'DOSH-2024-003', 'Storage Tank', 'Tank Masters', 'TM-11223', 'standby']);
            // Add instructions
            fputcsv($file, []);
            fputcsv($file, ['# Valid Equipment Types: Pressure Vessel, Heat Exchanger, Storage Tank, Boiler, Reactor, Column, Other']);
            fputcsv($file, ['# Valid Status: active, standby, out_of_service']);
            fputcsv($file, ['# Required columns: tag_no, description, dosh_reg_no']);
            fputcsv($file, ['# Optional columns: equipment_type, manufacturer, serial_number, status (defaults to active)']);
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function bulkImport(Request $request, Plant $plant)
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:2048',
        ]);

        $file = $request->file('csv_file');
        $path = $file->getRealPath();
        $data = array_map('str_getcsv', file($path));
        
        // Remove header row
        $header = array_shift($data);
        
        // Validate header
        if ($header !== ['tag_no', 'description', 'dosh_reg_no']) {
            return back()->with('error', 'Invalid CSV format. Expected columns: tag_no, description, dosh_reg_no');
        }

        $imported = 0;
        $errors = [];

        foreach ($data as $index => $row) {
            // Skip empty rows
            if (empty(array_filter($row))) {
                continue;
            }

            // Support both 3 and 7 column formats
            if (count($row) < 3) {
                $errors[] = "Row " . ($index + 2) . ": Invalid number of columns (minimum 3 required)";
                continue;
            }

            // Extract columns based on available data
            $tag_no = $row[0] ?? '';
            $description = $row[1] ?? '';
            $dosh_reg_no = $row[2] ?? '';
            $equipment_type = $row[3] ?? null;
            $manufacturer = $row[4] ?? null;
            $serial_number = $row[5] ?? null;
            $status = $row[6] ?? 'active';

            // Validate required fields
            if (empty($tag_no) || empty($description) || empty($dosh_reg_no)) {
                $errors[] = "Row " . ($index + 2) . ": Missing required fields (Tag No, Description, DOSH Reg No)";
                continue;
            }

            // Validate status
            if (!in_array($status, ['active', 'standby', 'out_of_service'])) {
                $status = 'active';
            }

            // Check for duplicate tag_no
            if (Equipment::where('tag_no', $tag_no)->exists()) {
                $errors[] = "Row " . ($index + 2) . ": Tag No '{$tag_no}' already exists";
                continue;
            }

            try {
                Equipment::create([
                    'tag_no' => $tag_no,
                    'description' => $description,
                    'dosh_reg_no' => $dosh_reg_no,
                    'equipment_type' => $equipment_type,
                    'manufacturer' => $manufacturer,
                    'serial_number' => $serial_number,
                    'status' => $status,
                    'plant_id' => $plant->id,
                ]);
                $imported++;
            } catch (\Exception $e) {
                $errors[] = "Row " . ($index + 2) . ": " . $e->getMessage();
            }
        }

        if ($imported > 0 && empty($errors)) {
            return back()->with('success', "Successfully imported {$imported} equipment.");
        } elseif ($imported > 0 && !empty($errors)) {
            $errorMessage = "Imported {$imported} equipment with some errors:\n" . implode("\n", array_slice($errors, 0, 5));
            if (count($errors) > 5) {
                $errorMessage .= "\n...and " . (count($errors) - 5) . " more errors.";
            }
            return back()->with('warning', $errorMessage);
        } else {
            $errorMessage = "Import failed:\n" . implode("\n", array_slice($errors, 0, 5));
            if (count($errors) > 5) {
                $errorMessage .= "\n...and " . (count($errors) - 5) . " more errors.";
            }
            return back()->with('error', $errorMessage);
        }
    }

    public function uploadPhoto(Request $request, Equipment $equipment)
    {
        $request->validate([
            'photo' => 'required|image|mimes:jpeg,png,jpg|max:5120',
        ]);

        // Delete existing photo if any (only one photo per equipment)
        $existingPhoto = $equipment->photos()->first();
        if ($existingPhoto) {
            Storage::disk('public')->delete($existingPhoto->path);
            Storage::disk('public')->delete(dirname($existingPhoto->path) . '/thumb_' . $existingPhoto->filename);
            $existingPhoto->delete();
        }

        $file = $request->file('photo');
        // Use equipment tag_no for filename (sanitize for filesystem)
        $sanitizedTagNo = preg_replace('/[^a-zA-Z0-9_-]/', '_', $equipment->tag_no);
        $extension = $file->getClientOriginalExtension();
        $filename = $sanitizedTagNo . '_' . date('Ymd_His') . '.' . $extension;
        $path = $file->storeAs('equipment/' . $equipment->id, $filename, 'public');

        // Create thumbnail
        $img = \Intervention\Image\Laravel\Facades\Image::read($file);
        $img->scale(width: 400);
        \Illuminate\Support\Facades\Storage::disk('public')->put(
            'equipment/' . $equipment->id . '/thumb_' . $filename,
            $img->encode()
        );

        EquipmentPhoto::create([
            'equipment_id' => $equipment->id,
            'filename' => $filename,
            'path' => $path,
            'order' => 0,
        ]);

        return back()->with('success', 'Photo uploaded successfully');
    }

    public function deletePhoto(EquipmentPhoto $photo)
    {
        \Illuminate\Support\Facades\Storage::disk('public')->delete($photo->path);
        \Illuminate\Support\Facades\Storage::disk('public')->delete(dirname($photo->path) . '/thumb_' . $photo->filename);
        
        $photo->delete();

        return back()->with('success', 'Photo removed successfully');
    }
}
