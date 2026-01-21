@extends('adminlte::page')

@section('title', 'Top Students & Houses')

@section('content_header')
    <h1><i class="fas fa-chart-line"></i> Top Students & Houses</h1>
@endsection

@section('content')
<div class="row">
    <!-- Filter Card -->
    <div class="col-md-12">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h3 class="card-title"><i class="fas fa-filter"></i> Filter Reports</h3>
            </div>
            <div class="card-body">
                <form method="GET" action="{{ route('reports.index') }}">
                    <div class="form-row">
                        <!-- Quick Filter -->
                        <div class="col-md-3">
                            <label for="filter"><b>Quick Filter:</b></label>
                            <select name="filter" id="filter" class="form-control">
                                <option value="">-- Choose --</option>
                                <option value="week" {{ request('filter') === 'week' ? 'selected' : '' }}>This Week</option>
                                <option value="month" {{ request('filter') === 'month' ? 'selected' : '' }}>This Month</option>
                                <option value="year" {{ request('filter') === 'year' ? 'selected' : '' }}>This Year</option>
                            </select>
                        </div>

                        <!-- From Date -->
                        <div class="col-md-3">
                            <label for="from"><b>From:</b></label>
                            <input type="date" name="from" class="form-control" value="{{ request('from') }}">
                        </div>

                        <!-- To Date -->
                        <div class="col-md-3">
                            <label for="to"><b>To:</b></label>
                            <input type="date" name="to" class="form-control" value="{{ request('to') }}">
                        </div>

                        <!-- Submit Button -->
                        <div class="col-md-3 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary btn-block">
                                <i class="fas fa-search"></i> Apply Filter
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>


    <div class="mb-3">
        <a href="{{ route('reports.export.excel', request()->query()) }}" class="btn btn-success">
            <i class="fas fa-file-excel"></i> Export to Excel
        </a>
        <a href="{{ route('reports.export.pdf', request()->query()) }}" class="btn btn-danger">
            <i class="fas fa-file-pdf"></i> Export to PDF
        </a>
    </div>
    

    <!-- Top Students Table -->
    <div class="col-md-12">
        <div class="card">
            <div class="card-header bg-success text-white">
                <h3 class="card-title"><i class="fas fa-user-graduate"></i> Top Students</h3>
            </div>
            <div class="card-body">
                <table class="table table-bordered table-hover">
                    <thead>
                        <tr>
                            <th>Rank</th>
                            <th>Student</th>
                            <th>House</th>
                            <th>Points</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($topStudents as $index => $student)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td>{{ $student->name }}</td>
                                <td>{{ $student->house->name ?? 'N/A' }}</td>
                                <td><span class="badge badge-info">{{ $student->points_sum_points ?? 0 }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- House Rankings Table -->
    <div class="col-md-12">
        <div class="card">
            <div class="card-header bg-warning text-white">
                <h3 class="card-title"><i class="fas fa-home"></i> House Rankings</h3>
            </div>
            <div class="card-body">
                <table class="table table-bordered table-hover">
                    <thead>
                        <tr>
                            <th>Rank</th>
                            <th>House</th>
                            <th>Total Points</th>
                            <th>Top Student</th>
                            <th>Top Student Points</th>
                            
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($topHouses as $house)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $house->name }}</td>
                                <td><span class="badge badge-success">{{ $house->total_points ?? 0 }}</span></td>
                                <td>{{ $house->top_student->name ?? 'N/A' }}</td>
                                <td><span class="badge badge-info">{{ $house->top_student_points }}</span></td>
                                
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Top Negative Students Table -->
<div class="col-md-12">
    <div class="card">
        <div class="card-header bg-danger text-white">
            <h3 class="card-title"><i class="fas fa-user-times"></i> Students with Most Negative Points</h3>
        </div>
        <div class="card-body">
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>Rank</th>
                        <th>Student</th>
                        <th>House</th>
                        <th>Negative Points</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($topNegativeStudents as $index => $student)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>{{ $student->name }}</td>
                            <td>{{ $student->house->name ?? 'N/A' }}</td>
                            <td><span class="badge badge-danger">{{ abs($student->negative_points_sum) }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

</div>
@endsection
