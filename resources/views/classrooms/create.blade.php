@extends('adminlte::page')

@section('title', 'Add Classroom')

@section('content_header')
    <h1>Add Classroom</h1>
@endsection

@section('content')
    <div class="card">
        <div class="card-body">
            <form action="{{ route('classrooms.store') }}" method="POST">
                @csrf
                <div class="form-group">
                    <label>Name:</label>
                    <input type="text" name="name" class="form-control" required>
                </div>

                <button type="submit" class="btn btn-primary">Save</button>
            </form>
        </div>
    </div>
@endsection
