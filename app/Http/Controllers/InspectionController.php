<?php
// app/Http/Controllers/InspectionController.php
namespace App\Http\Controllers;

use App\Models\Inspection;
use App\Models\Equipment;
use App\Models\Photo;
use App\Models\User;
use App\Models\RejectionReason;
use App\Models\Activity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\TemplateProcessor;
use ZipArchive;

class InspectionController extends Controller
{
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

        // Filter by Equipment Types (Multi-select)
        if ($request->filled('equipment_types')) {
            $types = is_array($request->equipment_types) ? $request->equipment_types : [$request->equipment_types];
            $query->whereHas('equipment', function($q) use ($types) {
                $q->whereIn('equipment_type', $types);
            });
        }

        // Filter by Plants (Multi-select)
        if ($request->filled('plants')) {
            $plants = is_array($request->plants) ? $request->plants : [$request->plants];
            $query->whereHas('equipment', function($q) use ($plants) {
                $q->whereIn('plant_id', $plants);
            });
        }

        // Filter by Inspectors (Multi-select)
        if ($request->filled('inspectors')) {
            $inspectorIds = is_array($request->inspectors) ? $request->inspectors : [$request->inspectors];
            $query->whereIn('inspector_id', $inspectorIds);
        }

        // Filter by Date Range
        if ($request->filled('date_from')) {
            $query->whereDate('report_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('report_date', '<=', $request->date_to);
        }

        // Filter by Status (Existing logic)
        if ($request->has('status') && in_array($request->status, ['draft', 'pending', 'approved', 'rejected'])) {
            $query->where('status', $request->status);
        }
        
        $inspections = $query->latest()->paginate(20)->withQueryString();

        // Get filter options
        $inspectors = User::where('role', 'inspector')->get();
        $plants = \App\Models\Plant::all();
        $equipmentTypes = Equipment::distinct()->pluck('equipment_type')->filter()->values();
        
        return view('inspections.index', compact('inspections', 'inspectors', 'plants', 'equipmentTypes'));
    }

