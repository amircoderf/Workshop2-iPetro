<?php
// routes/web.php
use App\Http\Controllers\InspectionController;
use App\Http\Controllers\PhotoController;
use App\Http\Controllers\PhotoReportController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

require __DIR__.'/auth.php';

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware(['auth'])->group(function () {
    
    // Dashboard
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');

    // Inspections
    Route::resource('inspections', InspectionController::class);

    // Photos
    Route::prefix('inspections/{inspection}/photos')->name('photos.')->group(function () {
        Route::get('/', [PhotoController::class, 'index'])->name('index');
        Route::post('/upload', [PhotoController::class, 'upload'])->name('upload');
        Route::post('/reorder', [PhotoController::class, 'reorder'])->name('reorder');
    });
    
    Route::delete('photos/{photo}', [PhotoController::class, 'destroy'])->name('photos.destroy');

    // Photo Reports
    Route::get('photos/{photo}/report/edit', [PhotoReportController::class, 'edit'])->name('photo-reports.edit');
    Route::put('photos/{photo}/report', [PhotoReportController::class, 'update'])->name('photo-reports.update');
    Route::get('photo-reports/bulk-edit', [PhotoReportController::class, 'bulkEdit'])->name('photo-reports.bulk-edit');
    Route::post('photo-reports/bulk-update', [PhotoReportController::class, 'bulkUpdate'])->name('photo-reports.bulk-update');

    // Reports
    Route::middleware(['auth'])->group(function () {
    Route::prefix('inspections')->name('inspections.')->group(function () {
        
        // DOCX Report Routes
        Route::get('{inspection}/report/docx', [ReportController::class, 'generateDocx'])
            ->name('generate');
        Route::get('{inspection}/report/preview-docx', [ReportController::class, 'previewDocx'])
            ->name('preview');
        
    });
});
});


