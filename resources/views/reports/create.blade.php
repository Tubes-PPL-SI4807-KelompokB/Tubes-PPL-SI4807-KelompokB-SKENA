<!DOCTYPE html>
<html>
<head>
    <title>Tambah Report</title>
</head>
<body>

    <h1>Tambah Report</h1>

    <form action="{{ route('reports.store') }}" method="POST">
        @csrf

        <button type="submit">Simpan Report</button>
    </form>

    <a href="{{ route('reports.index') }}">Kembali</a>

</body>
</html>