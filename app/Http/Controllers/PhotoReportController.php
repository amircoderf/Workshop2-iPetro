<?php

namespace App\Http\Controllers;

use Illuminate\Support\Str;
use App\Models\Photo;
use App\Models\PhotoReport;
use App\Models\Finding;
use App\Models\Activity; // Imported for history logging
use App\Models\Recommendation;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

class PhotoReportController extends Controller
{
    /**
     * Show the form for editing a SINGLE photo report.
     */
    public function edit(Photo $photo)
    {
        // Check if inspection is approved
        if ($photo->inspection->status === 'approved') {
            return redirect()->route('photos.index', $photo->inspection)
                ->with('error', 'Cannot edit reports for approved inspections. Manager must revert to pending first.');
        }

        $findings = Finding::where('is_active', true)->get();
        $recommendations = Recommendation::where('is_active', true)->get();
        
        $photo->load('photoReport'); 
        $photoReport = $photo->photoReport;
        
        return view('photo-reports.edit', compact('photo', 'findings', 'recommendations', 'photoReport'));
    }

    /**
     * Update a SINGLE photo report (STRICT MODE)
     */
    public function update(Request $request, Photo $photo)
    {
        if ($photo->inspection->status === 'approved') {
            return back()->with('error', 'Cannot edit reports for approved inspections.');
        }

        // 1. STRICT VALIDATION
        $validator = \Validator::make($request->all(), [
            'caption' => 'nullable|string|max:255',
            'finding_id' => 'nullable', 
            'custom_finding' => 'nullable|string',
            'recommendation_id' => 'nullable', 
            'custom_recommendation' => 'nullable|string',
            'category' => 'nullable|in:external,internal',
        ]);

        // Custom "Complex" Validation Logic
        $validator->after(function ($validator) use ($request) {
            // Check Finding
            $fID = $request->finding_id;
            $fText = $request->custom_finding;
            
            // Fail if: (No Standard ID selected OR "Custom" selected) AND (No Custom Text typed)
            if ((!$fID || $fID === 'custom') && empty($fText)) {
                $validator->errors()->add('finding_id', 'Finding is missing! Select a standard finding or type a custom one.');
            }

            // Check Recommendation
            $rID = $request->recommendation_id;
            $rText = $request->custom_recommendation;

            if ((!$rID || $rID === 'custom') && empty($rText)) {
                $validator->errors()->add('recommendation_id', 'Recommendation is missing! Select a standard recommendation or type a custom one.');
            }
        });

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput(); 
        }

        // 2. SAVE LOGIC (If validation passes)
        $photo->update(['caption' => $request->caption]);

        // Logic: Mutual Exclusion for FINDINGS
        $findingId = $request->finding_id;
        $customFinding = $request->custom_finding;

        if ($findingId && $findingId !== 'custom') {
            $customFinding = null; 
        } elseif ($findingId === 'custom') {
            $findingId = null; 
            
            // --- NEW: CHECKBOX LOGIC FOR FINDINGS ---
            // If user checked "Save to Standard List", add it to the master table
            if ($request->has('save_custom_finding_to_master') && !empty($customFinding)) {
                \App\Models\Finding::firstOrCreate(
                    ['description' => $customFinding], // Prevent duplicates
                    [
                        'is_active' => 0,       // Keep hidden (0) until Admin approves
                        'is_predefined' => 0,   // Mark as User-created
                        'category' => 'General'
                    ]
                );
            }
            // ----------------------------------------
        }

        // Logic: Mutual Exclusion for RECOMMENDATIONS
        $recommendationId = $request->recommendation_id;
        $customRecommendation = $request->custom_recommendation;

        if ($recommendationId && $recommendationId !== 'custom') {
            $customRecommendation = null;
        } elseif ($recommendationId === 'custom') {
            $recommendationId = null;

            // --- NEW: CHECKBOX LOGIC FOR RECOMMENDATIONS ---
            // If user checked "Save to Standard List", add it to the master table
            if ($request->has('save_custom_recommendation_to_master') && !empty($customRecommendation)) {
                \App\Models\Recommendation::firstOrCreate(
                    ['description' => $customRecommendation],
                    [
                        'is_active' => 0,       // Keep hidden (0)
                        'is_predefined' => 0    // Mark as User-created
                    ]
                );
            }
            // -----------------------------------------------
        }

