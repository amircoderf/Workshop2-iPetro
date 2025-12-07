<?php
// app/Http/Controllers/InspectionController.php
namespace App\Http\Controllers;

use App\Models\Inspection;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class InspectionController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $query = Inspection::with(['inspector', 'manager', 'equipment.plant']);
        
        if ($user->isManager()) {
            // Managers see inspections they created
            $query->where('manager_id', $user->id);
        } else {
            // Inspectors see inspections assigned to them
            $query->where('inspector_id', $user->id);
        }

        // Filter by status if provided
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter by assignment (for inspectors)
        if ($request->has('assigned') && $request->assigned === 'me' && $user->isInspector()) {
            $query->where('inspector_id', $user->id);
        }
        
        $inspections = $query->latest()->paginate(20);
        
        return view('inspections.index', compact('inspections'));
    }

    public function create()
    {
        $equipment = Equipment::with('plant')->get();
        $inspectors = User::where('role', 'inspector')->get();
        
        return view('inspections.create', compact('equipment', 'inspectors'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'equipment_id' => 'required|exists:equipment,id',
            'inspector_id' => 'required|exists:users,id',
            'report_date' => 'required|date',
            'due_date' => 'required|date|after:report_date',
        ]);

        // Generate report number
        $year = date('Y');
        $count = Inspection::whereYear('created_at', $year)->count() + 1;
        $reportNo = sprintf('PLANT1/VI/R-%03d/TA%d', $count, $year);

        $inspection = Inspection::create([
            'report_no' => $reportNo,
            'report_date' => $validated['report_date'],
            'due_date' => $validated['due_date'],
            'inspector_id' => $validated['inspector_id'],
            'manager_id' => Auth::id(),
            'equipment_id' => $validated['equipment_id'],
            'status' => 'pending',
        ]);

        return redirect()->route('inspections.show', $inspection)
            ->with('success', 'Inspection created successfully.');
    }

    public function show(Inspection $inspection)
    {
        $inspection->load(['inspector', 'manager', 'equipment.plant', 'photos.photoReport.finding', 'photos.photoReport.recommendation']);
        
        return view('inspections.show', compact('inspection'));
    }

    public function update(Request $request, Inspection $inspection)
    {
        $validated = $request->validate([
            'status' => 'nullable|in:draft,pending,reviewed,approved',
        ]);

        if (isset($validated['status'])) {
            $inspection->update(['status' => $validated['status']]);
            return back()->with('success', 'Inspection status updated successfully.');
        }

        return back();
    }

    public function destroy(Inspection $inspection)
    {
        $inspection->delete();
        
        return redirect()->route('inspections.index')
            ->with('success', 'Inspection deleted successfully.');
    }
}