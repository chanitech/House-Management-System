@extends('adminlte::page')

@section('title', 'Classrooms')

@section('content_header')
    <h1 class="fas fa-fw fa-school"></h1>
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Classroom List</h3>
            <div class="card-tools">
                <a href="{{ route('classrooms.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add Classroom
                </a>
            </div>
        </div>

        <div class="card-body">
            <table id="classroomsTable" class="table table-striped table-bordered">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($classrooms as $classroom)
                        <tr>
                            <td>{{ $classroom->name }}</td>
                            <td>
                                <a href="{{ route('classrooms.edit', $classroom->id) }}" class="btn btn-warning btn-sm">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <form action="{{ route('classrooms.destroy', $classroom->id) }}" method="POST" style="display:inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure?')">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection

@section('js')
    <script>
        $(document).ready(function () {
            $('#classroomsTable').DataTable();
        });
    </script>
@endsection
