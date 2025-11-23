<?php

namespace App\Http\Controllers;

use App\Models\Inspection;
use App\Models\Photo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Laravel\Facades\Image;

class PhotoController extends Controller
{
    public function index(Inspection $inspection)
    {
        $photos = $inspection->photos()->with('photoReport')->get();
        
        return view('photos.index', compact('inspection', 'photos'));
    }

    public function upload(Request $request, Inspection $inspection)
    {
        $request->validate([
            'photos' => 'required|array',
            'photos.*' => 'image|mimes:jpeg,png,jpg|max:10240',
            'date_taken' => 'required|date',
        ]);

        $uploadedPhotos = [];
        $order = $inspection->photos()->max('order') ?? 0;

        foreach ($request->file('photos') as $file) {
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('inspections/' . $inspection->id, $filename, 'public');

            // Create thumbnail
            $img = Image::read($file);
            $img->scale(width: 800);
            Storage::disk('public')->put(
                'inspections/' . $inspection->id . '/thumb_' . $filename,
                $img->encode()
            );

            $order++;
            
            $photo = Photo::create([
                'inspection_id' => $inspection->id,
                'filename' => $filename,
                'path' => $path,
                'date_taken' => $request->date_taken,
                'order' => $order,
            ]);

            $uploadedPhotos[] = $photo;
        }

        return back()->with('success', count($uploadedPhotos) . ' photos uploaded successfully.');
    }

    public function destroy(Photo $photo)
    {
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