@extends('adminlte::page')

@section('title', 'Award Points')

@section('content_header')
    <h1><i class="fas fa-star"></i> Award Points</h1>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow-lg">
            <div class="card-header bg-primary text-white">
                <h3 class="card-title"><i class="fas fa-medal"></i> Award Points Form</h3>
            </div>
            <div class="card-body">
                <form action="{{ route('points.store') }}" method="POST">
                    @csrf

                    <div class="row">
                        <!-- Select Student -->
                        <div class="col-md-12">
                            <div class="form-group">
                                <label><i class="fas fa-user"></i> Student:</label>
                                <select name="user_id" class="form-control select2bs4" required>
                                    <option value="">-- Select Student --</option>
                                    @foreach ($students as $student)
                                        <option value="{{ $student->id }}">
                                            {{ $student->name }} ({{ $student->classroom->name ?? 'No Class' }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <!-- Points -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label><i class="fas fa-plus-circle"></i> Points:</label>
                                <input type="number" name="points" class="form-control" placeholder="Enter points" required>
                            </div>
                        </div>

                        <!-- Type -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label><i class="fas fa-check-circle"></i> Type:</label>
                                <select name="type" class="form-control select2bs4" required>
                                    <option value="positive">Positive</option>
                                    <option value="negative">Negative</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Reason -->
                    <div class="form-group">
                        <label><i class="fas fa-comment"></i> Reason (optional):</label>
                        <textarea name="reason" class="form-control" placeholder="Enter reason..." rows="3"></textarea>
                    </div>

                    <!-- Submit Buttons -->
                    <div class="form-group text-center">
                        <button type="submit" class="btn btn-success btn-lg">
                            <i class="fas fa-star"></i> Save Point
                        </button>
                        <a href="{{ route('points.index') }}" class="btn btn-secondary btn-lg">
                            <i class="fas fa-arrow-left"></i> Back
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@section('css')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/select2-bootstrap4-theme/1.0.0/select2-bootstrap4.min.css">
    <style>
        .card {
            border-radius: 10px;
        }
        .select2-container .select2-selection--single {
            height: 38px;
            padding: 5px;
            display: flex;
            align-items: center;
        }
        .select2-container--bootstrap4 .select2-selection--single {
            border: 1px solid #ced4da;
        }
        .select2-results__options {
            max-height: 250px !important;
            overflow-y: auto !important;
        }
        .select2-results__options::-webkit-scrollbar {
            width: 6px;
        }
        .select2-results__options::-webkit-scrollbar-thumb {
            background-color: #007bff;
            border-radius: 3px;
        }
    </style>
@endsection

@section('js')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
    <script>
        $(document).ready(function () {
            $('.select2bs4').select2({
                theme: 'bootstrap4',
                width: '100%',
                placeholder: "Select an option",
                allowClear: true
            });
        });
    </script>
@endsection
