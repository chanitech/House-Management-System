@extends('adminlte::page')

@section('title', 'Add House')

@section('content_header')
    <h1>Add House</h1>
@endsection

@section('content')
    <div class="card">
        <div class="card-body">
            <form action="{{ route('houses.store') }}" method="POST">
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
