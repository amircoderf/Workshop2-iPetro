<?php
// app/Http/Controllers/InspectionController.php
namespace App\Http\Controllers;

use App\Models\Inspection;
use App\Models\Equipment;
use App\Models\User;
use App\Models\Activity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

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

        // Filter by status if provided (draft, pending, approved, rejected)
        if ($request->has('status')) {
            $validStatuses = ['draft', 'pending', 'approved', 'rejected'];
            if (in_array($request->status, $validStatuses)) {
                $query->where('status', $request->status);
            }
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

        // Get equipment with plant
        $equipment = Equipment::with('plant')->findOrFail($validated['equipment_id']);
        
        // Generate report number: PlantName/VI/Tag-No/TA-Year
        // Format: PLANT1/VI/R-001/TA2025
        $year = date('Y');
        
        // Get plant name and sanitize (remove spaces, convert to uppercase)
        $plantName = strtoupper(str_replace(' ', '', $equipment->plant->name));
        
        // Get equipment tag number
        $tagNo = $equipment->tag_no;
        
        // Generate report number
        $reportNo = sprintf('%s/VI/%s/TA%d', $plantName, $tagNo, $year);

        $inspection = Inspection::create([
            'report_no' => $reportNo,
            'report_date' => $validated['report_date'],
            'due_date' => $validated['due_date'],
            'inspector_id' => $validated['inspector_id'],
            'manager_id' => Auth::id(),
            'equipment_id' => $validated['equipment_id'],
            'status' => 'draft',
        ]);

        $activity = Activity::create([
            'action' => 'Created Inspection',
            'details' => 'Inspection ' . $reportNo . ' created for equipment ID ' . $equipment->id,
            'user_id' => Auth::id(),
            'subject_id' => $inspection->id,
        ]);

        return redirect()->route('inspections.show', $inspection)
            ->with('success', 'Inspection created successfully.');
    }

    public function show(Inspection $inspection)
    {
        $inspection->load(['inspector', 'manager', 'equipment.plant', 'equipment.photos', 'photos.photoReport.finding', 'photos.photoReport.recommendation']);
        
        return view('inspections.show', compact('inspection'));
    }

    public function update(Request $request, Inspection $inspection)
{
    $validated = $request->validate([
        'status' => 'nullable|in:draft,pending,approved,rejected',
        'rejection_reason' => 'required_if:status,rejected|nullable|string|max:1000',
    ]);

    if (isset($validated['status'])) {
        $user = Auth::user();
        $newStatus = $validated['status'];

        // Inspector workflow
        if ($user->isInspector()) {
            if (($inspection->status === 'draft' || $inspection->status === 'rejected') && $newStatus === 'pending') {
                $inspection->update([
                    'status' => $newStatus,
                    'rejection_reason' => null, // clear reason on resubmit
                ]);
                return back()->with('success', 'Inspection submitted for manager review.');
            } else {
                return back()->with('error', 'Invalid status change. You can only submit inspections for review.');
            }
        } 
        
        // Manager workflow
        elseif ($user->isManager()) {
             if (
                  in_array($inspection->status, ['pending', 'rejected']) &&
                  in_array($newStatus, ['approved', 'rejected'])
                ) {

                // If rejecting, save/update reason
                if ($newStatus === 'rejected') {
                    $inspection->update([
                    'status' => 'rejected',
                    'rejection_reason' => $validated['rejection_reason'] ?? $inspection->rejection_reason,
                    ]);
                    $message = 'Inspection rejected. Inspector can revise and resubmit.';
                } 
                // If approving (even from rejected)
                else {
                    $inspection->update([
                    'status' => 'approved',
                    'rejection_reason' => null, // clear old rejection reason
                ]);

                    $message = 'Inspection approved successfully.';
                }


                return back()->with('success', $message);
            }

            // Optional: allow other status changes (e.g., revert rejected -> pending and approved -> pending)
            elseif  ( in_array($inspection->status, ['rejected', 'approved']) &&
                    $newStatus === 'pending'
                    ) {
                $inspection->update([
                    'status' => $newStatus,
                    'rejection_reason' => null, // clear reason when resubmitted
                ]);
                return back()->with('success', 'Inspection resubmitted for review.');
            }
            else {
                return back()->with('error', 'Invalid status change for manager.');
            }
        }
    }

    return back();
}

    public function destroy(Inspection $inspection)
    {
        // Delete all associated photo files before deleting the inspection
        foreach ($inspection->photos as $photo) {
            Storage::disk('public')->delete($photo->path);
            Storage::disk('public')->delete(dirname($photo->path) . '/thumb_' . $photo->filename);
        }
        
        $inspection->delete();
        
        return redirect()->route('inspections.index')
            ->with('success', 'Inspection deleted successfully.');
    }

}