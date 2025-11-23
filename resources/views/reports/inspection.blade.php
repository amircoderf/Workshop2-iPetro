@php
    use Illuminate\Support\Str;

    // Group photos by category (optional for your findings summary)
    $externalPhotos = $inspection->photos->filter(fn($p) =>
        $p->photoReport &&
        Str::contains(Str::lower($p->photoReport->finding_text), [
            'external','insulation','foundation','nameplate','anchor','lifting','nozzle'
        ]) &&
        !Str::contains(Str::lower($p->photoReport->finding_text), 'internal')
    );

    $internalPhotos = $inspection->photos->filter(fn($p) =>
        $p->photoReport &&
        Str::contains(Str::lower($p->photoReport->finding_text), [
            'internal','baffle','dish head'
        ]) &&
        !Str::contains(Str::lower($p->photoReport->finding_text), 'external')
    );

    $ndtPhotos = $inspection->photos->filter(fn($p) =>
        $p->photoReport &&
        Str::contains(Str::lower($p->photoReport->finding_text), [
            'thickness','uttm','wall loss'
        ])
    );
@endphp

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>{{ $inspection->report_no }}</title>

    <style>
        @page { margin: 15mm 20mm; size: A4; }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9pt;
            line-height: 1.4;
        }

        .table { width: 100%; border-collapse: collapse; }
        .table-bordered td, .table-bordered th {
            border: 1px solid #000;
            padding: 6px 8px;
        }

        .header-title { font-size: 11pt; font-weight: bold; text-align: center; }

        .section-header {
            background: #000; color:#fff; padding:6px 10px;
            font-weight:bold; margin:15px 0 8px; font-size: 9pt;
        }

        .subheader {
            font-weight:bold; text-decoration:underline;
            margin:10px 0 5px; font-size: 9pt;
        }
        
        .page-break { page-break-before: always; }
    </style>
</head>

<body>

{{-- ======================================================
      PAGE 1: SUMMARY PAGE
====================================================== --}}
<table class="table table-bordered" style="margin-bottom:10px;">
    <tr>
        <td rowspan="2" style="width:65%; vertical-align:middle;">
            <div class="header-title">MAJOR TURNAROUND {{ date('Y') }}</div>
            <div class="header-title">PRESSURE VESSEL INSPECTION REPORT</div>
        </td>
        <td style="width:20%;"><strong>Report no.:</strong></td>
        <td style="width:15%;">{{ $inspection->report_no }}</td>
    </tr>
    <tr>
        <td><strong>Report date.:</strong></td>
        <td>{{ $inspection->report_date->format('d M Y') }}</td>
    </tr>
</table>

<table class="table table-bordered" style="margin-bottom:12px;">
    <tr>
        <td style="width:25%;"><strong>Equipment tag no:</strong></td>
        <td style="width:40%;">{{ $inspection->equipment->tag_no }}</td>
        <td style="width:35%; vertical-align:top;" rowspan="3">
            <strong>Plant/Unit/Area:</strong> {{ $inspection->equipment->plant->name }}<br>
            <strong>DOSH registration no.:</strong> {{ $inspection->equipment->dosh_reg_no }}
        </td>
    </tr>
    <tr>
        <td><strong>Equipment description:</strong></td>
        <td>{{ $inspection->equipment->description }}</td>
    </tr>
    <tr><td colspan="2"></td></tr>
</table>


{{-- ======================================================
                      FINDINGS SUMMARY
====================================================== --}}
<div class="section-header">FINDINGS, NDTs & RECOMMENDATIONS</div>

<p style="font-size:8pt; margin-bottom:8px;">
    <strong>Condition:</strong> With respect to the internal surface, describe and state location of any scales, oils or other deposits. 
    Give location and extent of any corrosion and state whether active or inactive. State location and extent of any erosion, 
    grooving, bulging, warping, cracking or similar condition. Report on any defective rivets bowed, loose or broken stays. 
    State condition of all tubes, tube end, coils nipples, etc. Report condition of setting, linings, baffles, support, etc. 
    Describe major changes or repairs made since last inspection.
</p>

<div class="subheader">FINDINGS</div>
<p style="font-size:8pt; margin:4px 0;"><strong>Initial/Pre-Inspection</strong> - Not applicable</p>
<p style="font-size:8pt; margin:4px 0 6px;"><strong>Post/Final Inspection</strong></p>

@if($externalPhotos->count())
<div style="font-weight:bold; margin:8px 0 4px;">External</div>
@foreach($externalPhotos as $index => $p)
    <p style="margin:3px 0; font-size:9pt;">
        {{ $index + 1 }}.{{ $loop->iteration }} {{ $p->photoReport->finding_text }}
    </p>
@endforeach
@endif

@if($internalPhotos->count())
<div style="font-weight:bold; margin:8px 0 4px;">Internal</div>
@foreach($internalPhotos as $index => $p)
    <p style="margin:3px 0; font-size:9pt;">
        {{ $index + 2 }}.{{ $loop->iteration }} {{ $p->photoReport->finding_text }}
    </p>
@endforeach
@endif

@if($ndtPhotos->count())
<div style="font-weight:bold; margin:8px 0 4px;">NON-DESTRUCTIVE TESTINGS</div>
@foreach($ndtPhotos as $p)
    <p style="margin:3px 0; font-size:9pt;">{{ $p->photoReport->finding_text }}</p>
@endforeach
@endif

