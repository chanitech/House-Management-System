@extends('adminlte::page')

@section('title', 'Edit House')

@section('content_header')
    <h1>Edit House</h1>
@endsection

@section('content')
    <div class="card">
        <div class="card-body">
            <form action="{{ route('houses.update', $house->id) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label>Name:</label>
                    <input type="text" name="name" class="form-control" value="{{ $house->name }}" required>
                </div>

                <button type="submit" class="btn btn-primary">Update</button>
            </form>
        </div>
    </div>
@endsection
