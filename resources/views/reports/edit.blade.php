<!DOCTYPE html>
<html>
<head>
    <title>Edit Report</title>
</head>
<body>

    <h1>Edit Report</h1>

    <p>ID Report: {{ $report->id }}</p>

    <form action="{{ route('reports.update', $report->id) }}" method="POST">
        @csrf
        @method('PUT')

        <button type="submit">Perbarui Report</button>
    </form>

    <a href="{{ route('reports.index') }}">Kembali</a>

</body>
</html>