    public function bulkDownload(Request $request)
    {
        $request->validate(['selected_inspections' => 'required|array']);

        $zipFileName = 'Approved_Reports_Batch_' . date('Ymd_His') . '.zip';
        $zip = new ZipArchive;
        $zipPath = storage_path('app/public/' . $zipFileName);

        if ($zip->open($zipPath, ZipArchive::CREATE) === TRUE) {
            
            // 1. Fetch Approved Inspections with all relationships needed for the report
            $inspections = Inspection::whereIn('id', $request->selected_inspections)
                            ->where('status', 'approved')
                            ->with([
                                'inspector',
                                'manager',
                                'equipment.plant',
                                // Eager load photos and their findings/recommendations
                                'photos' => function($query) { $query->orderBy('order'); },
                                'photos.photoReport.finding',
                                'photos.photoReport.recommendation'
                            ])
                            ->get();

            if($inspections->isEmpty()) {
                 return back()->with('error', 'No approved inspections selected.');
            }

            // 2. Loop through and generate DOCX for each
            foreach ($inspections as $inspection) {
                try {
                    // Generate the Word file path using our new helper
                    $docxPath = $this->generateWordReport($inspection);
                    
                    if (file_exists($docxPath)) {
                        // Clean filename for ZIP (e.g., PLANT1_VI_R-001.docx)
                        $cleanReportNo = preg_replace('/[^A-Za-z0-9_\-]/', '_', $inspection->report_no);
                        $fileNameInZip = $cleanReportNo . '.docx';
                        
                        // Add to ZIP
                        $zip->addFile($docxPath, $fileNameInZip);
                    }
                } catch (\Exception $e) {
                    \Log::error("Failed to generate report for {$inspection->report_no}: " . $e->getMessage());
                    continue; // Skip this one if it fails, try the next
                }
            }
            
            $zip->close();
        }

        // Return the ZIP file
        return response()->download($zipPath)->deleteFileAfterSend(true);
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

    public function update(Request $request, Inspection $inspection)
    {
        // 1. Updated Validation to handle Array inputs and Custom Text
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

            // --- INSPECTOR WORKFLOW (Unchanged) ---
            if ($user->isInspector()) {
                if (($inspection->status === 'draft' || $inspection->status === 'rejected') && $newStatus === 'pending') {
                    $inspection->update([
                        'status' => $newStatus,
                        'rejection_reason' => null, // clear reason on resubmit
                    ]);
                    
                    // Clear the checkbox associations in the bridge table
                    $inspection->rejectionReasons()->detach();

                    // Log activity
                    Activity::create([
                        'action' => 'Submitted for Review',
                        'details' => "Inspection <strong>{$inspection->report_no}</strong> submitted for manager review",
                        'user_id' => Auth::id(),
                        'subject_id' => $inspection->id,
                    ]);
                    
                    // Create notification for manager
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
            
            // --- MANAGER WORKFLOW (Modified) ---
            elseif ($user->isManager()) {
                 if (
                      in_array($inspection->status, ['pending', 'rejected']) &&
                      in_array($newStatus, ['approved', 'rejected'])
                    ) {

                    // [MODIFIED] If rejecting
                    if ($newStatus === 'rejected') {
                        
                        // A. Get Inputs
                        $selectedReasonIds = $request->input('rejection_reason_ids', []);
                        $customReasonText = $request->input('custom_rejection_reason');
                        $saveCustom = $request->boolean('save_custom_reason');

                        // B. Validation Check (Must have at least one reason)
                        if (empty($selectedReasonIds) && empty($customReasonText)) {
                            return back()->with('error', 'Please select a reason or type a custom one.');
                        }

                        // C. Handle "Save Custom Reason" Logic
                        if (!empty($customReasonText) && $saveCustom) {
                            // Create or find existing reason
                            $newReason = RejectionReason::firstOrCreate(['reason' => $customReasonText]);
                            // Add the new ID to our list of IDs to sync
                            $selectedReasonIds[] = $newReason->id;
                        }

                        // D. Sync to Bridge Table (Saves the relationships)
                        $inspection->rejectionReasons()->sync($selectedReasonIds);

                        // E. Generate Readable String for Legacy Column & Logs
                        // Get names of checked reasons
                        $reasonTexts = RejectionReason::whereIn('id', $selectedReasonIds)->pluck('reason')->toArray();

                        // If custom text exists but wasn't saved to DB (one-time note), add it manually
                        if (!empty($customReasonText) && !$saveCustom) {
                            $reasonTexts[] = $customReasonText;
                        }

                        $finalReasonString = implode('; ', $reasonTexts);

                        // F. Update Inspection
                        $inspection->update([
                            'status' => 'rejected',
                            'rejection_reason' => $finalReasonString,
                        ]);
                        
                        // Log activity for rejection
                        Activity::create([
                            'action' => 'Rejected Report',
                            'details' => "Inspection <strong>{$inspection->report_no}</strong> was rejected by you",
                            'user_id' => Auth::id(),
                            'subject_id' => $inspection->id,
                        ]);
                        
                        // Log activity for inspector notification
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

                        // Clean up bridge table
                        $inspection->rejectionReasons()->detach();

                        // Log activity for approval
                        Activity::create([
                            'action' => 'Approved Report',
                            'details' => "Inspection <strong>{$inspection->report_no}</strong> was approved by you",
                            'user_id' => Auth::id(),
                            'subject_id' => $inspection->id,
                        ]);
                        
                        // Log activity for inspector notification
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

                // Optional: Revert Logic
                elseif (in_array($inspection->status, ['rejected', 'approved']) && $newStatus === 'pending') {
                    $inspection->update([
                        'status' => $newStatus,
                        'rejection_reason' => null,
                    ]);
                    // Clear bridge table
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

    // =========================================================================
    // HELPER METHODS FOR REPORT GENERATION
    // =========================================================================

    private function generateWordReport(Inspection $inspection)
    {
        // 1. Get Template
        $templatePath = resource_path('templates/inspection_template_corrected.docx');
        if (!file_exists($templatePath)) {
            throw new \Exception('Template file not found.');
        }

        // 2. Create Temp Copy
        $tempDir = storage_path('app/temp');
        if (!is_dir($tempDir)) mkdir($tempDir, 0755, true);
        
        $tempPath = $tempDir . '/temp_report_' . uniqid() . '.docx';
        copy($templatePath, $tempPath);
        
        $template = new TemplateProcessor($tempPath);

        // 3. Fill Data
        $this->fillTemplate($template, $inspection);

        // 4. Save and return path
        $template->saveAs($tempPath);
        return $tempPath;
    }

    private function fillTemplate(TemplateProcessor $template, Inspection $inspection)
    {
        // A. Basic Info
        $template->setValues([
            'report_no' => $inspection->report_no,
            'report_date' => $inspection->report_date->format('d M Y'),
            'equipment_tag' => $inspection->equipment->tag_no,
            'equipment_description' => $inspection->equipment->equipment_type,
            'equipment_dosh_reg' => $inspection->equipment->dosh_reg_no,
            'plant_name' => $inspection->equipment->plant->name ?? 'N/A',
            'inspector_name' => $inspection->inspector->name,
        ]);

        // B. Summaries (Front Page)
        $this->fillSummaries($template, $inspection);

        // C. Photos and Findings
        $this->fillPhotos($template, $inspection);
    }

    private function fillSummaries(TemplateProcessor $template, Inspection $inspection)
    {
        $externalFindings = [];
        $internalFindings = [];
        $recommendations = [];
        
        $groupedPhotos = Photo::getGroupedPhotos($inspection->id);
        
        foreach ($groupedPhotos as $photos) {
            foreach ($photos as $photo) {
                if ($photo->photoReport) {
                    $findingText = $this->formatFinding($photo);
                    $category = $photo->photoReport->finding ? $photo->photoReport->finding->category : null;
                    
                    if ($findingText !== 'No finding documented') {
                        if ($category === 'external') $externalFindings[] = $findingText;
                        elseif ($category === 'internal') $internalFindings[] = $findingText;
                    }
                    
                    $recommendationText = $this->formatRecommendation($photo);
                    if ($recommendationText !== 'No recommendation documented') {
                        $recommendations[] = $recommendationText;
                    }
                }
            }
        }

        // Format Strings for Template
        $extStr = '';
        foreach ($externalFindings as $i => $f) $extStr .= "1." . ($i + 1) . " " . $f . "\n";
        
        $intStr = '';
        foreach ($internalFindings as $i => $f) $intStr .= "2." . ($i + 1) . " " . $f . "\n";
        
        $recStr = '';
        foreach (array_unique($recommendations) as $i => $r) $recStr .= ($i + 1) . ". " . $r . "\n";

        $template->setValue('external_findings', $extStr);
        $template->setValue('internal_findings', $intStr);
        $template->setValue('front_page_recommendations', $recStr);
    }

    private function fillPhotos(TemplateProcessor $template, Inspection $inspection)
    {
        $groupedPhotos = Photo::getGroupedPhotos($inspection->id);
        $rowData = [];
        
        foreach ($groupedPhotos as $groupNumber => $photos) {
            $row = [
                'group_number' => $groupNumber,
                'photo_label' => 'Photo ' . $groupNumber,
            ];
            
            $findings = [];
            $recommendations = [];
            
            foreach ($photos as $photo) {
                $pos = $photo->group_position;
                $row["photo{$pos}_number"] = $photo->photo_number;
                $row["photo{$pos}_path"] = $photo->path ? storage_path('app/public/' . $photo->path) : null;
                
                $findings[] = $photo->photo_number . ': ' . $this->formatFinding($photo);
                $recommendations[] = $photo->photo_number . ': ' . $this->formatRecommendation($photo);
            }
            
            // Fill missing slots if row has less than 3 photos
            for ($i = 1; $i <= 3; $i++) {
                if (!isset($row["photo{$i}_number"])) {
                    $row["photo{$i}_number"] = '';
                    $row["photo{$i}_path"] = null;
                }
            }
            
            $row['findings'] = implode("\n\n", $findings);
            $row['recommendations'] = implode("\n\n", $recommendations);
            $rowData[] = $row;
        }

        $template->cloneRow('row', count($rowData));

        foreach ($rowData as $index => $row) {
            $rowNum = $index + 1;
            $template->setValue("photo_label#{$rowNum}", $row['photo_label']);
            $template->setValue("findings#{$rowNum}", $row['findings']);
            $template->setValue("recommendations#{$rowNum}", $row['recommendations']);
            
            for ($i = 1; $i <= 3; $i++) {
                $template->setValue("photo{$i}_number#{$rowNum}", $row["photo{$i}_number"]);
                if ($row["photo{$i}_path"] && file_exists($row["photo{$i}_path"])) {
                    $template->setImageValue("photo{$i}_image#{$rowNum}", [
                        'path' => $row["photo{$i}_path"],
                        'width' => 180, 'height' => 135, 'ratio' => true,
                    ]);
                } else {
                    $template->setValue("photo{$i}_image#{$rowNum}", $row["photo{$i}_number"] ? 'No Image' : '');
                }
            }
            $template->setValue("row#{$rowNum}", "");
        }
    }

    private function formatFinding($photo)
    {
        if (!$photo->photoReport) return 'No finding documented';
        if ($photo->photoReport->finding) return $photo->photoReport->finding->description;
        if ($photo->photoReport->custom_finding) return $photo->photoReport->custom_finding;
        return 'No finding documented';
    }

    private function formatRecommendation($photo)
    {
        if (!$photo->photoReport) return 'No recommendation documented';
        if ($photo->photoReport->recommendation) return $photo->photoReport->recommendation->description;
        if ($photo->photoReport->custom_recommendation) return $photo->photoReport->custom_recommendation;
        return 'No recommendation documented';
    }


}