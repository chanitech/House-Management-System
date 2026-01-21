@extends('adminlte::page')

@section('title', 'Dashboard')

@section('css')
    <style>
        .small-box .icon {
            top: 10px;
            right: 10px;
        }
        .small-box {
            min-height: 120px;
        }
        canvas {
            max-width: 100%;
        }
    </style>
@endsection

@section('content_header')
    <h1>Dashboard</h1>
@endsection

@section('content')

<div class="row">
    @php
        $boxSize = 'col-lg-2 col-md-4 col-sm-6 col-12';

    @endphp

    <div class="{{ $boxSize }}">
        <div class="small-box bg-info">
            <div class="inner">
                <h4>{{ $usersCount }}</h4>
                <p>Total Registered Users</p>
            </div>
            <div class="icon"><i class="fas fa-users"></i></div>
        </div>
    </div>

    <div class="{{ $boxSize }}">
        <div class="small-box bg-success">
            <div class="inner">
                <h4>{{ $studentsCount }}</h4>
                <p>Students</p>
            </div>
            <div class="icon"><i class="fas fa-user-graduate"></i></div>
        </div>
    </div>

    <div class="{{ $boxSize }}">
        <div class="small-box bg-primary">
            <div class="inner">
                <h4>{{ $classroomsCount }}</h4>
                <p>Classrooms</p>
            </div>
            <div class="icon"><i class="fas fa-school"></i></div>
        </div>
    </div>
    
    <div class="{{ $boxSize }}">
        <div class="small-box bg-secondary">
            <div class="inner">
                <h4>{{ $housesCount }}</h4>
                <p>Houses</p>
            </div>
            <div class="icon"><i class="fas fa-home"></i></div>
        </div>
    </div>
    

    <div class="{{ $boxSize }}">
        <div class="small-box bg-warning">
            <div class="inner">
                <h4>{{ $teachersCount }}</h4>
                <p>Teachers</p>
            </div>
            <div class="icon"><i class="fas fa-chalkboard-teacher"></i></div>
        </div>
    </div>

    <div class="{{ $boxSize }}">
        <div class="small-box bg-danger">
            <div class="inner">
                <h4>{{ $staffCount }}</h4>
                <p>Staff</p>
            </div>
            <div class="icon"><i class="fas fa-user-tie"></i></div>
        </div>
    </div>

</div>

<div class="row">
    <div class="col-md-6">
        <div class="card card-primary">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-chart-bar"></i> House Points</h3>
            </div>
            <div class="card-body">
                <canvas id="housePointsChart" height="150"></canvas>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card card-success">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-chart-line"></i> Weekly Points Trend</h3>
            </div>
            <div class="card-body">
                <canvas id="weeklyPointsChart" height="150"></canvas>
            </div>
        </div>
    </div>
</div>

@endsection

@section('js')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const houseNames = @json($houseNames);
    const housePoints = @json($housePoints);

    const weeklyPoints = @json($weeklyPoints);
    const weekLabels = ['6 Days Ago', '5 Days Ago', '4 Days Ago', '3 Days Ago', '2 Days Ago', 'Yesterday', 'Today'];

    const ctxHouse = document.getElementById('housePointsChart').getContext('2d');
    new Chart(ctxHouse, {
        type: 'bar',
        data: {
            labels: houseNames,
            datasets: [{
                label: 'Total Points',
                data: housePoints,
                backgroundColor: 'rgba(54, 162, 235, 0.7)',
                borderColor: 'rgba(54, 162, 235, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true }
            }
        }
    });

    const ctxWeekly = document.getElementById('weeklyPointsChart').getContext('2d');
    new Chart(ctxWeekly, {
        type: 'line',
        data: {
            labels: weekLabels,
            datasets: [{
                label: 'Weekly Points Trend',
                data: weeklyPoints,
                fill: false,
                borderColor: '#28a745',
                tension: 0.3
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true }
            }
        }
    });
</script>
@endsection
