@extends('layouts.app')

@section('content')
<div class="container">
    <h2>Student List</h2>
    <table class="table table-striped table-bordered">
        <thead>
            <tr>
                <th>Name</th>
                <th>Classroom</th>
                <th>House</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
        @foreach ($students as $student)
            <tr>
                <td>{{ $student->name }}</td>
                <td>{{ $student->classroom->name ?? 'N/A' }}</td>
                <td>{{ $student->house->name ?? 'N/A' }}</td>
                <td>
                    <a href="{{ route('students.report', $student->id) }}" class="btn btn-info btn-sm">
                        View Report
                    </a>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection
