<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Point;
use App\Models\User;
use Illuminate\Support\Facades\Auth;


class PointController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $points = Point::with(['student', 'teacher'])->get();
        return view('points.index', compact('points'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $students = User::where('role', 'student')->get();
        return view('points.create', compact('students'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'points' => 'required|integer',
            'type' => 'required|in:positive,negative',
            'reason' => 'nullable|string'
        ]);
    
        // Save the point
        Point::create([
            'user_id' => $request->user_id,
            'teacher_id' => Auth::id(),
            'points' => $request->type === 'negative' ? -abs($request->points) : abs($request->points),
            'type' => $request->type,
            'reason' => $request->reason
        ]);
    
        // Role-based redirection
        /** @var \App\Models\User $user */
        $user = Auth::user();
    
        if ($user->role !== 'admin') {
            return redirect()->route('points.create')->with('success', 'Point awarded successfully!');
        }
    
        return redirect()->route('points.index')->with('success', 'Point awarded successfully!');
    }
    

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        return redirect()->route('points.index');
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
    public function destroy(Point $point) {
        $point->delete();
        return redirect()->route('points.index')->with('success', 'Point deleted successfully!');
    }
}
