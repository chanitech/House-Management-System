@extends('adminlte::page')

@section('title', 'Edit Classroom')

@section('content_header')
    <h1>Edit Classroom</h1>
@endsection

@section('content')
    <div class="card">
        <div class="card-body">
            <form action="{{ route('classrooms.update', $classroom->id) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label>Name:</label>
                    <input type="text" name="name" class="form-control" value="{{ $classroom->name }}" required>
                </div>

                <button type="submit" class="btn btn-primary">Update</button>
            </form>
        </div>
    </div>
@endsection
