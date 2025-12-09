<?php

namespace App\Http\Controllers;

use App\Models\Inspection;
use App\Models\Photo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Intervention\Image\Laravel\Facades\Image;

class PhotoController extends Controller
{
    public function index(Inspection $inspection)
    {
        // Get grouped photos
        $groupedPhotos = Photo::getGroupedPhotos($inspection->id);
        
        return view('photos.index', compact('inspection', 'groupedPhotos'));
    }

    public function upload(Request $request, Inspection $inspection)
    {
        // Check if inspection is approved
        if ($inspection->status === 'approved') {
            return back()->with('error', 'Cannot upload photos to approved inspections. Manager must revert to pending first.');
        }

        $request->validate([
            'photos' => 'required|array|max:3', // Max 3 photos per group
            'photos.*' => 'image|mimes:jpeg,png,jpg|max:10240',
            'date_taken' => 'required|date',
            'photo_group' => 'nullable|integer',
            'upload_type' => 'required|in:new_group,existing_group',
        ]);

        try {
            $uploadedPhotos = DB::transaction(function () use ($request, $inspection) {
                $uploadedPhotos = [];
                
                // Determine the photo group with pessimistic locking to prevent race conditions
                if ($request->upload_type === 'new_group' || !$request->photo_group) {
                    $photoGroup = Photo::where('inspection_id', $inspection->id)
                        ->lockForUpdate()
                        ->max('photo_group');
                    $photoGroup = ($photoGroup ?? 0) + 1;
                    $startPosition = 1;
                } else {
                    // Adding to existing group
                    $photoGroup = $request->photo_group;
                    $existingCount = Photo::where('inspection_id', $inspection->id)
                        ->where('photo_group', $photoGroup)
                        ->lockForUpdate()
                        ->count();
                        
                    if ($existingCount >= 3) {
                        throw new \Exception('Photo group already has 3 photos (maximum allowed).');
                    }
                    
                    if ($existingCount + count($request->file('photos')) > 3) {
                        throw new \Exception('Cannot add ' . count($request->file('photos')) . ' photos. Maximum 3 photos per group.');
                    }
                    
                    $startPosition = $existingCount + 1;
                }

                $position = $startPosition;
                foreach ($request->file('photos') as $file) {
                    // Use report_no and photo group/position for filename
                    $sanitizedReportNo = preg_replace('/[^a-zA-Z0-9_-]/', '_', $inspection->report_no);
                    $extension = $file->getClientOriginalExtension();
                    $filename = $sanitizedReportNo . '_G' . $photoGroup . '_P' . $position . '_' . date('Ymd_His') . '.' . $extension;
                    $path = $file->storeAs('inspections/' . $inspection->id, $filename, 'public');

                    // Create thumbnail
                    $img = Image::read($file);
                    $img->scale(width: 800);
                    Storage::disk('public')->put(
                        'inspections/' . $inspection->id . '/thumb_' . $filename,
                        $img->encode()
                    );
                    
                    $photo = Photo::create([
                        'inspection_id' => $inspection->id,
                        'photo_group' => $photoGroup,
                        'group_position' => $position,
                        'filename' => $filename,
                        'path' => $path,
                        'date_taken' => $request->date_taken,
                        'order' => ($photoGroup * 10) + $position, // For general ordering
                    ]);

                    $uploadedPhotos[] = $photo;
                    $position++;
                }

                return $uploadedPhotos;
            });

            return back()->with('success', count($uploadedPhotos) . ' photos uploaded successfully to Photo Group ' . $uploadedPhotos[0]->photo_group . '.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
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