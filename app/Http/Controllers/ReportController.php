<?php
// ============================================================================
// FILE: app/Http/Controllers/ReportController.php
// Updated to use PhpWord TemplateProcessor for DOCX generation
// ============================================================================

namespace App\Http\Controllers;

use App\Models\Inspection;
use App\Models\Photo;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\TemplateProcessor;

class ReportController extends Controller
{
    /**
     * Generate DOCX report using template
     */
    public function generateDocx(Inspection $inspection)
    {
        // Authorization
        if (auth()->id() !== $inspection->inspector_id && auth()->id() !== $inspection->manager_id) {
            abort(403, 'Unauthorized');
        }

        // Load relationships
        $inspection->load([
            'inspector',
            'manager',
            'equipment.plant',
            'photos' => function($query) {
                $query->orderBy('order');
            },
            'photos.photoReport.finding',
            'photos.photoReport.recommendation'
        ]);

        // Get or create template
        $template = $this->getTemplate();

        try {
            // Fill template with data
            $this->fillTemplate($template, $inspection);

            // Save to temporary location
            $filename = preg_replace('/[^A-Za-z0-9_\-]/', '_', $inspection->report_no) . '.docx';
            $filepath = storage_path('app/temp/' . $filename);

            if (!is_dir(dirname($filepath))) {
                mkdir(dirname($filepath), 0755, true);
            }

            $template->saveAs($filepath);
            return response()->download($filepath)->deleteFileAfterSend(true);

        } catch (\Exception $e) {
            \Log::error('DOCX Generation Error: ' . $e->getMessage());
            return back()->with('error', 'Failed to generate report: ' . $e->getMessage());
        }
    }

    /**
     * Preview DOCX as downloadable
     */
    public function previewDocx(Inspection $inspection)
    {
        return $this->generateDocx($inspection);
    }

    /**
     * Get or create template file
     */
private function getTemplate()
{
    $templatePath = resource_path('templates/inspection_template_corrected.docx');

    if (!file_exists($templatePath)) {
        throw new \Exception('Template file not found at: ' . $templatePath);
    }

    // Make sure the temp directory exists
    $tempDir = storage_path('app/temp');
    if (!is_dir($tempDir)) {
        mkdir($tempDir, 0755, true); // create directory if missing
    }

    // Create a copy in temp directory
    $tempPath = $tempDir . '/template_' . uniqid() . '.docx';
    copy($templatePath, $tempPath);

    return new TemplateProcessor($tempPath);
}


    /**
     * Fill template with inspection data
     */
    private function fillTemplate(TemplateProcessor $template, Inspection $inspection)
    {
        // 🔹 Fill header/basic information
        $template->setValues([
            'report_no' => $inspection->report_no,
            'report_date' => $inspection->report_date->format('d M Y'),
            'equipment_tag' => $inspection->equipment->tag_no,
            'equipment_description' => $inspection->equipment->equipment_type,
            'equipment_dosh_reg' => $inspection->equipment->dosh_reg_no,
            'plant_name' => $inspection->equipment->plant->name ?? 'N/A',
            'inspector_name' => $inspection->inspector->name,
        ]);

        // 🔹 Prepare front page summary - Group findings by External/Internal
        $externalFindings = [];
        $internalFindings = [];
        $recommendations = [];
        
        $groupedPhotos = Photo::getGroupedPhotos($inspection->id);
        
        foreach ($groupedPhotos as $groupNumber => $photos) {
            foreach ($photos as $photo) {
                if ($photo->photoReport) {
                    // Get finding text and category
                    $findingText = $this->formatFinding($photo, 0);
                    $category = $photo->photoReport->finding ? $photo->photoReport->finding->category : null;
                    
                    if ($findingText !== 'No finding documented') {
                        if ($category === 'external') {
                            $externalFindings[] = $findingText;
                        } elseif ($category === 'internal') {
                            $internalFindings[] = $findingText;
                        }
                    }
                    
                    // Get recommendation text
                    $recommendationText = $this->formatRecommendation($photo, 0);
                    if ($recommendationText !== 'No recommendation documented') {
                        $recommendations[] = $recommendationText;
                    }
                }
            }
        }
        
        // Format External findings with sub-numbering (1.1, 1.2, etc.) - NO HEADER
        $externalFindingsFormatted = '';
        if (count($externalFindings) > 0) {
            foreach ($externalFindings as $index => $finding) {
                $externalFindingsFormatted .= "1." . ($index + 1) . " " . $finding . "\n";
            }
        }
        
        // Format Internal findings with sub-numbering (2.1, 2.2, etc.) - NO HEADER
        $internalFindingsFormatted = '';
        if (count($internalFindings) > 0) {
            foreach ($internalFindings as $index => $finding) {
                $internalFindingsFormatted .= "2." . ($index + 1) . " " . $finding . "\n";
            }
        }
        
        // Format Recommendations with numbering - NO HEADER
        $recommendationsFormatted = '';
        if (count($recommendations) > 0) {
            foreach (array_unique($recommendations) as $index => $recommendation) {
                $recommendationsFormatted .= ($index + 1) . ". " . $recommendation . "\n";
            }
        }
        
        // Set front page summary with separate variables
        $template->setValue('external_findings', $externalFindingsFormatted);
        $template->setValue('internal_findings', $internalFindingsFormatted);
        $template->setValue('front_page_recommendations', $recommendationsFormatted);

        // 🔹 Prepare photo data - grouped photos (all photos in one row per group)
        $groupedPhotos = Photo::getGroupedPhotos($inspection->id);
        $rowData = [];
        
        foreach ($groupedPhotos as $groupNumber => $photos) {
            // Each group becomes ONE row with up to 3 photos
            $row = [
                'group_number' => $groupNumber,
                'photo_label' => 'Photo ' . $groupNumber,
            ];
            
            // Collect all findings and recommendations for this group
            $findings = [];
            $recommendations = [];
            
            // Add data for each photo in the group (max 3)
            foreach ($photos as $index => $photo) {
                $position = $photo->group_position; // 1, 2, or 3
                $row["photo{$position}_number"] = $photo->photo_number;
                $row["photo{$position}_path"] = $photo->path ? storage_path('app/public/' . $photo->path) : null;
                
                // Collect findings and recommendations separately
                $findings[] = $photo->photo_number . ': ' . $this->formatFinding($photo, 0);
                $recommendations[] = $photo->photo_number . ': ' . $this->formatRecommendation($photo, 0);
            }
            
            // Fill empty positions if less than 3 photos
            for ($i = 1; $i <= 3; $i++) {
                if (!isset($row["photo{$i}_number"])) {
                    $row["photo{$i}_number"] = '';
                    $row["photo{$i}_path"] = null;
                }
            }
            
            // Separate findings and recommendations so they can be formatted independently in template
            $row['findings'] = implode("\n\n", $findings);
            $row['recommendations'] = implode("\n\n", $recommendations);
            
            $rowData[] = $row;
        }

        // 🔹 Clone rows based on the anchor variable 'row'
        $template->cloneRow('row', count($rowData));

        // 🔹 Fill cloned rows
        foreach ($rowData as $index => $row) {
            $rowNum = $index + 1;

            // 1. Fill the Data
            $template->setValue("photo_label#{$rowNum}", $row['photo_label']);
            $template->setValue("findings#{$rowNum}", $row['findings']);
            $template->setValue("recommendations#{$rowNum}", $row['recommendations']);
            
            // Fill data for each of the 3 photo positions
            for ($i = 1; $i <= 3; $i++) {
                $template->setValue("photo{$i}_number#{$rowNum}", $row["photo{$i}_number"]);
                
                // Handle images
                if ($row["photo{$i}_path"] && file_exists($row["photo{$i}_path"])) {
                    $template->setImageValue("photo{$i}_image#{$rowNum}", [
                        'path' => $row["photo{$i}_path"],
                        'width' => 180,
                        'height' => 135,
                        'ratio' => true,
                    ]);
                } else {
                    $template->setValue("photo{$i}_image#{$rowNum}", $row["photo{$i}_number"] ? 'No Image' : '');
                }
            }

            // 2. Clean up the Anchor Variable ('row')
            $template->setValue("row#{$rowNum}", "");
        }
    }


