<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\House;

class HouseController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $houses = House::all();
        return view('houses.index', compact('houses'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('houses.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request) 
    {
        $request->validate([
            'name' => 'required|string|max:255'
        ]);

        House::create(['name' => $request->name]);

        return redirect()->route('houses.index')->with('success', 'House created successfully!');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        return redirect()->route('houses.index');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(House $house) {
        return view('houses.edit', compact('house'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, House $house) {
        $request->validate([
            'name' => 'required|string|max:255'
        ]);

        $house->update($request->all());

        return redirect()->route('houses.index')->with('success', 'House updated successfully!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(House $house) {
        $house->delete();
        return redirect()->route('houses.index')->with('success', 'House deleted successfully!');
    }
}
