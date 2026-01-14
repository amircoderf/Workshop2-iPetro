<?php

namespace App\Http\Controllers;

use App\Models\Inspection;
use App\Models\Photo;
use App\Models\Activity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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
     * (FIXED: Now checks DB for existing positions to preventing duplicates)
     */
    public function upload(Request $request, Inspection $inspection)
    {
        // Check if inspection is approved
        if ($inspection->status === 'approved') {
            return response()->json(['success' => false, 'message' => 'Cannot upload photos to approved inspections.'], 403);
        }

        // 1. Validation
        $request->validate([
            'date_taken' => 'required|date',
            'photos'     => 'required|array',
        ]);

        $uploadedCount = 0;

        try {
            DB::transaction(function () use ($request, $inspection, &$uploadedCount) {
                
                if ($request->file('photos')) {
                    foreach ($request->file('photos') as $groupNum => $files) {
                        
                        // Skip if invalid
                        if (!is_array($files)) continue;

                        // --- FIX START ---
                        // Instead of forcing $position = 1, check the database first!
                        $currentMaxPosition = Photo::where('inspection_id', $inspection->id)
                                                 ->where('photo_group', $groupNum)
                                                 ->max('group_position');
                        
                        // If photos exist, start from max + 1. If not, start from 1.
                        $position = $currentMaxPosition ? ($currentMaxPosition + 1) : 1;
                        // --- FIX END ---

                        foreach ($files as $file) {
                            if (!$file->isValid()) continue;

                            // --- A. FILE NAMING ---
                            $sanitizedReportNo = preg_replace('/[^a-zA-Z0-9_-]/', '_', $inspection->report_no);
                            $extension = $file->getClientOriginalExtension();
                            
                            $filename = $sanitizedReportNo . '_G' . $groupNum . '_P' . $position . '_' . date('Ymd_His') . '_' . uniqid() . '.' . $extension;
                            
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
                                // Silent fail for thumb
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
                            $position++; // Increment for the next file in this loop
                        }
                    }
                }
            });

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

        // Store the group info before deletion
        $inspectionId = $photo->inspection_id;
        $photoGroup = $photo->photo_group;
        $deletedPosition = $photo->group_position;

        // Delete the photo file and thumbnail
        Storage::disk('public')->delete($photo->path);
        Storage::disk('public')->delete(dirname($photo->path) . '/thumb_' . $photo->filename);
        
        // Delete the photo record
        $photo->delete();
        
        // Renumber remaining photos in the same group
        // All photos with position > deletedPosition should decrease by 1
        Photo::where('inspection_id', $inspectionId)
            ->where('photo_group', $photoGroup)
            ->where('group_position', '>', $deletedPosition)
            ->orderBy('group_position')
            ->get()
            ->each(function ($p) {
                $p->group_position -= 1;
                $p->save();
            });
        
        return back()->with('success', 'Photo deleted successfully and numbering updated.');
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

    public function saveEditedImage(Request $request, $id)
    {
        // 1. Validate
        $request->validate([
            'image' => 'required|string',
        ]);

        // 2. Find the Photo Record
        $photo = \App\Models\Photo::findOrFail($id);

        try {
            // 3. Decode the Base64 Image
            // The string looks like: "data:image/jpeg;base64,/9j/4AAQSkZJRg..."
            $image_64 = $request->image; 
            
            // Split the string to get the extension and the data
            $extension = explode('/', explode(':', substr($image_64, 0, strpos($image_64, ';')))[1])[0];
            $replace = substr($image_64, 0, strpos($image_64, ',')+1); 
            
            // Clean the string and decode it
            $image = str_replace($replace, '', $image_64); 
            $image = str_replace(' ', '+', $image); 
            $imageName = 'photos/' . Str::random(10) . '.' . $extension; // Generate new unique name

            // 4. Save new file to Storage (public disk)
            Storage::disk('public')->put($imageName, base64_decode($image));

            // 5. Delete the old file to save space (Optional)
            if ($photo->path && Storage::disk('public')->exists($photo->path)) {
                Storage::disk('public')->delete($photo->path);
            }

            // 6. Update Database
            $photo->path = $imageName;
            $photo->save();

            return response()->json(['success' => true, 'message' => 'Image saved successfully']);

        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * Delete an entire photo group and renumber subsequent groups
     */
    public function deleteGroup(Request $request, Inspection $inspection)
    {
        // Check if inspection is approved
        if ($inspection->status === 'approved') {
            return back()->with('error', 'Cannot delete photo groups from approved inspections.');
        }

        $groupNumber = $request->input('group_number');

        DB::transaction(function () use ($inspection, $groupNumber) {
            // Get all photos in this group
            $photos = Photo::where('inspection_id', $inspection->id)
                ->where('photo_group', $groupNumber)
                ->get();

            // Delete files and records
            foreach ($photos as $photo) {
                Storage::disk('public')->delete($photo->path);
                Storage::disk('public')->delete(dirname($photo->path) . '/thumb_' . $photo->filename);
                $photo->delete();
            }

            // Renumber all subsequent groups
            Photo::where('inspection_id', $inspection->id)
                ->where('photo_group', '>', $groupNumber)
                ->orderBy('photo_group')
                ->get()
                ->each(function ($photo) {
                    $photo->photo_group -= 1;
                    $photo->save();
                });
        });

        Activity::create([
            'action' => 'Deleted Photo Group',
            'details' => "Deleted Photo Group $groupNumber from Inspection " . $inspection->report_no,
            'user_id' => Auth::id(),
            'subject_id' => $inspection->id,
        ]);

        // Determine which group to scroll to after deletion
        // If the deleted group was the last one, scroll to the new last group
        // Otherwise, scroll to what is now at the deleted group's position (the next group that moved up)
        $remainingGroups = Photo::where('inspection_id', $inspection->id)
            ->distinct('photo_group')
            ->pluck('photo_group')
            ->sort()
            ->values();

        $scrollToGroup = null;
        if ($remainingGroups->isNotEmpty()) {
            // If the deleted group number still exists (a later group moved into its position), scroll to it
            // Otherwise scroll to the last group
            $scrollToGroup = $remainingGroups->contains($groupNumber) ? $groupNumber : $remainingGroups->last();
        }

        return redirect()->route('photos.index', $inspection)
            ->with('success', 'Photo group deleted and numbering updated.')
            ->with('scroll_to', $scrollToGroup ? 'group-' . $scrollToGroup : null);
    }

    /**
     * Update photo positions (drag and drop reordering)
     */
    public function updatePositions(Request $request, Inspection $inspection)
    {
        // Check if inspection is approved
        if ($inspection->status === 'approved') {
            return response()->json(['success' => false, 'message' => 'Cannot modify approved inspections.'], 403);
        }

        $request->validate([
            'photos' => 'required|array',
            'photos.*.id' => 'required|exists:photos,id',
            'photos.*.photo_group' => 'required|integer',
            'photos.*.group_position' => 'required|integer',
        ]);

        DB::transaction(function () use ($request, $inspection) {
            foreach ($request->photos as $photoData) {
                Photo::where('id', $photoData['id'])
                    ->where('inspection_id', $inspection->id)
                    ->update([
                        'photo_group' => $photoData['photo_group'],
                        'group_position' => $photoData['group_position'],
                    ]);
            }
        });

        return response()->json(['success' => true, 'message' => 'Photos reordered successfully.']);
    }

    /**
     * Replace/update an existing photo
     */
    public function replace(Request $request, Photo $photo)
    {
        // Check if inspection is approved
        if ($photo->inspection->status === 'approved') {
            return back()->with('error', 'Cannot replace photos in approved inspections.');
        }

        $request->validate([
            'photo' => 'required|image|max:10240', // Max 10MB
        ]);

        try {
            $file = $request->file('photo');
            
            // Delete old files
            Storage::disk('public')->delete($photo->path);
            Storage::disk('public')->delete(dirname($photo->path) . '/thumb_' . $photo->filename);

            // Keep the same filename pattern
            $sanitizedReportNo = preg_replace('/[^a-zA-Z0-9_-]/', '_', $photo->inspection->report_no);
            $extension = $file->getClientOriginalExtension();
            $filename = $sanitizedReportNo . '_G' . $photo->photo_group . '_P' . $photo->group_position . '_' . date('Ymd_His') . '_' . uniqid() . '.' . $extension;
            
            // Store new file
            $path = $file->storeAs('inspections/' . $photo->inspection_id, $filename, 'public');

            // Create thumbnail
            try {
                $img = Image::read($file);
                $img->scale(width: 800);
                Storage::disk('public')->put(
                    'inspections/' . $photo->inspection_id . '/thumb_' . $filename,
                    $img->encode()
                );
            } catch (\Exception $e) {
                // Continue if thumbnail fails
            }

            // Update database
            $photo->update([
                'filename' => $filename,
                'path' => $path,
            ]);

            Activity::create([
                'action' => 'Replaced Photo',
                'details' => "Replaced Photo " . $photo->photo_number . " in Inspection " . $photo->inspection->report_no,
                'user_id' => Auth::id(),
                'subject_id' => $photo->inspection_id,
            ]);

            // Check if AJAX request
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => true, 'message' => 'Photo replaced successfully.']);
            }

            return back()->with('success', 'Photo replaced successfully.');
        } catch (\Exception $e) {
            // Check if AJAX request
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Failed to replace photo: ' . $e->getMessage()], 500);
            }
            
            return back()->with('error', 'Failed to replace photo: ' . $e->getMessage());
        }
    }
}