    /**
     * Format finding and recommendation combined for display
     */
    private function formatFindingAndRecommendation($photo)
    {
        $finding = $this->formatFinding($photo, 0);
        $recommendation = $this->formatRecommendation($photo, 0);
        
        // Combine with clear formatting
        return "FINDING:\n" . $finding . "\n\nRECOMMENDATION:\n" . $recommendation;
    }

    /**
     * Format finding for display
     */
    private function formatFinding($photo, $index)
    {
        if (!$photo->photoReport) {
            return 'No finding documented';
        }

        if ($photo->photoReport->finding) {
            return $photo->photoReport->finding->description;
        }

        if ($photo->photoReport->custom_finding) {
            return $photo->photoReport->custom_finding;
        }

        return 'No finding documented';
    }

    /**
     * Format recommendation for display
     */
    private function formatRecommendation($photo, $index)
    {
        if (!$photo->photoReport) {
            return 'No recommendation documented';
        }

        if ($photo->photoReport->recommendation) {
            return $photo->photoReport->recommendation->description;
        }

        if ($photo->photoReport->custom_recommendation) {
            return $photo->photoReport->custom_recommendation;
        }

        return 'No recommendation documented';
    }

    /**
     * Preview report with editable fields
     */
    public function preview(Inspection $inspection)
    {
        $inspection->load([
            'inspector',
            'manager',
            'equipment.plant',
            'photos.photoReport.finding',
            'photos.photoReport.recommendation'
        ]);

        // Get grouped photos
        $groupedPhotos = Photo::getGroupedPhotos($inspection->id);

        return view('reports.preview', compact('inspection', 'groupedPhotos'));
    }

    /**
     * Update findings and recommendations from preview
     */
    public function updateFromPreview(Request $request, Inspection $inspection)
    {
        $validated = $request->validate([
            'findings' => 'nullable|array',
            'findings.*' => 'nullable|string',
            'recommendations' => 'nullable|array',
            'recommendations.*' => 'nullable|string',
        ]);

        // Update findings
        if (isset($validated['findings'])) {
            foreach ($validated['findings'] as $photoId => $findingText) {
                $photo = Photo::findOrFail($photoId);
                if ($photo->inspection_id !== $inspection->id) {
                    continue; // Security check
                }
                
                if ($photo->photoReport) {
                    $photo->photoReport->update([
                        'custom_finding' => $findingText
                    ]);
                }
            }
        }

        // Update recommendations
        if (isset($validated['recommendations'])) {
            foreach ($validated['recommendations'] as $photoId => $recommendationText) {
                $photo = Photo::findOrFail($photoId);
                if ($photo->inspection_id !== $inspection->id) {
                    continue; // Security check
                }
                
                if ($photo->photoReport) {
                    $photo->photoReport->update([
                        'custom_recommendation' => $recommendationText
                    ]);
                }
            }
        }

        return redirect()
            ->route('inspections.report.preview', $inspection)
            ->with('success', 'Report updated successfully');
    }
}