<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Report Export - Excel</title>
</head>
<body>
    <h2>🏆 Top 10 Students</h2>
    <table border="1" cellpadding="8" cellspacing="0" width="100%">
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
                    <td>{{ $student->points_sum_points ?? 0 }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <br><br>

    <h2>🏠 House Rankings</h2>
    <table border="1" cellpadding="8" cellspacing="0" width="100%">
        <thead>
            <tr>
                <th>House</th>
                <th>Total Points</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($topHouses as $house)
                <tr>
                    <td>{{ $house->name }}</td>
                    <td>{{ $house->total_points ?? 0 }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
