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
        $findings = Finding::where('is_active', true)->get();
        $recommendations = Recommendation::where('is_active', true)->get();
        $photoReport = $photo->photoReport;
        
        return view('photo-reports.edit', compact('photo', 'findings', 'recommendations', 'photoReport'));
    }

    public function update(Request $request, Photo $photo)
    {
        $validated = $request->validate([
            'caption' => 'nullable|string|max:255',
            'finding_id' => 'nullable|exists:findings,id',
            'custom_finding' => 'nullable|string',
            'recommendation_id' => 'nullable|exists:recommendations,id',
            'custom_recommendation' => 'nullable|string',
        ]);

        // Update photo caption
        $photo->update(['caption' => $validated['caption']]);

        // Update or create photo report
        $reportData = [
            'finding_id' => $validated['finding_id'] ?? null,
            'custom_finding' => $validated['custom_finding'] ?? null,
            'recommendation_id' => $validated['recommendation_id'] ?? null,
            'custom_recommendation' => $validated['custom_recommendation'] ?? null,
        ];

        $photo->photoReport()->updateOrCreate(
            ['photo_id' => $photo->id],
            $reportData
        );

        return back()->with('success', 'Photo report updated successfully.');
    }

public function bulkEdit(Request $request)
{
    $photoIds = $request->input('photo_ids', []);

    // Ensure $photoIds is an array
    if (is_string($photoIds)) {
        $photoIds = explode(',', $photoIds);
    }

    $photos = Photo::whereIn('id', $photoIds)
        ->with('photoReport')
        ->get();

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

    foreach ($request->reports as $reportData) {
        $photo = Photo::find($reportData['photo_id']);

        // Update caption
        if (isset($reportData['caption'])) {
            $photo->update(['caption' => $reportData['caption']]);
        }

        // Determine actual IDs or null for "custom"
        $findingId = ($reportData['finding_id'] ?? null) === 'custom' ? null : ($reportData['finding_id'] ?? null);
        $recommendationId = ($reportData['recommendation_id'] ?? null) === 'custom' ? null : ($reportData['recommendation_id'] ?? null);

        $customFinding = $reportData['custom_finding'] ?? null;
        $customRecommendation = $reportData['custom_recommendation'] ?? null;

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

    return redirect()->back()->with('success', 'Reports updated successfully.');
}

}