<div class="subheader">RECOMMENDATIONS</div>
@php $hasRecommendations = false; @endphp
@foreach($inspection->photos as $photo)
    @if($photo->photoReport && $photo->photoReport->recommendation_text && $photo->photoReport->recommendation_text !== 'Nil.')
        @php $hasRecommendations = true; @endphp
        <p style="margin:3px 0; font-size:9pt;">
            {{ $loop->iteration }}.{{ $loop->iteration }}: {{ $photo->photoReport->recommendation_text }}
        </p>
    @endif
@endforeach
@if(!$hasRecommendations)
    <p style="margin:3px 0; font-size:9pt;">No specific recommendations at this time.</p>
@endif


{{-- ======================================================
                      SIGNATURE SECTION
====================================================== --}}
<table class="table table-bordered" style="margin-top:12px;">
    <tr>
        <td style="width:33%;"><strong>Inspected by:</strong><br>{{ $inspection->inspector->name }}</td>
        <td style="width:33%;"><strong>Reviewed by:</strong></td>
        <td style="width:34%;"><strong>Approved by (Client):</strong></td>
    </tr>
</table>

<table class="table table-bordered" style="margin-top:8px;">
    <tr>
        <td>
            <strong>Recommendation/Comment by DOSH Officer (if applicable):</strong><br>
            Name: ________________ Signature: ________________ Date: ________________
        </td>
    </tr>
</table>

<table class="table table-bordered" style="margin-top:8px;">
    <tr>
        <td>
            <strong>Action taken by {{ $inspection->equipment->plant->name }} on recommendation by DOSH (if applicable):</strong><br>
            Name: ________________ Signature: ________________ Date: ________________
        </td>
    </tr>
</table>


{{-- ======================================================
      PAGE 2+: INDIVIDUAL PHOTO REPORTS (Multiple per page)
====================================================== --}}
@php
    $photosChunked = $inspection->photos->chunk(3); // 3 photos per page
@endphp

@foreach($photosChunked as $photoGroup)
    <div class="page-break"></div>

    {{-- Header for each photo report page --}}
    <table class="table table-bordered" style="margin-bottom:10px;">
        <tr>
            <td rowspan="2" style="width:65%; vertical-align:middle;">
                <div class="header-title">MAJOR TURNAROUND {{ date('Y') }}</div>
                <div class="header-title">PRESSURE VESSEL INSPECTION REPORT</div>
            </td>
            <td style="width:20%;"><strong>Report no.:</strong></td>
            <td style="width:15%;">{{ $inspection->report_no }}</td>
        </tr>
        <tr>
            <td><strong>Report date.:</strong></td>
            <td>{{ $inspection->report_date->format('d M Y') }}</td>
        </tr>
    </table>

    <table class="table table-bordered" style="margin-bottom:12px;">
        <tr>
            <td style="width:25%;"><strong>Equipment tag no:</strong></td>
            <td style="width:40%;">{{ $inspection->equipment->tag_no }}</td>
            <td style="width:35%; vertical-align:top;" rowspan="2">
                <strong>Plant/Unit/Area:</strong> {{ $inspection->equipment->plant->name }}<br>
                <strong>DOSH registration no.:</strong> {{ $inspection->equipment->dosh_reg_no }}
            </td>
        </tr>
        <tr>
            <td><strong>Equipment description:</strong></td>
            <td>{{ $inspection->equipment->description }}</td>
        </tr>
    </table>

    <div class="section-header">PHOTOS REPORT</div>

    {{-- Loop through photos in this group --}}
    @foreach($photoGroup as $photo)
        {{-- Photo and findings layout --}}
        <table style="width:100%; border-collapse:collapse; margin-bottom:12px;">
            <tr>
                {{-- LEFT: Photo Column --}}
                <td style="width:45%; vertical-align:top; padding-right:8px;">
                    <div style="font-weight:bold; font-size:9pt; margin-bottom:6px;">
                        Photo {{ $loop->parent->iteration * 3 - 3 + $loop->iteration }}
                    </div>
                    
                    <div style="text-align:center; margin-bottom:6px;">
                        <img src="{{ public_path('storage/' . $photo->path) }}"
                             style="max-width:100%; max-height:200px; object-fit:contain; border:1px solid #000;">
                    </div>
                    
                    @if($photo->caption)
                        <div style="font-size:7pt; color:#555; text-align:center;">
                            {{ $photo->caption }}
                        </div>
                    @endif
                </td>

                {{-- RIGHT: Findings and Recommendations --}}
                <td style="width:55%; vertical-align:top; padding-left:8px;">
                    <div style="margin-bottom:10px;">
                        <div style="font-weight:bold; font-size:9pt; margin-bottom:4px;">Finding:</div>
                        <div style="font-size:8.5pt; line-height:1.3;">
                            {{ $photo->photoReport?->finding_text ?? 'No findings recorded.' }}
                        </div>
                    </div>

                    <div>
                        <div style="font-weight:bold; font-size:9pt; margin-bottom:4px;">Recommendation:</div>
                        <div style="font-size:8.5pt; line-height:1.3;">
                            {{ $photo->photoReport?->recommendation_text ?? 'Nil.' }}
                        </div>
                    </div>
                </td>
            </tr>
        </table>
    @endforeach

    {{-- Inspector signature at bottom of each page --}}
    <div style="font-size:9pt; margin-top:15px; border-top:1px solid #ccc; padding-top:8px;">
        <strong>Inspected by:</strong> {{ $inspection->inspector->name }} 
        &nbsp;&nbsp;&nbsp;&nbsp;
        <strong>Date:</strong> {{ $inspection->report_date->format('d M Y') }}
    </div>
@endforeach


</body>
</html>