<?php

namespace App\Http\Controllers;

use App\Models\Photo;
use App\Models\PhotoReport;
use App\Models\Finding;
use App\Models\Recommendation;
use Illuminate\Http\Request;

class PhotoReportController extends Controller
{
    public function edit(Photo $photo)
    {
        // Check if inspection is approved
        if ($photo->inspection->status === 'approved') {
            return redirect()->route('photos.index', $photo->inspection)
                ->with('error', 'Cannot edit reports for approved inspections. Manager must revert to pending first.');
        }

        $findings = Finding::where('is_active', true)->get();
        $recommendations = Recommendation::where('is_active', true)->get();
        // Load the relationship to prevent N+1 issues or null errors in view
        $photo->load('photoReport'); 
        $photoReport = $photo->photoReport;
        
        return view('photo-reports.edit', compact('photo', 'findings', 'recommendations', 'photoReport'));
    }

    public function update(Request $request, Photo $photo)
    {
        // Check if inspection is approved
        if ($photo->inspection->status === 'approved') {
            return back()->with('error', 'Cannot edit reports for approved inspections. Manager must revert to pending first.');
        }

        $validated = $request->validate([
            'caption' => 'nullable|string|max:255',
            'finding_id' => 'nullable|exists:findings,id', // Assumes NULL is sent if "Custom" is selected
            'custom_finding' => 'nullable|string',
            'recommendation_id' => 'nullable|exists:recommendations,id',
            'custom_recommendation' => 'nullable|string',
        ]);

        // Update photo caption
        $photo->update(['caption' => $validated['caption']]);

        // ---------------------------------------------------------
        // LOGIC: MUTUAL EXCLUSION
        // If a Standard ID is chosen, we MUST clear the Custom text.
        // ---------------------------------------------------------

        // 1. Handle Findings
        $findingId = $validated['finding_id'] ?? null;
        $customFinding = $validated['custom_finding'] ?? null;

        if ($findingId) {
            // If user selected a standard finding, ignore/clear custom text
            $customFinding = null;
        }

        // 2. Handle Recommendations
        $recommendationId = $validated['recommendation_id'] ?? null;
        $customRecommendation = $validated['custom_recommendation'] ?? null;

        if ($recommendationId) {
            // If user selected a standard recommendation, ignore/clear custom text
            $customRecommendation = null;
        }

        // Update or create photo report
        $photo->photoReport()->updateOrCreate(
            ['photo_id' => $photo->id],
            [
                'finding_id' => $findingId,
                'custom_finding' => $customFinding,
                'recommendation_id' => $recommendationId,
                'custom_recommendation' => $customRecommendation,
            ]
        );

        return back()->with('success', 'Photo report updated successfully.');
    }

    public function bulkEdit(Request $request)
    {
        $photoIds = $request->input('photo_ids', []);

        if (is_string($photoIds)) {
            $photoIds = explode(',', $photoIds);
        }

        $photos = Photo::whereIn('id', $photoIds)
            ->with(['photoReport.finding', 'photoReport.recommendation', 'inspection'])
            ->get();

        // Check if any photo belongs to an approved inspection
        $approvedInspection = $photos->first(function($photo) {
            return $photo->inspection->status === 'approved';
        });

        if ($approvedInspection) {
            return redirect()->route('photos.index', $approvedInspection->inspection)
                ->with('error', 'Cannot edit reports for approved inspections. Manager must revert to pending first.');
        }

        $findings = Finding::where('is_active', true)->get();
        $recommendations = Recommendation::where('is_active', true)->get();

        return view('photo-reports.bulk-edit', compact('photos', 'findings', 'recommendations'));
    }

    public function bulkUpdate(Request $request)
    {
        $request->validate([
            'reports' => 'required|array',
            'reports.*.photo_id' => 'required|exists:photos,id',
        ]);

        // Check if any photo belongs to an approved inspection
        $photoIds = collect($request->reports)->pluck('photo_id');
        $photos = Photo::whereIn('id', $photoIds)->with('inspection')->get();
        $approvedPhoto = $photos->first(function($photo) {
            return $photo->inspection->status === 'approved';
        });

        if ($approvedPhoto) {
            return back()->with('error', 'Cannot edit reports for approved inspections. Manager must revert to pending first.');
        }

        foreach ($request->reports as $reportData) {
            $photo = Photo::find($reportData['photo_id']);

            if (isset($reportData['caption'])) {
                $photo->update(['caption' => $reportData['caption']]);
            }

            // ---------------------------------------------------------
            // LOGIC: BULK MUTUAL EXCLUSION
            // ---------------------------------------------------------

            // 1. Determine Finding
            $rawFindingId = $reportData['finding_id'] ?? null;
            
            if ($rawFindingId && $rawFindingId !== 'custom') {
                // User selected a Standard Finding
                $findingId = $rawFindingId;
                $customFinding = null; // FORCE NULL to avoid showing old custom data
            } else {
                // User selected "Custom" or nothing
                $findingId = null;
                $customFinding = $reportData['custom_finding'] ?? null;
            }

            // 2. Determine Recommendation
            $rawRecId = $reportData['recommendation_id'] ?? null;

            if ($rawRecId && $rawRecId !== 'custom') {
                // User selected a Standard Recommendation
                $recommendationId = $rawRecId;
                $customRecommendation = null; // FORCE NULL
            } else {
                // User selected "Custom" or nothing
                $recommendationId = null;
                $customRecommendation = $reportData['custom_recommendation'] ?? null;
            }

            $photo->photoReport()->updateOrCreate(
                ['photo_id' => $photo->id],
                [
                    'finding_id' => $findingId,
                    'custom_finding' => $customFinding,
                    'recommendation_id' => $recommendationId,
                    'custom_recommendation' => $customRecommendation,
                ]
            );
        }

        // Get inspection ID from first photo to redirect properly
        $firstPhoto = $photos->first();
        return redirect()->route('photos.index', $firstPhoto->inspection_id)
            ->with('success', 'Reports updated successfully for ' . count($request->reports) . ' photos.');
    }
}