        $photo->photoReport()->updateOrCreate(
            ['photo_id' => $photo->id],
            [
                'finding_id'            => $findingId,
                'custom_finding'        => $customFinding,
                'recommendation_id'     => $recommendationId,
                'custom_recommendation' => $customRecommendation,
                'category'              => $request->category ?? 'external',
            ]
        );

        // Get inspection Report Number for clarity
        $reportNo = $photo->inspection->report_no ?? 'Unknown Inspection';
        
        // Photo number (e.g: 1.1)
        $photoNum = $photo->photo_group . '.' . $photo->group_position;
        
        // --- 2. LOG ACTIVITY (SINGLE EDIT) ---
        Activity::create([
            'action'     => 'Updated Report',
            'details'    => "Updated findings for <strong>Photo {$photoNum}</strong> in Inspection <strong>{$reportNo}</strong>",
            'user_id'    => Auth::id(),
            'subject_id' => $photo->id, // Links to the main inspection page
        ]);
        
        // Redirect back to photos page with anchor to scroll to the photo group
        return redirect()->route('photos.index', $photo->inspection)
            ->with('success', 'Photo report updated successfully.')
            ->with('scroll_to', 'photo-' . $photo->id);
    }

    /**
     * Show the form for editing MULTIPLE photo reports.
     */
    public function bulkEdit(Request $request)
    {
        $photoIds = $request->input('photo_ids', []);

        if (is_string($photoIds)) {
            $photoIds = explode(',', $photoIds);
        }

        $photos = Photo::whereIn('id', $photoIds)
            ->with(['photoReport.finding', 'photoReport.recommendation', 'inspection'])
            ->get();

        if ($photos->isEmpty()) {
            return back()->with('error', 'No photos selected.');
        }

        $approvedInspection = $photos->first(fn($p) => $p->inspection->status === 'approved');
        if ($approvedInspection) {
            return redirect()->route('photos.index', $approvedInspection->inspection)
                ->with('error', 'Cannot edit reports for approved inspections.');
        }

        $findings = Finding::where('is_active', true)->get();
        $recommendations = Recommendation::where('is_active', true)->get();

        return view('photo-reports.bulk-edit', compact('photos', 'findings', 'recommendations'));
    }

    /**
     * Update MULTIPLE photo reports (STRICT MODE)
     */
    /**
     * Update MULTIPLE photo reports (STRICT MODE)
     */
    public function bulkUpdate(Request $request)
    {
        // 1. STRICT VALIDATION FOR BULK
        $request->validate([
            'reports' => 'required|array',
            'reports.*.photo_id' => 'required|exists:photos,id',
            'reports.*.category' => 'nullable|in:external,internal',
            
            // Validate every single report in the array
            'reports.*.finding_id' => [
                function ($attribute, $value, $fail) use ($request) {
                    preg_match('/reports\.(\d+)\.finding_id/', $attribute, $matches);
                    $index = $matches[1] ?? 0;
                    $customText = $request->input("reports.$index.custom_finding");
                    
                    if ((!$value || $value === 'custom') && empty($customText)) {
                        $fail("Photo #".($index+1)." requires a Finding.");
                    }
                }
            ],
            'reports.*.recommendation_id' => [
                function ($attribute, $value, $fail) use ($request) {
                    preg_match('/reports\.(\d+)\.recommendation_id/', $attribute, $matches);
                    $index = $matches[1] ?? 0;
                    $customText = $request->input("reports.$index.custom_recommendation");
                    
                    if ((!$value || $value === 'custom') && empty($customText)) {
                        $fail("Photo #".($index+1)." requires a Recommendation.");
                    }
                }
            ],
        ]);

        // Security check & Eager Load 'photoReport' to compare values
        $photoIds = collect($request->reports)->pluck('photo_id');
        $photos = Photo::whereIn('id', $photoIds)->with(['inspection', 'photoReport'])->get();
        
        $approvedPhoto = $photos->first(fn($p) => $p->inspection->status === 'approved');

        if ($approvedPhoto) {
            return back()->with('error', 'Cannot edit reports for approved inspections.');
        }

        // Initialize Array to store updated photo numbers for the log
        $updatedPhotoNumbers = [];

        // Process Updates
        foreach ($request->reports as $reportData) {
            $photo = $photos->find($reportData['photo_id']); // Get from loaded collection
            if (!$photo) continue;

            // ---------------------------------------------------------
            // 1. DETERMINE NEW VALUES
            // ---------------------------------------------------------
            $newCaption = $reportData['caption'] ?? null;
            $newCategory = $reportData['category'] ?? 'external';

            // Logic: Finding Mutual Exclusion
            $rawFindingId = $reportData['finding_id'] ?? null;
            if ($rawFindingId && $rawFindingId !== 'custom') {
                $newFindingId = $rawFindingId;
                $newCustomFinding = null;
            } else {
                $newFindingId = null;
                $newCustomFinding = $reportData['custom_finding'] ?? null;
            }

            // Logic: Recommendation Mutual Exclusion
            $rawRecId = $reportData['recommendation_id'] ?? null;
            if ($rawRecId && $rawRecId !== 'custom') {
                $newRecId = $rawRecId;
                $newCustomRec = null;
            } else {
                $newRecId = null;
                $newCustomRec = $reportData['custom_recommendation'] ?? null;
            }

            // ---------------------------------------------------------
            // 2. COMPARE WITH EXISTING DB DATA (Detect Changes)
            // ---------------------------------------------------------
            $isChanged = false;
            $currentReport = $photo->photoReport;

            // Check Caption Change
            if ((string)$photo->caption !== (string)$newCaption) {
                $isChanged = true;
            }

            // Check Report Fields Change
            if (!$currentReport) {
                // If no report existed, we are creating one -> It's a change
                $isChanged = true;
            } else {
                // Use loose comparison (!=) to handle string vs integer IDs
                if (
                    $currentReport->finding_id != $newFindingId ||
                    (string)$currentReport->custom_finding !== (string)$newCustomFinding ||
                    $currentReport->recommendation_id != $newRecId ||
                    (string)$currentReport->custom_recommendation !== (string)$newCustomRec ||
                    ($currentReport->category ?? 'external') !== $newCategory
                ) {
                    $isChanged = true;
                }
            }

            // ---------------------------------------------------------
            // 3. UPDATE DATABASE
            // ---------------------------------------------------------
            $photo->update(['caption' => $newCaption]);

            $photo->photoReport()->updateOrCreate(
                ['photo_id' => $photo->id],
                [
                    'finding_id'            => $newFindingId,
                    'custom_finding'        => $newCustomFinding,
                    'recommendation_id'     => $newRecId,
                    'custom_recommendation' => $newCustomRec,
                    'category'              => $newCategory,
                ]
            );

            // ---------------------------------------------------------
            // 4. ADD TO LOG ONLY IF CHANGED
            // ---------------------------------------------------------
            if ($isChanged) {
                // Collect Photo Number (e.g., 3.1)
                $updatedPhotoNumbers[] = $photo->photo_group . '.' . $photo->group_position;
            }
        }

        // --- ACTIVITY LOG (BULK - SPECIFIC) ---
        // Only log if changes were actually made
        if (!empty($updatedPhotoNumbers)) {
            $firstPhoto = $photos->first();
            $reportNo = $firstPhoto->inspection->report_no ?? 'Unknown Inspection';
            $count = count($updatedPhotoNumbers);
            
            // Logic to format the list neatly
            if ($count <= 3) {
                // List all photos if few (e.g., "3.1, 3.2")
                $photoListStr = implode(', ', $updatedPhotoNumbers);
                $detailsText = "Updated findings for <strong>Photos {$photoListStr}</strong> in Inspection <strong>{$reportNo}</strong>";
            } else {
                // Summarize if many (e.g., "3.1, 3.2, 3.3 and 2 others")
                $firstThree = array_slice($updatedPhotoNumbers, 0, 3);
                $othersCount = $count - 3;
                $photoListStr = implode(', ', $firstThree);
                $detailsText = "Updated findings for <strong>Photos {$photoListStr} and {$othersCount} others</strong> in Inspection <strong>{$reportNo}</strong>";
            }

            Activity::create([
                'action'     => 'Bulk Updated Reports',
                'details'    => $detailsText,
                'user_id'    => Auth::id(),
                'subject_id' => $firstPhoto->inspection_id,
            ]);
            
            // Redirect to photos page with anchor to first updated photo group
            $firstUpdatedPhoto = $photos->find($request->reports[0]['photo_id']);
            return redirect()->route('photos.index', $firstPhoto->inspection)
                ->with('success', 'Reports updated successfully.')
                ->with('scroll_to', 'group-' . $firstUpdatedPhoto->photo_group);
        }

        // If no changes were detected
        return back()->with('info', 'No changes were detected.');
    }
}