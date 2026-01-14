<?php

use App\Http\Controllers\EquipmentController;
use App\Http\Controllers\ManagerInspectorController;
use App\Http\Controllers\FindingController;
use App\Http\Controllers\InspectionController;
use App\Http\Controllers\PhotoController;
use App\Http\Controllers\PhotoReportController;
use App\Http\Controllers\PlantController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RecommendationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

require __DIR__.'/auth.php';

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware(['auth'])->group(function () {
    
    // Dashboard
    Route::get('/dashboard', function () {
        $data = [];
        return view('dashboard', $data);
    })->name('dashboard');
    
    // Activities
    Route::get('/activities', function () {
        $user = Auth::user();
        $activities = \App\Models\Activity::where('user_id', $user->id)
            ->latest()
            ->paginate(50);
        return view('activities.index', compact('activities'));
    })->name('activities.index');

    // Manager-Only: Inspector Management
    Route::prefix('manager')->group(function () {
        Route::get('/inspectors', [ManagerInspectorController::class, 'index'])->name('inspectors.index');
        Route::get('/inspectors/{inspector}', [ManagerInspectorController::class, 'show'])->name('inspectors.show');
    });

    // Inspections
    Route::resource('inspections', InspectionController::class);

    // Email sending
    Route::post('/inspections/{inspection}/send-email', [InspectionController::class, 'sendEmailToInspector'])
    ->name('inspections.sendEmail');

    // ============================================================
    // FINDINGS & RECOMMENDATIONS (MANAGER & ADMIN ACCESS)
    // ============================================================
    
    // Findings - Import/Export/Templates
    Route::get('findings/export/json', [FindingController::class, 'export'])->name('findings.export');
    Route::post('findings/import/json', [FindingController::class, 'import'])->name('findings.import');
    Route::get('findings/download-csv-template', [FindingController::class, 'downloadCsvTemplate'])->name('findings.download-csv-template');
    Route::post('findings/import-csv', [FindingController::class, 'importCsv'])->name('findings.import-csv');
    // The Main Resource (Create, Edit, Update, Destroy) - EXCLUDING index
    Route::resource('findings', FindingController::class)->except(['index']);

    // Recommendations - Import/Export/Templates
    Route::get('recommendations/export/json', [RecommendationController::class, 'export'])->name('recommendations.export');
    Route::post('recommendations/import/json', [RecommendationController::class, 'import'])->name('recommendations.import');
    Route::get('recommendations/download-csv-template', [RecommendationController::class, 'downloadCsvTemplate'])->name('recommendations.download-csv-template');
    Route::post('recommendations/import-csv', [RecommendationController::class, 'importCsv'])->name('recommendations.import-csv');
    // The Main Resource (Create, Edit, Update, Destroy) - EXCLUDING index
    Route::resource('recommendations', RecommendationController::class)->except(['index']);

    // ============================================================

    // Photos
    Route::prefix('inspections/{inspection}/photos')->name('photos.')->group(function () {
        Route::get('/', [PhotoController::class, 'index'])->name('index');
        Route::post('/upload', [PhotoController::class, 'upload'])->name('upload');
        Route::post('/reorder', [PhotoController::class, 'reorder'])->name('reorder');
        Route::post('/update-positions', [PhotoController::class, 'updatePositions'])->name('update-positions');
        Route::delete('/delete-group', [PhotoController::class, 'deleteGroup'])->name('delete-group');
    });
    
    Route::delete('photos/{photo}', [PhotoController::class, 'destroy'])->name('photos.destroy');
    Route::post('photos/{photo}/replace', [PhotoController::class, 'replace'])->name('photos.replace');
    Route::post('/photos/{photo}/save-edit', [PhotoController::class, 'saveEditedImage'])->name('photos.save-edit');

    // Photo Reports
    Route::get('photos/{photo}/report/edit', [PhotoReportController::class, 'edit'])->name('photo-reports.edit');
    Route::put('photos/{photo}/report', [PhotoReportController::class, 'update'])->name('photo-reports.update');
    Route::get('photo-reports/bulk-edit', [PhotoReportController::class, 'bulkEdit'])->name('photo-reports.bulk-edit');
    Route::post('photo-reports/bulk-update', [PhotoReportController::class, 'bulkUpdate'])->name('photo-reports.bulk-update');
    
    // Reports
    Route::prefix('inspections')->name('inspections.')->group(function () {
        Route::get('{inspection}/report/preview', [ReportController::class, 'preview'])->name('report.preview');
        Route::put('{inspection}/report/update', [ReportController::class, 'updateFromPreview'])->name('report.update');
        Route::get('{inspection}/report/docx', [ReportController::class, 'generateDocx'])->name('generate');
        Route::get('{inspection}/report/preview-docx', [ReportController::class, 'previewDocx'])->name('preview');
    });

    // ============================================================
    // ADMIN ONLY AREA (STRICT)
    // ============================================================
    Route::middleware(['admin'])->group(function () {
        // User Management
        Route::resource('users', UserController::class);
        
        // Plants & Equipment
        Route::resource('plants', PlantController::class)->except(['index', 'show']);
        Route::get('plants/{plant}/equipment/download-template', [EquipmentController::class, 'downloadTemplate'])->name('equipment.download-template');
        Route::post('plants/{plant}/equipment/bulk-import', [EquipmentController::class, 'bulkImport'])->name('equipment.bulk-import');
        Route::post('equipment/{equipment}/photos', [EquipmentController::class, 'uploadPhoto'])->name('equipment.upload-photo');
        Route::delete('equipment-photos/{photo}', [EquipmentController::class, 'deletePhoto'])->name('equipment.delete-photo');
        Route::resource('equipment', EquipmentController::class)->except(['index', 'show']);
        
        // NOTICE: Finding/Recommendation routes are REMOVED from here to prevent conflicts.
    });

    // ============================================================
    // READ-ONLY & LIST ROUTES (ACCESSIBLE TO ALL AUTHENTICATED USERS)
    // ============================================================
    
    // Plants & Equipment Lists
    Route::get('plants', [PlantController::class, 'index'])->name('plants.index');
    Route::get('plants/{plant}', [PlantController::class, 'show'])->name('plants.show');
    Route::get('equipment', [EquipmentController::class, 'index'])->name('equipment.index');
    Route::get('equipment/{equipment}', [EquipmentController::class, 'show'])->name('equipment.show');
    
    // Library Lists (THIS WAS THE MISSING PART CAUSING THE CRASH)
    Route::get('findings', [FindingController::class, 'index'])->name('findings.index');
    Route::get('recommendations', [RecommendationController::class, 'index'])->name('recommendations.index');

    // Profile
    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Bulk download
    Route::post('/inspections/bulk-download', [App\Http\Controllers\InspectionController::class, 'bulkDownload'])->name('inspections.bulk_download');

    // Plant
    // In routes/web.php
Route::get('/plants/{plant}/equipment', [App\Http\Controllers\InspectionController::class, 'getEquipmentByPlant'])->name('plants.equipment');
});