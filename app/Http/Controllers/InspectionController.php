<?php

namespace App\Http\Controllers;

use App\Models\Inspection;
use App\Models\Equipment;
use App\Models\Photo;
use App\Models\User;
use App\Models\Plant;
use App\Models\RejectionReason;
use App\Models\Activity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Mail; // From Code 1
use Illuminate\Support\Str; // From Code 1
use PhpOffice\PhpWord\TemplateProcessor;
use ZipArchive; // From Code 2

class InspectionController extends Controller
{
    /**
     * Dashboard with advanced filtering (Logic from Code 2 for better array handling).
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $query = Inspection::with(['inspector', 'manager', 'equipment.plant']);
        
        // --- 1. Role Scope ---
        if ($user->isManager()) {
            $query->where('manager_id', $user->id);
        } else {
            $query->where('inspector_id', $user->id);
        }

        // --- 2. Filters ---
        
        // Search (Report No or Equipment Tag)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('report_no', 'like', "%{$search}%")
                  ->orWhereHas('equipment', function($q) use ($search) {
                      $q->where('tag_no', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                  });
            });
        }

        // Filter by Equipment Types (Multi-select support from Code 2)
        if ($request->filled('equipment_types')) {
            $types = is_array($request->equipment_types) 
                ? $request->equipment_types 
                : explode(',', $request->equipment_types);
            $types = array_filter($types); // Remove empty values
            if (!empty($types)) {
                $query->whereHas('equipment', function($q) use ($types) {
                    $q->whereIn('equipment_type', $types);
                });
            }
        }

        // Filter by Plants (Multi-select support from Code 2)
        if ($request->filled('plants')) {
            $plants = is_array($request->plants) 
                ? $request->plants 
                : explode(',', $request->plants);
            $plants = array_filter($plants); // Remove empty values
            if (!empty($plants)) {
                $query->whereHas('equipment', function($q) use ($plants) {
                    $q->whereIn('plant_id', $plants);
                });
            }
        }

        // Filter by Inspectors (Multi-select support from Code 2)
        if ($request->filled('inspectors')) {
            $inspectorIds = is_array($request->inspectors) 
                ? $request->inspectors 
                : explode(',', $request->inspectors);
            $inspectorIds = array_filter($inspectorIds); // Remove empty values
            if (!empty($inspectorIds)) {
                $query->whereIn('inspector_id', $inspectorIds);
            }
        }

        // Filter by Date Range
        if ($request->filled('date_from')) {
            $query->whereDate('report_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('report_date', '<=', $request->date_to);
        }

        // Filter by Status
        if ($request->has('status') && in_array($request->status, ['draft', 'pending', 'approved', 'rejected'])) {
            $query->where('status', $request->status);
        }
        
        $inspections = $query->latest()->paginate(20)->withQueryString();

        // Get filter options
        $inspectors = User::where('role', 'inspector')->get();
        $plants = Plant::all();
        $equipmentTypes = Equipment::distinct()->pluck('equipment_type')->filter()->values();
        
        return view('inspections.index', compact('inspections', 'inspectors', 'plants', 'equipmentTypes'));
    }

    /**
     * Create Page (Logic from Code 1 for Plant Dropdown flow).
     */
    public function create()
    {
        // Pass all plants to the view (Plant -> Equipment flow)
        $plants = Plant::all(); 
        $inspectors = User::where('role', 'inspector')->get();

        return view('inspections.create', compact('plants', 'inspectors'));
    }

    /**
     * AJAX Method for Dependent Dropdown (From Code 1).
     */
    public function getEquipmentByPlant(Plant $plant)
    {
        // Return equipment id and tag_no/name as JSON
        return response()->json($plant->equipment);
    }

    /**
     * Store Method (Logic from Code 2 - Includes Notification).
     */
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
        
        // Generate report number
        $year = date('Y');
        $plantName = strtoupper(str_replace(' ', '', $equipment->plant->name));
        $tagNo = $equipment->tag_no;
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

        Activity::create([
            'action' => 'Created Inspection',
            'details' => 'Inspection ' . $reportNo . ' created for equipment ' . $equipment->tag_no,
            'user_id' => Auth::id(),
            'subject_id' => $inspection->id,
        ]);
        
        // Create notification for inspector
        Activity::create([
            'action' => 'New Inspection',
            'details' => "You have been assigned to inspection <strong>{$reportNo}</strong> for equipment {$equipment->tag_no}",
            'user_id' => $validated['inspector_id'],
            'subject_id' => $inspection->id,
        ]);

