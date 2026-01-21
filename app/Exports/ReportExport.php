<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\House;
use App\Models\Point;
use Illuminate\Support\Facades\DB;

class ReportExport implements FromView
{
    protected $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    public function view(): View
    {
        $from = $this->request->from;
        $to = $this->request->to;
        $filter = $this->request->filter;

        $dateRange = null;

        if ($filter === 'week') {
            $dateRange = [now()->startOfWeek(), now()->endOfWeek()];
        } elseif ($filter === 'month') {
            $dateRange = [now()->startOfMonth(), now()->endOfMonth()];
        } elseif ($filter === 'year') {
            $dateRange = [now()->startOfYear(), now()->endOfYear()];
        } elseif ($from && $to) {
            $dateRange = [$from . ' 00:00:00', $to . ' 23:59:59'];
        }

        // Collect only students who have points in the date range
        $query = Point::query();
        if ($dateRange) {
            $query->whereBetween('created_at', $dateRange);
        }
        $studentIds = $query->pluck('user_id')->unique();

        // Top Positive Students
        $topStudents = User::whereIn('id', $studentIds)
            ->with('house')
            ->withSum(['points' => function ($q) use ($dateRange) {
                if ($dateRange) $q->whereBetween('created_at', $dateRange);
            }], 'points')
            ->orderByDesc('points_sum_points')
            ->take(20)
            ->get();

        // Top Negative Students
        $topNegativeStudents = User::whereIn('id', $studentIds)
            ->with('house')
            ->withSum(['points as negative_points_sum' => function ($q) use ($dateRange) {
                $q->where('type', 'negative'); // assuming 'type' column marks negative
                if ($dateRange) {
                    $q->whereBetween('created_at', $dateRange);
                }
            }], 'points')
            ->orderBy('negative_points_sum', 'asc') // lowest first (more negative)
            ->take(10)
            ->get();

        // House Rankings
        $houses = House::with(['students' => function ($q) use ($dateRange) {
            $q->withSum(['points' => function ($p) use ($dateRange) {
                if ($dateRange) $p->whereBetween('created_at', $dateRange);
            }], 'points');
        }])->get();

        foreach ($houses as $house) {
            $house->total_points = $house->students->sum('points_sum_points');

            $topStudent = $house->students->sortByDesc('points_sum_points')->first();
            $house->top_student = $topStudent;
            $house->top_student_points = $topStudent?->points_sum_points ?? 0;
        }

        return view('reports.export-excel', [
            'topStudents' => $topStudents,
            'topNegativeStudents' => $topNegativeStudents,
            'topHouses' => $houses->sortByDesc('total_points')->values(),
            'filter' => $filter,
            'from' => $from,
            'to' => $to,
        ]);
    }
}
