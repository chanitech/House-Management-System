<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\House;
use App\Models\User;
use App\Models\Point;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\ReportExport;
use Barryvdh\DomPDF\Facade\Pdf;


class ReportExportController extends Controller
{
    public function exportExcel(Request $request)
    {
        return Excel::download(new ReportExport($request), 'report.xlsx');
    }

    public function exportPDF(Request $request)
{
    $export = new ReportExport($request);
    $data = $export->view()->getData();

    $filter = $request->filter;
    $from = $request->from;
    $to = $request->to;

    // Pass filter/date data to view
    $pdf = PDF::loadView('reports.export-pdf', [
        'topStudents' => $data['topStudents'],
        'topNegativeStudents' => $data['topNegativeStudents'],
        'topHouses' => $data['topHouses'],
        'filter' => $filter,
        'from' => $from,
        'to' => $to,
    ]);

    // Auto-naming
    if ($filter === 'week') {
        $filename = 'Report-ThisWeek.pdf';
    } elseif ($filter === 'month') {
        $filename = 'Report-ThisMonth.pdf';
    } elseif ($filter === 'year') {
        $filename = 'Report-ThisYear.pdf';
    } elseif ($from && $to) {
        $filename = 'Report-' . \Carbon\Carbon::parse($from)->format('M-d') . '-to-' . \Carbon\Carbon::parse($to)->format('M-d') . '.pdf';
    } else {
        $filename = 'Report-AllTime.pdf';
    }

    return $pdf->download($filename);
}

}
