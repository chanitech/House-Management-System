@extends('adminlte::page')

@section('title', 'Award Points')

@section('content_header')
    <h1><i class="fas fa-star"></i> Award Points</h1>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <h3 class="card-title"><i class="fas fa-medal"></i> Award Points Form</h3>
            </div>
            <div class="card-body">
                <form action="{{ route('points.store') }}" method="POST">
                    @csrf

                    <div class="row">
                        <!-- Native searchable student dropdown -->
                        <div class="col-md-12">
                            <div class="form-group">
                                <label><i class="fas fa-user"></i> Student:</label>
                                <input list="students" name="user_id" class="form-control" placeholder="Type student name..." required>
                                <datalist id="students">
                                    @foreach ($students as $student)
                                        <option value="{{ $student->id }} - {{ $student->name }} ({{ $student->classroom->name ?? 'No Class' }})">
                                    @endforeach
                                </datalist>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label><i class="fas fa-plus-circle"></i> Points:</label>
                                <input type="number" name="points" class="form-control" placeholder="Enter points" required>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label><i class="fas fa-check-circle"></i> Type:</label>
                                <select name="type" class="form-control" required>
                                    <option value="positive">Positive</option>
                                    <option value="negative">Negative</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-comment"></i> Reason (optional):</label>
                        <textarea name="reason" class="form-control" placeholder="Enter reason..." rows="3"></textarea>
                    </div>

                    <div class="form-group text-center">
                        <button type="submit" class="btn btn-success btn-lg">
                            <i class="fas fa-star"></i> Save Point
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@section('css')
<!-- Preload essential CSS -->
<link rel="preload" href="{{ asset('vendor/fontawesome-free/css/all.min.css') }}" as="style" onload="this.onload=null;this.rel='stylesheet'">
<noscript><link rel="stylesheet" href="{{ asset('vendor/fontawesome-free/css/all.min.css') }}"></noscript>

<link rel="preload" href="{{ asset('vendor/adminlte/dist/css/adminlte.min.css') }}" as="style" onload="this.onload=null;this.rel='stylesheet'">
<noscript><link rel="stylesheet" href="{{ asset('vendor/adminlte/dist/css/adminlte.min.css') }}"></noscript>

<!-- Inline critical CSS -->
<style>
    body {
        font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        background-color: #f4f6f9;
        margin:0; padding:0;
    }
    .card { border-radius: 10px; box-shadow: 0 1px 6px rgba(0,0,0,0.1); }
    .card-header { font-weight: bold; font-size: 1.1rem; }
    select.form-control, input.form-control, textarea.form-control { height: 38px; padding: 5px; font-size:0.9rem; }
    textarea.form-control { resize: vertical; }
    @media (max-width: 768px) {
        .card { box-shadow: 0 0 4px rgba(0,0,0,0.08); }
        .card-header h3 { font-size: 1rem; }
        .form-control { font-size: 0.85rem; height: 35px; }
    }
</style>
@endsection

@section('js')
<!-- Defer JS -->
<script defer src="{{ asset('vendor/jquery/jquery.min.js') }}"></script>
<script defer src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
<script defer src="{{ asset('vendor/adminlte/dist/js/adminlte.min.js') }}"></script>

<script defer>
document.addEventListener('DOMContentLoaded', function() {
    console.log('Award Points page loaded');
});
</script>
@endsection