        return redirect()->route('inspections.show', $inspection)
            ->with('success', 'Inspection created successfully.');
    }

    public function show(Inspection $inspection)
    {
        $inspection->load(['inspector', 'manager', 'equipment.plant', 'equipment.photos', 'photos.photoReport.finding', 'photos.photoReport.recommendation']);
        $rejectionReasons = RejectionReason::all();
        return view('inspections.show', compact('inspection', 'rejectionReasons'));
    }

    /**
     * Update/Workflow Logic (From Code 2 - Handles Approval/Rejection).
     */
    public function update(Request $request, Inspection $inspection)
    {
        $validated = $request->validate([
            'status' => 'nullable|in:draft,pending,approved,rejected',
            'rejection_reason_ids' => 'nullable|array',
            'rejection_reason_ids.*' => 'exists:rejection_reasons,id',
            'custom_rejection_reason' => 'nullable|string|max:1000',
            'save_custom_reason' => 'nullable|boolean',
        ]);

        if (isset($validated['status'])) {
            $user = Auth::user();
            $newStatus = $validated['status'];

            // --- INSPECTOR WORKFLOW ---
            if ($user->isInspector()) {
                if (($inspection->status === 'draft' || $inspection->status === 'rejected') && $newStatus === 'pending') {
                    $inspection->update([
                        'status' => $newStatus,
                        'rejection_reason' => null,
                    ]);
                    
                    $inspection->rejectionReasons()->detach();

                    Activity::create([
                        'action' => 'Submitted for Review',
                        'details' => "Inspection <strong>{$inspection->report_no}</strong> submitted for manager review",
                        'user_id' => Auth::id(),
                        'subject_id' => $inspection->id,
                    ]);
                    
                    Activity::create([
                        'action' => 'New Submitted Report',
                        'details' => "Inspector {$user->name} submitted inspection <strong>{$inspection->report_no}</strong> for your review",
                        'user_id' => $inspection->manager_id,
                        'subject_id' => $inspection->id,
                    ]);
                    
                    return back()->with('success', 'Inspection submitted for manager review.');
                } else {
                    return back()->with('error', 'Invalid status change. You can only submit inspections for review.');
                }
            } 
            
            // --- MANAGER WORKFLOW ---
            elseif ($user->isManager()) {
                 if (in_array($inspection->status, ['pending', 'rejected']) && in_array($newStatus, ['approved', 'rejected'])) {

                    // If rejecting
                    if ($newStatus === 'rejected') {
                        
                        $selectedReasonIds = $request->input('rejection_reason_ids', []);
                        $customReasonText = $request->input('custom_rejection_reason');
                        $saveCustom = $request->boolean('save_custom_reason');

                        if (empty($selectedReasonIds) && empty($customReasonText)) {
                            return back()->with('error', 'Please select a reason or type a custom one.');
                        }

                        if (!empty($customReasonText) && $saveCustom) {
                            $newReason = RejectionReason::firstOrCreate(['reason' => $customReasonText]);
                            $selectedReasonIds[] = $newReason->id;
                        }

                        $inspection->rejectionReasons()->sync($selectedReasonIds);

                        $reasonTexts = RejectionReason::whereIn('id', $selectedReasonIds)->pluck('reason')->toArray();

                        if (!empty($customReasonText) && !$saveCustom) {
                            $reasonTexts[] = $customReasonText;
                        }

                        $finalReasonString = implode('; ', $reasonTexts);

                        $inspection->update([
                            'status' => 'rejected',
                            'rejection_reason' => $finalReasonString,
                        ]);
                        
                        Activity::create([
                            'action' => 'Rejected Report',
                            'details' => "Inspection <strong>{$inspection->report_no}</strong> was rejected by you",
                            'user_id' => Auth::id(),
                            'subject_id' => $inspection->id,
                        ]);
                        
                        Activity::create([
                            'action' => 'Report Rejected',
                            'details' => "Your inspection <strong>{$inspection->report_no}</strong> was rejected. Reason: {$finalReasonString}",
                            'user_id' => $inspection->inspector_id,
                            'subject_id' => $inspection->id,
                        ]);
                        
                        $message = 'Inspection rejected. Inspector can revise and resubmit.';
                    } 
                    
                    // If approving
                    else {
                        $inspection->update([
                            'status' => 'approved',
                            'rejection_reason' => null,
                        ]);

                        $inspection->rejectionReasons()->detach();

                        Activity::create([
                            'action' => 'Approved Report',
                            'details' => "Inspection <strong>{$inspection->report_no}</strong> was approved by you",
                            'user_id' => Auth::id(),
                            'subject_id' => $inspection->id,
                        ]);
                        
                        Activity::create([
                            'action' => 'Report Approved',
                            'details' => "Your inspection <strong>{$inspection->report_no}</strong> was approved",
                            'user_id' => $inspection->inspector_id,
                            'subject_id' => $inspection->id,
                        ]);

                        $message = 'Inspection approved successfully.';
                    }

                    return back()->with('success', $message);
                }

                // Revert Logic
                elseif (in_array($inspection->status, ['rejected', 'approved']) && $newStatus === 'pending') {
                    $inspection->update([
                        'status' => $newStatus,
                        'rejection_reason' => null,
                    ]);
                    $inspection->rejectionReasons()->detach();
                    
                    return back()->with('success', 'Inspection resubmitted for review.');
                }
                else {
                    return back()->with('error', 'Invalid status change for manager.');
                }
            }
        }

        return back();
    }

    /**
     * Delete Method (From Code 2).
     */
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

    /**
     * Send Email Method (From Code 1).
     */
    public function sendEmailToInspector(Inspection $inspection)
    {
        $inspector = $inspection->inspector;

        if (!$inspector || !$inspector->email) {
            return back()->with('error', 'Error: Inspector email address is missing in the database.');
        }

        try {
            $docxPath = $this->generateWordReport($inspection);
            $fileName = "Inspection_Report_" . Str::slug($inspection->report_no) . ".docx";

            Mail::send('emails.inspection_notification', ['inspection' => $inspection], function($message) use ($inspector, $docxPath, $fileName) {
                $message->to($inspector->email)
                        ->subject("Inspection Report for Review: " . $fileName)
                        ->attach($docxPath, [
                            'as' => $fileName,
                            'mime' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                        ]);
            });

            if (file_exists($docxPath)) {
                unlink($docxPath);
            }

            return back()->with('success', 'The inspection report has been successfully sent to ' . $inspector->email);

        } catch (\Exception $e) {
            \Log::error("Mail Dispatch Error: " . $e->getMessage());
            return back()->with('error', 'Mail Server Error: Unable to connect to the SMTP server. Please check your network configuration.');
        }
    }

    /**
     * Single Download Method (From Code 1).
     */
    public function download(Inspection $inspection)
    {
        try {
            $docxPath = $this->generateWordReport($inspection);
            $fileName = "Report_" . Str::slug($inspection->report_no) . ".docx";
            return response()->download($docxPath, $fileName)->deleteFileAfterSend(true);
        } catch (\Exception $e) {
            return back()->with('error', 'Download failed: ' . $e->getMessage());
        }
    }

    /**
     * Bulk Download ZIP Method (From Code 2).
     */
    public function bulkDownload(Request $request)
    {
        $request->validate(['selected_inspections' => 'required|array']);

        $zipFileName = 'Approved_Reports_Batch_' . date('Ymd_His') . '.zip';
        $zip = new ZipArchive;
        $zipPath = storage_path('app/public/' . $zipFileName);

        if ($zip->open($zipPath, ZipArchive::CREATE) === TRUE) {
            
            $inspections = Inspection::whereIn('id', $request->selected_inspections)
                            ->where('status', 'approved')
                            ->with([
                                'inspector', 'manager', 'equipment.plant',
                                'photos' => function($query) { $query->orderBy('order'); },
                                'photos.photoReport.finding',
                                'photos.photoReport.recommendation'
                            ])
                            ->get();

            if($inspections->isEmpty()) {
                 return back()->with('error', 'No approved inspections selected.');
            }

            foreach ($inspections as $inspection) {
                try {
                    $docxPath = $this->generateWordReport($inspection);
                    
                    if (file_exists($docxPath)) {
                        $cleanReportNo = preg_replace('/[^A-Za-z0-9_\-]/', '_', $inspection->report_no);
                        $fileNameInZip = $cleanReportNo . '.docx';
                        $zip->addFile($docxPath, $fileNameInZip);
                    }
                } catch (\Exception $e) {
                    \Log::error("Failed to generate report for {$inspection->report_no}: " . $e->getMessage());
                    continue; 
                }
            }
            
            $zip->close();
        }

        return response()->download($zipPath)->deleteFileAfterSend(true);
    }

    // =========================================================================
    // HELPER METHODS FOR REPORT GENERATION
    // =========================================================================

    private function generateWordReport(Inspection $inspection)
    {
        $templatePath = resource_path('templates/inspection_template_corrected.docx');
        if (!file_exists($templatePath)) throw new \Exception('Template file missing.');

        $tempDir = storage_path('app/temp');
        if (!is_dir($tempDir)) mkdir($tempDir, 0755, true);
        
        $tempPath = $tempDir . '/report_' . uniqid() . '.docx';
        copy($templatePath, $tempPath);
        
        $template = new TemplateProcessor($tempPath);

        // Fill basic data
        $template->setValues([
            'report_no' => $inspection->report_no,
            'report_date' => $inspection->report_date->format('d M Y'),
            'equipment_tag' => $inspection->equipment->tag_no,
            'equipment_description' => $inspection->equipment->equipment_type,
            'equipment_dosh_reg' => $inspection->equipment->dosh_reg_no,
            'plant_name' => $inspection->equipment->plant->name ?? 'N/A',
            'inspector_name' => $inspection->inspector->name,
        ]);

        $this->fillSummaries($template, $inspection);
        $this->fillPhotos($template, $inspection);

        $template->saveAs($tempPath);
        return $tempPath;
    }

    private function fillSummaries(TemplateProcessor $template, Inspection $inspection)
    {
        $ext = []; $int = []; $recs = [];
        
        // Eager load everything to avoid N+1 death
        $inspection->load('photos.photoReport.finding', 'photos.photoReport.recommendation');

        foreach ($inspection->photos as $photo) {
            if ($photo->photoReport) {
                $f = $this->formatFinding($photo);
                $r = $this->formatRecommendation($photo);
                
                $cat = optional($photo->photoReport->finding)->category;
                if ($f !== 'No finding documented') {
                    if ($cat === 'external') $ext[] = $f;
                    elseif ($cat === 'internal') $int[] = $f;
                }
                
                if ($r !== 'No recommendation documented') $recs[] = $r;
            }
        }

        $template->setValue('external_findings', collect($ext)->map(fn($f, $i) => "1." . ($i+1) . " $f")->implode("\n"));
        $template->setValue('internal_findings', collect($int)->map(fn($f, $i) => "2." . ($i+1) . " $f")->implode("\n"));
        $template->setValue('front_page_recommendations', collect($recs)->unique()->map(fn($r, $i) => ($i+1) . ". $r")->implode("\n"));
    }

    /**
     * Using Code 1's implementation because it includes the ABSOLUTE PATH fix
     * which is critical for image rendering in PHPWord.
     */
    private function fillPhotos(TemplateProcessor $template, Inspection $inspection)
    {
        // Use the relationship directly instead of the static helper for better control
        $grouped = $inspection->photos->groupBy('group_id');
        
        $template->cloneRow('row', $grouped->count());

        foreach ($grouped->values() as $index => $photos) {
            $rowNum = $index + 1;
            $template->setValue("photo_label#$rowNum", "Photo Group " . ($index + 1));
            
            $findings = [];
            $recommendations = [];

            foreach ($photos as $photo) {
                $pos = $photo->group_position ?? 1; // 1, 2, or 3
                
                $template->setValue("photo{$pos}_number#$rowNum", $photo->photo_number);
                
                // --- THE FIX FROM CODE 1: ABSOLUTE FILE SYSTEM PATH ---
                // We need the physical path on the server, not a URL
                $imagePath = storage_path('app/public/' . $photo->path);

                if (file_exists($imagePath)) {
                    $template->setImageValue("photo{$pos}_image#$rowNum", [
                        'path'   => $imagePath,
                        'width'  => 180,
                        'height' => 135,
                        'ratio'  => true
                    ]);
                } else {
                    $template->setValue("photo{$pos}_image#$rowNum", 'Image Missing');
                }

                $findings[] = $photo->photo_number . ": " . $this->formatFinding($photo);
                $recommendations[] = $photo->photo_number . ": " . $this->formatRecommendation($photo);
            }

            $template->setValue("findings#$rowNum", implode("\n\n", $findings));
            $template->setValue("recommendations#$rowNum", implode("\n\n", $recommendations));
            
            $template->setValue("row#$rowNum", ""); 
        }
    }

    private function formatFinding($photo) {
        return $photo->photoReport?->finding?->description ?? $photo->photoReport?->custom_finding ?? 'No finding documented';
    }

    private function formatRecommendation($photo) {
        return $photo->photoReport?->recommendation?->description ?? $photo->photoReport?->custom_recommendation ?? 'No recommendation documented';
    }
}