<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SparepartIssue;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class SparepartMirPrintController extends Controller
{
    public function print(SparepartIssue $sparepartIssue): Response
    {
        Gate::authorize('view', $sparepartIssue);

        $sparepartIssue->load(['warehouse', 'items', 'creator', 'reservasiInspector', 'ciInspector']);

        $pdf = Pdf::loadView('pdf.sparepart_mir', [
            'issue' => $sparepartIssue,
        ])->setPaper('a4', 'portrait');

        $safeFilename = 'MIR_Sparepart_'.str_replace(['/', '\\'], '_', $sparepartIssue->mir_number).'.pdf';

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$safeFilename.'"',
        ]);
    }
}
