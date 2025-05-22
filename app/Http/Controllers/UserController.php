<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Classroom;
use App\Models\House;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $users = User::with(['classroom', 'house'])->get();
        return view('users.index', compact('users'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $classrooms = Classroom::all();
        $houses = House::all();
        return view('users.create', compact('classrooms', 'houses'));
    }

    public function studentsByClass()
    {
    $classrooms = Classroom::has('students')->withCount('students')->get();
    return view('students.index', compact('classrooms'));
    }

public function studentsInClass($id)
    {
    $classroom = Classroom::with(['students.house'])->findOrFail($id);
    return view('students.list', compact('classroom'));
    }

public function studentProfile($id)
    {
    $student = User::with(['classroom', 'house', 'points'])->where('role', 'student')->findOrFail($id);

    $positivePoints = $student->points()->where('type', 'positive')->get();
    $negativePoints = $student->points()->where('type', 'negative')->get();

    return view('students.profile', compact('student', 'positivePoints', 'negativePoints'));
    }


    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:6',
            'role' => 'required|in:student,teacher,staff,parent,admin',
            'classroom_id' => 'nullable|exists:classrooms,id',
            'house_id' => 'nullable|exists:houses,id',
        ]);

        try {
            // If classroom_id or house_id are empty, set them as NULL
            $classroom_id = $request->filled('classroom_id') ? $request->classroom_id : null;
            $house_id = $request->filled('house_id') ? $request->house_id : null;

            User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role' => strtolower($request->role),
                'classroom_id' => $classroom_id,
                'house_id' => $house_id,
            ]);

            return redirect()->route('users.index')->with('success', 'User created successfully!');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', 'Failed to create user: ' . $e->getMessage());
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(User $user) 
    {
        $classrooms = Classroom::all();
        $houses = House::all();
        return view('users.edit', compact('user', 'classrooms', 'houses'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, User $user) 
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'role' => 'required|in:student,teacher,staff,parent,admin',
            'classroom_id' => 'nullable|exists:classrooms,id',
            'house_id' => 'nullable|exists:houses,id',
            'password' => 'nullable|min:6',
        ]);

        try {
            // Only hash password if provided
            $data = $request->only(['name', 'email', 'role', 'classroom_id', 'house_id']);
            if ($request->filled('password')) {
                $data['password'] = Hash::make($request->password);
            }

            $user->update($data);
            return redirect()->route('users.index')->with('success', 'User updated successfully!');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to update user: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(User $user) 
    {
        try {
            $user->delete();
            return redirect()->route('users.index')->with('success', 'User deleted successfully!');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to delete user: ' . $e->getMessage());
        }
    }
}
