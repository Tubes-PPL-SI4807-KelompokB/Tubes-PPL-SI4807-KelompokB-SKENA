<!DOCTYPE html>
<html>
<head>
    <title>Daftar Report</title>
</head>
<body>

    <h1>Daftar Report</h1>

    @if(session('success'))
        <p>{{ session('success') }}</p>
    @endif

    <a href="{{ route('reports.create') }}">Tambah Report</a>

    <table border="1" cellpadding="10">
        <thead>
            <tr>
                <th>ID</th>
                <th>Dibuat</th>
                <th>Diperbarui</th>
                <th>Aksi</th>
            </tr>
        </thead>

        <tbody>
            @forelse($reports as $report)
                <tr>
                    <td>{{ $report->id }}</td>
                    <td>{{ $report->created_at }}</td>
                    <td>{{ $report->updated_at }}</td>
                    <td>
                        <a href="{{ route('reports.show', $report->id) }}">Detail</a>

                        <a href="{{ route('reports.edit', $report->id) }}">Edit</a>

                        <form action="{{ route('reports.destroy', $report->id) }}"
                              method="POST"
                              style="display:inline;">
                            @csrf
                            @method('DELETE')

                            <button type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4">Belum ada report.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{ $reports->links() }}

</body>
</html>
