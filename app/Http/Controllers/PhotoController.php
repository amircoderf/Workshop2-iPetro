<?php

namespace App\Http\Controllers;

use App\Models\Inspection;
use App\Models\Photo;
use App\Models\Activity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Intervention\Image\Laravel\Facades\Image;

class PhotoController extends Controller
{
    public function index(Inspection $inspection)
    {
        // Get grouped photos
        $groupedPhotos = Photo::getGroupedPhotos($inspection->id);
        
        return view('photos.index', compact('inspection', 'groupedPhotos'));
    }

    /**
     * Handle the Batch Drag & Drop Upload
     * (UPDATED: Accepts nested groups and returns JSON)
     */
    public function upload(Request $request, Inspection $inspection)
    {
        // Check if inspection is approved
        if ($inspection->status === 'approved') {
            return response()->json(['success' => false, 'message' => 'Cannot upload photos to approved inspections.'], 403);
        }

        // 1. Validation: Only require date and photos array
        $request->validate([
            'date_taken' => 'required|date',
            'photos'     => 'required|array',
        ]);

        $uploadedCount = 0;

        try {
            DB::transaction(function () use ($request, $inspection, &$uploadedCount) {
                
                // Loop through the groups sent by the new frontend
                // Format: photos[GROUP_NUMBER] = [FILE_1, FILE_2...]
                if ($request->file('photos')) {
                    foreach ($request->file('photos') as $groupNum => $files) {
                        
                        // Skip if for some reason this isn't a valid group
                        if (!is_array($files)) continue;

                        $position = 1; // Start counting positions for this specific group

                        foreach ($files as $file) {
                            if (!$file->isValid()) continue;

                            // --- A. FILE NAMING ---
                            $sanitizedReportNo = preg_replace('/[^a-zA-Z0-9_-]/', '_', $inspection->report_no);
                            $extension = $file->getClientOriginalExtension();
                            
                            // Filename: ReportNo_G{Group}_P{Position}_{Date}_{Random}.jpg
                            $filename = $sanitizedReportNo . '_G' . $groupNum . '_P' . $position . '_' . date('Ymd_His') . '_' . uniqid() . '.' . $extension;
                            
                            // Store the main file
                            $path = $file->storeAs('inspections/' . $inspection->id, $filename, 'public');

                            // --- B. THUMBNAIL CREATION ---
                            try {
                                $img = Image::read($file);
                                $img->scale(width: 800);
                                Storage::disk('public')->put(
                                    'inspections/' . $inspection->id . '/thumb_' . $filename,
                                    $img->encode()
                                );
                            } catch (\Exception $e) {
                                // If thumbnail fails, we continue silently
                            }

                            // --- C. SAVE TO DATABASE ---
                            Photo::create([
                                'inspection_id' => $inspection->id,
                                'photo_group'   => $groupNum,
                                'group_position'=> $position,
                                'filename'      => $filename,
                                'path'          => $path,
                                'date_taken'    => $request->date_taken,
                                'order'         => ($groupNum * 10) + $position,
                            ]);

                            $uploadedCount++;
                            $position++;
                        }
                    }
                }
            });

            // Return JSON response (Required for the JS to work)
            if ($uploadedCount > 0) {

                Activity::create([
                    'action'     => 'Uploaded Photos',
                    'details'    => "Uploaded $uploadedCount new photos to Inspection " . $inspection->report_no,
                    'user_id'    => Auth::id(),
                    'subject_id' => $inspection->id, 
                ]);
                return response()->json(['success' => true, 'message' => "Successfully uploaded $uploadedCount photos."]);
            }
            
            return response()->json(['success' => false, 'message' => 'No valid photos were processed.'], 422);

        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function destroy(Photo $photo)
    {
        // Check if inspection is approved
        if ($photo->inspection->status === 'approved') {
            return back()->with('error', 'Cannot delete photos from approved inspections. Manager must revert to pending first.');
        }

        Storage::disk('public')->delete($photo->path);
        Storage::disk('public')->delete(dirname($photo->path) . '/thumb_' . $photo->filename);
        
        $photo->delete();
        
        return back()->with('success', 'Photo deleted successfully.');
    }

    public function reorder(Request $request, Inspection $inspection)
    {
        $request->validate([
            'photos' => 'required|array',
            'photos.*.id' => 'required|exists:photos,id',
            'photos.*.order' => 'required|integer',
        ]);

        foreach ($request->photos as $photoData) {
            Photo::where('id', $photoData['id'])
                ->where('inspection_id', $inspection->id)
                ->update(['order' => $photoData['order']]);
        }

        return response()->json(['success' => true]);
    }
}
