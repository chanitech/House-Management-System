<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Point;
use App\Models\Report;
use App\Models\User;
use App\Models\House;
use Illuminate\Support\Facades\DB;


class ReportController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
{
    $filter = $request->input('filter');
    $from = $request->input('from');
    $to = $request->input('to');

    $queryDateRange = null;
    if ($filter === 'week') {
        $queryDateRange = [now()->startOfWeek(), now()->endOfWeek()];
    } elseif ($filter === 'month') {
        $queryDateRange = [now()->startOfMonth(), now()->endOfMonth()];
    } elseif ($filter === 'year') {
        $queryDateRange = [now()->startOfYear(), now()->endOfYear()];
    } elseif ($from && $to) {
        $queryDateRange = [$from . ' 00:00:00', $to . ' 23:59:59'];
    }

    // Filter Points by date
    $pointQuery = Point::query();
    if ($queryDateRange) {
        $pointQuery->whereBetween('created_at', $queryDateRange);
    }
    $studentIds = $pointQuery->pluck('user_id')->unique();

    // ✅ Top Positive Students
    $topStudents = User::whereIn('id', $studentIds)
        ->with('house')
        ->withSum(['points' => function ($q) use ($queryDateRange) {
            if ($queryDateRange) {
                $q->whereBetween('created_at', $queryDateRange);
            }
        }], 'points')
        ->orderByDesc('points_sum_points')
        ->take(10)
        ->get();

        $topNegativeStudents = \App\Models\User::whereIn('id', $studentIds)
        ->with('house')
        ->withAggregate(['points as negative_points_sum' => function ($q) use ($queryDateRange) {
            $q->select(DB::raw('COALESCE(SUM(points), 0)'))
              ->where('type', 'negative');
            if ($queryDateRange) {
                $q->whereBetween('created_at', $queryDateRange);
            }
        }], null)
        ->orderBy('negative_points_sum', 'asc')
        ->take(20)
        ->get();
    

    // ✅ House Rankings
    $houses = House::with(['students' => function ($q) use ($queryDateRange) {
        $q->withSum(['points' => function ($p) use ($queryDateRange) {
            if ($queryDateRange) {
                $p->whereBetween('created_at', $queryDateRange);
            }
        }], 'points');
    }])->get();

    foreach ($houses as $house) {
        $house->total_points = $house->students->sum('points_sum_points');

        $topStudent = $house->students->sortByDesc('points_sum_points')->first();
        $house->top_student = $topStudent;
        $house->top_student_points = $topStudent?->points_sum_points ?? 0;
    }

    $topHouses = $houses->sortByDesc('total_points')->values(); // reindex for loop

    return view('reports.index', compact('topStudents', 'topHouses', 'filter', 'from', 'to', 'topNegativeStudents'));
}

    


    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
