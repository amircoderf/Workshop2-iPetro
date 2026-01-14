<?php
// ============================================================================
// FILE: app/Http/Controllers/ReportController.php
// Updated to fix photo ordering (swapped images) issue
// ============================================================================

namespace App\Http\Controllers;

use App\Models\Inspection;
use App\Models\Photo;
use Illuminate\Http\Request; // Added Request import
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

        // Load relationships (Updated sort order)
        $inspection->load([
            'inspector',
            'manager',
            'equipment.plant',
            'photos' => function($query) {
                // FIX: Sort strictly by position, then by ID as fallback
                $query->orderBy('group_position', 'asc')->orderBy('id', 'asc');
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

        // Get photos and FORCE SORT
        $groupedPhotos = Photo::getGroupedPhotos($inspection->id);
        
        // FIX: Explicitly sort the collection by group_position
        $groupedPhotos = $groupedPhotos->map(function ($photos) {
            return $photos->sortBy('group_position')->values();
        });

        // 🔹 Prepare front page summary - Group findings by External/Internal
        $externalItems = [];
        $internalItems = [];
        $seenKeys = []; // To prevent duplicates
        
        foreach ($groupedPhotos as $groupNumber => $photos) {
            foreach ($photos as $photo) {
                if ($photo->photoReport) {
                    // 1. Get raw text (custom or standard)
                    $fText = $photo->photoReport->custom_finding ?? ($photo->photoReport->finding->description ?? null);
                    $rText = $photo->photoReport->custom_recommendation ?? ($photo->photoReport->recommendation->description ?? null);

                    // 2. Robust Category Check
                    $rawCategory = $photo->photoReport->category 
                                   ?? ($photo->photoReport->finding ? $photo->photoReport->finding->category : null) 
                                   ?? 'external';
                    $category = strtolower($rawCategory);
                    
                    // Only process if finding text exists
                    if ($fText) {
                        // Create unique signature
                        $key = md5($fText . $rText . $category);
                        
                        if (!in_array($key, $seenKeys)) {
                            $item = [
                                'finding' => $fText,
                                'recommendation' => $rText
                            ];

                            if ($category === 'internal') {
                                $internalItems[] = $item;
                            } else {
                                $externalItems[] = $item;
                            }
                            $seenKeys[] = $key;
                        }
                    }
                }
            }
        }
        
        // 🔹 Format External Findings (1.x)
        $externalFindingsFormatted = '';
        if (count($externalItems) > 0) {
            foreach ($externalItems as $index => $item) {
                $externalFindingsFormatted .= "1." . ($index + 1) . " " . $item['finding'] . "\n";
            }
        }
        
        // 🔹 Format Internal Findings (2.x)
        $internalFindingsFormatted = '';
        if (count($internalItems) > 0) {
            foreach ($internalItems as $index => $item) {
                $internalFindingsFormatted .= "2." . ($index + 1) . " " . $item['finding'] . "\n";
            }
        }
        
        // 🔹 Format Recommendations
        $recommendationsFormatted = '';
        
        // External Recommendations
        foreach ($externalItems as $index => $item) {
            $recText = $item['recommendation'];
            $cleanRec = strtolower(trim($recText, " ."));
            $isNil = empty($recText) || in_array($cleanRec, ['nil', 'n/a', 'null']);

            if (!$isNil) {
                $recommendationsFormatted .= "1." . ($index + 1) . " " . $recText . "\n";
            }
        }

        // Internal Recommendations
        foreach ($internalItems as $index => $item) {
            $recText = $item['recommendation'];
            $cleanRec = strtolower(trim($recText, " ."));
            $isNil = empty($recText) || in_array($cleanRec, ['nil', 'n/a', 'null']);

            if (!$isNil) {
                $recommendationsFormatted .= "2." . ($index + 1) . " " . $recText . "\n";
            }
        }
        
        if (empty($recommendationsFormatted)) {
            $recommendationsFormatted = "No recommendations documented";
        }
        
        // Set front page summary variables
        $template->setValue('external_findings', trim($externalFindingsFormatted) ?: 'No findings documented');
        $template->setValue('internal_findings', trim($internalFindingsFormatted) ?: 'No findings documented');
        $template->setValue('front_page_recommendations', trim($recommendationsFormatted));

        // 🔹 Prepare photo data - grouped photos
        $rowData = [];
        
        foreach ($groupedPhotos as $groupNumber => $photos) {
            $row = [
                'group_number' => $groupNumber,
                'photo_label' => 'Photo ' . $groupNumber,
            ];
            
            $findings = [];
            $recommendations = [];
            
            // FIX: Use manual counter to ensure 1, 2, 3 slots match sorted photos
            $currentPosition = 1;

            foreach ($photos as $photo) {
                if ($currentPosition > 3) break;

                // Force sequential numbering based on sorted order
                $cleanPhotoNumber = $groupNumber . '.' . $currentPosition;
                
                $row["photo{$currentPosition}_number"] = $cleanPhotoNumber;
                $row["photo{$currentPosition}_path"] = $photo->path ? storage_path('app/public/' . $photo->path) : null;
                
                $findings[] = $cleanPhotoNumber . ': ' . $this->formatFinding($photo, 0);
                $recommendations[] = $cleanPhotoNumber . ': ' . $this->formatRecommendation($photo, 0);

                $currentPosition++;
            }
            
            // Fill empty positions if less than 3 photos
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
                        'width' => 160,
                        'height' => 135,
                        'ratio' => true,
                    ]);
                } else {
                    $template->setValue("photo{$i}_image#{$rowNum}", $row["photo{$i}_number"] ? 'No Image' : '');
                }
            }

            $template->setValue("row#{$rowNum}", "");
        }
    }


    /**
     * Format finding for display
     */
    private function formatFinding($photo, $index)
    {
        if (!$photo->photoReport) return 'No finding documented';
        if ($photo->photoReport->custom_finding) return $photo->photoReport->custom_finding;
        if ($photo->photoReport->finding) return $photo->photoReport->finding->description;
        return 'No finding documented';
    }

    /**
     * Format recommendation for display
     */
    private function formatRecommendation($photo, $index)
    {
        if (!$photo->photoReport) return 'No recommendation documented';
        if ($photo->photoReport->custom_recommendation) return $photo->photoReport->custom_recommendation;
        if ($photo->photoReport->recommendation) return $photo->photoReport->recommendation->description;
        return 'No recommendation documented';
    }

    /**
     * Preview report with editable fields
     */
    public function preview(Inspection $inspection)
    {
        // FIX: Sort eager load by position
        $inspection->load([
            'inspector',
            'manager',
            'equipment.plant',
            'photos' => function($query) {
                $query->orderBy('group_position', 'asc')->orderBy('id', 'asc');
            },
            'photos.photoReport.finding',
            'photos.photoReport.recommendation'
        ]);

        // Get grouped photos
        $groupedPhotos = Photo::getGroupedPhotos($inspection->id);

        // FIX: Explicitly sort the collection logic to match DOCX
        $groupedPhotos = $groupedPhotos->map(function ($photos) {
            return $photos->sortBy('group_position')->values();
        });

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
                if ($photo->inspection_id !== $inspection->id) continue;
                
                if ($photo->photoReport) {
                    $photo->photoReport->update(['custom_finding' => $findingText]);
                }
            }
        }

        // Update recommendations
        if (isset($validated['recommendations'])) {
            foreach ($validated['recommendations'] as $photoId => $recommendationText) {
                $photo = Photo::findOrFail($photoId);
                if ($photo->inspection_id !== $inspection->id) continue;
                
                if ($photo->photoReport) {
                    $photo->photoReport->update(['custom_recommendation' => $recommendationText]);
                }
            }
        }

        return redirect()
            ->route('inspections.report.preview', $inspection)
            ->with('success', 'Report updated successfully');
    }
}