<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Inspection;
use App\Models\Photo_report;
use App\Models\Finding;
use App\Models\Recommendation;
use App\Models\Photo;
use App\Models\Equipment;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FinRemController extends Controller
{
    public function showFinRem()
    {
        $reports = Inspection::all(); 
        $photos = Photo::all(); 
        $equipments = Equipment::all(); 
        $findings = Finding::all(); 
        $recommendations = Recommendation::all(); 
        return view('finrem', compact('reports', 'photos', 'equipments', 'findings', 'recommendations'));
    }

    public function showReportDetails($iid){
        $photo_reports = Photo_report::where('inspection_id', $iid)->get();
        $results  =[];
        foreach($photo_reports as $report){
            $finding = Finding::where('finding_id', $report->finding_id)->first();
            $recommendation = Recommendation::where('recommendation_id', $report->recommendation_id)->first();
            $photo = Photo::where('photo_id', $report->photo_id)->first();

            $results[] = [
                'report_id' => $report->photo_report_id,
                'finding' => $finding,
                'recommendation' => $recommendation,
                'photo' => $photo
            ];
        }

        $equipment_id = Inspection::where('inspection_id', $iid)->value('equipment_id');
        $used_photo_ids = Photo_report::pluck('photo_id')->toArray();
        
        // Only show photos that haven't been attached yet
        $photos_equipment = Photo::where('equipment_id', $equipment_id)
                             ->whereNotIn('photo_id', $used_photo_ids)
                             ->get();

        return response()->json([
            'report_data' => $results,
            'equipment_photos' => $photos_equipment 
        ]);
    }

    public function storePhotoReport(Request $request)
    {
        // 1. Validate the input
        $validated = $request->validate([
            'inspection_id' => 'required|exists:inspection,inspection_id',
            'photo_id' => 'required|exists:photo,photo_id',
            'finding_id' => 'required|exists:finding,finding_id',
            'recommendation_id' => 'required|exists:recommendation,recommendation_id',
        ]);

        // 2. Create the record in photo_reports table
        Photo_report::create([
            'inspection_id' => $validated['inspection_id'],
            'photo_id' => $validated['photo_id'],
            'finding_id' => $validated['finding_id'],
            'recommendation_id' => $validated['recommendation_id'],
        ]);

        // 3. Return success response
        return response()->json(['message' => 'Photo report linked successfully!']);
    }

    public function deletePhotoReport(Request $request)
    {
        $id = $request->input('report_id');

        $report = Photo_report::find($id);

        if ($report) {
            $report->delete();
            return response()->json(['message' => 'Record removed successfully.']);
        }

        return response()->json(['message' => 'Record not found.'], 404);
    }

    public function deletePhoto(Request $request) 
    {
        $photo = Photo::find($request->photo_id);
        if($photo) {
            // Optional: Delete file from storage
             if(Storage::disk('public')->exists($photo->file_path)){
                 Storage::disk('public')->delete($photo->file_path);
             }
            $photo->delete();
            return response()->json(['message' => 'Photo deleted']);
        }
        return response()->json(['message' => 'Error'], 404);
    }

    public function updatePhotoFromEditor(Request $request)
    {
        // Validate: expects photo_id and image (base64)
        $request->validate([
            'photo_id' => 'required|exists:photo,photo_id',
            'image' => 'required|string'
        ]);

        $photo = Photo::where('photo_id', $request->photo_id)->first();

        $image_64 = $request->input('image'); // data:image/png;base64,.....

        // get extension
        try {
            $pos  = strpos($image_64, ';');
            $type = explode(':', substr($image_64, 0, $pos))[1]; // e.g. image/png
            $extension = explode('/', $type)[1]; // png, jpeg, ...
        } catch (\Exception $e) {
            $extension = 'png';
        }

        // strip metadata
        $replace = substr($image_64, 0, strpos($image_64, ',') + 1);
        $image_base64 = str_replace($replace, '', $image_64);
        $image_base64 = str_replace(' ', '+', $image_base64);

        // filename and path inside storage/app/public
        $fileName = 'edited_' . time() . '_' . Str::random(6) . '.' . $extension;
        $relativePath = 'images/' . $fileName; // saved to storage/app/public/images/...

        // store
        try {
            Storage::disk('public')->put($relativePath, base64_decode($image_base64));
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed to save image to storage. ' . $e->getMessage()], 500);
        }

        // Delete old file to save space
        try {
            if ($photo->file_path && Storage::disk('public')->exists($photo->file_path)) {
                Storage::disk('public')->delete($photo->file_path);
            }
        } catch (\Exception $e) {
            // ignore deletion errors
        }

        // Update DB
        $photo->file_path = $relativePath;
        $photo->save();

        return response()->json(['message' => 'Photo updated successfully!']);
    }
}