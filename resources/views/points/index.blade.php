@extends('adminlte::page')

@section('title', 'Points Management')

@section('content_header')
    <h1><i class="fas fa-star-half-alt"></i> Points Awarded</h1>
@endsection

@section('content')
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Points Log</h3>
            <div class="card-tools">
                <a href="{{ route('points.create') }}" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus"></i> Award Points
                </a>
            </div>
        </div>

        <div class="card-body">
            <table id="pointsTable" class="table table-striped table-bordered">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Teacher</th>
                        <th>Points</th>
                        <th>Type</th>
                        <th>Reason</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($points as $point)
                        <tr>
                            <td>{{ $point->student->name }}</td>
                            <td>{{ $point->teacher->name ?? 'N/A' }}</td>
                            <td>
                                <span class="badge {{ $point->type == 'positive' ? 'badge-success' : 'badge-danger' }}">
                                    {{ $point->points }}
                                </span>
                            </td>
                            <td>
                                <span class="badge {{ $point->type == 'positive' ? 'badge-success' : 'badge-danger' }}">
                                    {{ ucfirst($point->type) }}
                                </span>
                            </td>
                            <td>{{ $point->reason ?? '-' }}</td>
                            <td>{{ $point->created_at->format('d M Y') }}</td>
                            <td>
                                <form action="{{ route('points.destroy', $point->id) }}" method="POST" style="display:inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure?')">
                                        <i class="fas fa-trash-alt"></i>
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

@section('css')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap4.min.css">
@endsection

@section('js')
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap4.min.js"></script>
    <script>
        $(document).ready(function () {
            $('#pointsTable').DataTable({
                "paging": true,
                "searching": true,
                "ordering": true,
                "info": true,
                "autoWidth": false
            });
        });
    </script>
@endsection
