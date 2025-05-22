@extends('layouts.app')

@section('content')
<h2><i class="fas fa-user-plus"></i></h2>

<!-- Show Validation Errors -->
@if ($errors->any())
    <div class="alert alert-danger">
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<!-- Error & Success Messages -->
@if (session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if (session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h3 class="card-title">User Information</h3>
            </div>
            <div class="card-body">
                <form action="{{ route('users.store') }}" method="POST">
                    @csrf

                    <!-- Full Name -->
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Full Name:</label>
                        <input type="text" name="name" class="form-control" placeholder="Enter full name" required>
                    </div>

                    <!-- Email -->
                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> Email:</label>
                        <input type="email" name="email" class="form-control" placeholder="Enter email" required>
                    </div>

                    <!-- Password -->
                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> Password:</label>
                        <input type="password" name="password" class="form-control" placeholder="Enter password" required>
                    </div>

                    <!-- Role -->
                    <div class="form-group">
                        <label><i class="fas fa-user-tag"></i> Role:</label>
                        <select name="role" class="form-control" required>
                            <option value="student">Student</option>
                            <option value="teacher">Teacher</option>
                            <option value="staff">Staff</option>
                            <option value="parent">Parent</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>

                    <!-- Classroom (Only for Students) -->
                    <div class="form-group student-fields">
                        <label><i class="fas fa-school"></i> Classroom:</label>
                        <select name="classroom_id" class="form-control">
                            <option value="">None</option>
                            @foreach ($classrooms as $classroom)
                                <option value="{{ $classroom->id }}">{{ $classroom->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- House (Only for Students) -->
                    <div class="form-group student-fields">
                        <label><i class="fas fa-flag"></i> House:</label>
                        <select name="house_id" class="form-control">
                            <option value="">None</option>
                            @foreach ($houses as $house)
                                <option value="{{ $house->id }}">{{ $house->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Submit & Back Buttons -->
                    <div class="form-group text-center">
                        <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Save User</button>
                        <a href="{{ route('users.index') }}" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
                    </div>

                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@section('js')
    <script>
        $(document).ready(function() {
            // Function to show/hide Classroom & House fields based on Role
            function toggleStudentFields() {
                let role = $('select[name="role"]').val();
                if (role === 'student') {
                    $('.student-fields').show();
                } else {
                    $('.student-fields').hide();
                }
            }

            toggleStudentFields(); // Run on page load
            $('select[name="role"]').change(toggleStudentFields);
        });
    </script>
@endsection
