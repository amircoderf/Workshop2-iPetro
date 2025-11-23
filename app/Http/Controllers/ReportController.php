<?php

namespace App\Http\Controllers;

use App\Models\Inspection;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function generate(Inspection $inspection)
    {
    $inspection->load([
        'inspector',
        'manager',
        'equipment.plant',
        'photos.photoReport.finding',
        'photos.photoReport.recommendation'
    ]);

    $pdf = Pdf::loadView('reports.inspection', compact('inspection'));
    $pdf->setPaper('a4', 'portrait');

    $filename = preg_replace('/[^A-Za-z0-9_\-]/', '_', $inspection->report_no) . '.pdf';

    return $pdf->download($filename);
    }

    public function preview(Inspection $inspection)
    {
        $inspection->load([
            'inspector',
            'manager',
            'equipment.plant',
            'photos.photoReport.finding',
            'photos.photoReport.recommendation'
        ]);

        return view('reports.inspection', compact('inspection'));
    }
}