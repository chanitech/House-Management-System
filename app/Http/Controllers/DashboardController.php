<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Classroom;
use App\Models\House;
use App\Models\Point;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
{
    $usersCount = User::count();
    $classroomsCount = Classroom::count();
    $housesCount = House::count();

    $studentsCount = User::where('role', 'student')->count();
    $teachersCount = User::where('role', 'teacher')->count();
    $staffCount = User::where('role', 'staff')->count();

    $houses = House::withSum('points', 'points')->get();
    $houseNames = $houses->pluck('name');
    $housePoints = $houses->pluck('points_sum_points')->map(fn($val) => $val ?? 0);

    // Example dummy weekly data
    $weeklyPoints = [5, 8, 6, 9, 7, 4, 10];

    return view('dashboard', compact(
        'usersCount',
        'classroomsCount',
        'housesCount',
        'studentsCount',
        'teachersCount',
        'staffCount',
        'houseNames',
        'housePoints',
        'weeklyPoints'
    ));
}
}
