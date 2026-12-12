<!DOCTYPE html>
<html>
<head>
    <title>Detail Report</title>
</head>
<body>

    <h1>Detail Report</h1>

    <p>ID: {{ $report->id }}</p>

    <p>Dibuat: {{ $report->created_at }}</p>

    <p>Diperbarui: {{ $report->updated_at }}</p>

    <a href="{{ route('reports.index') }}">Kembali</a>

</body>
</html>