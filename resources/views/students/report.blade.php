@extends('adminlte::page')

@section('title', 'Student Behaviour Report')

@section('content_header')
    <h1><i class="fas fa-user-graduate"></i> Behaviour Report: {{ $student->name }}</h1>
    <p><b>Class:</b> {{ $student->classroom->name ?? 'N/A' }}, 
       <b>House:</b> {{ $student->house->name ?? 'N/A' }}</p>
@endsection

@section('content')
<div class="row">

    <!-- Filter Card -->
    <div class="col-md-12">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h3 class="card-title"><i class="fas fa-filter"></i> Filter Report</h3>
            </div>
            <div class="card-body">
                <form method="GET" action="{{ route('students.report', $student->id) }}">
                    <div class="form-row">
                        <!-- Quick Filter -->
                        <div class="col-md-3">
                            <label><b>Quick Filter:</b></label>
                            <select name="filter" class="form-control">
                                <option value="">-- Choose --</option>
                                <option value="week" {{ request('filter') === 'week' ? 'selected' : '' }}>This Week</option>
                                <option value="month" {{ request('filter') === 'month' ? 'selected' : '' }}>This Month</option>
                                <option value="year" {{ request('filter') === 'year' ? 'selected' : '' }}>This Year</option>
                            </select>
                        </div>

                        <!-- From Date -->
                        <div class="col-md-3">
                            <label><b>From:</b></label>
                            <input type="date" name="from" class="form-control" value="{{ request('from') }}">
                        </div>

                        <!-- To Date -->
                        <div class="col-md-3">
                            <label><b>To:</b></label>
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

    <!-- Export Buttons -->
    <div class="mb-3 col-md-12">
        <a href="{{ route('reports.export.student.excel', [
                'id' => $student->id,
                'filter' => request('filter'),
                'from' => request('from'),
                'to' => request('to')
            ]) }}" class="btn btn-success">
            <i class="fas fa-file-excel"></i> Export to Excel
        </a>
        <a href="{{ route('reports.export.student.pdf', [
                'id' => $student->id,
                'filter' => request('filter'),
                'from' => request('from'),
                'to' => request('to')
            ]) }}" class="btn btn-danger">
            <i class="fas fa-file-pdf"></i> Export to PDF
        </a>
    </div>

    <!-- Positive Points Table -->
    <div class="col-md-12">
        <div class="card">
            <div class="card-header bg-success text-white">
                <h3 class="card-title">
                    <i class="fas fa-thumbs-up"></i> Positive Points 
                    <span class="badge badge-light">{{ $totalPositive }}</span>
                </h3>
            </div>
            <div class="card-body table-responsive">
                <table class="table table-bordered table-hover">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Points</th>
                            <th>Reason</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($positivePoints as $index => $point)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>{{ $point->points }}</td>
                            <td>{{ $point->reason }}</td>
                            <td>{{ $point->created_at->format('d M Y') }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="text-center">No positive points found.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Negative Points Table -->
    <div class="col-md-12">
        <div class="card">
            <div class="card-header bg-danger text-white">
                <h3 class="card-title">
                    <i class="fas fa-thumbs-down"></i> Negative Points 
                    <span class="badge badge-light">{{ abs($totalNegative) }}</span>
                </h3>
            </div>
            <div class="card-body table-responsive">
                <table class="table table-bordered table-hover">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Points</th>
                            <th>Reason</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($negativePoints as $index => $point)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>{{ abs($point->points) }}</td>
                            <td>{{ $point->reason }}</td>
                            <td>{{ $point->created_at->format('d M Y') }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="text-center">No negative points found.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
@endsection
