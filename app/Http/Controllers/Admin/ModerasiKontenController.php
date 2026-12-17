<?php

namespace App\Http\Controllers\Admin;

use App\Events\AdminActionPerformed;
use App\Http\Controllers\Controller;
use App\Http\Requests\ModerasiKontenRequest;
use App\Models\ModerasiKonten;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * ModerasiKontenController – PBI-03 Manajemen Log Admin (FR-09), bagian moderasi konten.
 * PIC: Earliyanza
 *
 * Admin mencatat keputusan atas konten (tampil / disembunyikan / dihapus).
 * Setiap tambah, ubah, dan hapus otomatis tercatat ke admin_logs lewat event.
 * Form tambah/ubah berupa slide-over di halaman daftar, jadi create/edit mengarah ke sana.
 */
class ModerasiKontenController extends Controller
{
    public function index(Request $request)
    {
        $status = in_array($request->query('status'), ModerasiKonten::STATUSES, true) ? $request->query('status') : null;
        $type   = array_key_exists((string) $request->query('jenis'), ModerasiKonten::TYPES) ? $request->query('jenis') : null;
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 100);

        $items = ModerasiKonten::with('moderator:id,name')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($type, fn ($q) => $q->where('content_type', $type))
            ->when($search !== '', fn ($q) => $q->where('reason', 'like', '%' . addcslashes($search, '%_\\') . '%'))
            ->latest()->latest('id')
            ->paginate(15)
            ->withQueryString();

        ModerasiKonten::attachContent($items->getCollection());

        $counts = ModerasiKonten::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.moderasi.index', [
            'items'   => $items,
            'status'  => $status,
            'type'    => $type,
            'search'  => $search,
            'counts'  => $counts,
            'total'   => $counts->sum(),
            'latestIds' => ModerasiKonten::latestPerContent()->pluck('id')->flip(),
            'reports' => $this->reportOptions(
                $items->pluck('report_id')->push(
                    ModerasiKonten::whereKey((int) $request->query('ubah'))->value('report_id'),
                    (int) $request->old('report_id'),
                )->filter()->unique()
            ),
        ]);
    }

    public function create(Request $request)
    {
        return redirect()->route('admin.moderasi.index', ['tambah' => 1] + $request->only('jenis', 'konten', 'laporan'));
    }

    public function store(ModerasiKontenRequest $request)
    {
        $data = $request->validated();

        $item = DB::transaction(function () use ($data, $request) {
            $item = ModerasiKonten::create([
                'content_type' => $data['content_type'],
                'content_id'   => (int) $data['content_id'],
                'report_id'    => $data['report_id'] ?? null,
                'status'       => $data['status'],
                'action'       => ModerasiKonten::ACTIONS[$data['status']],
                'reason'       => $data['reason'] ?? null,
                'moderator_id' => $request->user()->id,
                'moderated_at' => now(),
            ]);

            AdminActionPerformed::dispatch($request->user(), 'moderasi.tambah', $this->describe($item, 'Memoderasi'), $item);

            return $item;
        });

        return redirect()->route('admin.moderasi.index')
            ->with('success', "{$item->type_label} #{$item->content_id} ditandai {$item->status_label}.");
    }

    public function show(ModerasiKonten $moderasi)
    {
        $moderasi->load('moderator:id,name', 'report');
        $content = $moderasi->content();

        // Riwayat keputusan lain untuk konten yang sama.
        $history = ModerasiKonten::with('moderator:id,name')
            ->where('content_type', $moderasi->content_type)
            ->where('content_id', $moderasi->content_id)
            ->whereKeyNot($moderasi->id)
            ->latest()->latest('id')
            ->get();

        return view('admin.moderasi.show', [
            'item'    => $moderasi,
            'content' => $content,
            'summary' => ModerasiKonten::describe($content, $moderasi->content_type),
            'history' => $history,
            'latest'  => $moderasi->isLatest(),
        ]);
    }

    public function edit(ModerasiKonten $moderasi)
    {
        if (! $moderasi->isLatest()) {
            return $this->rejectOutdated($moderasi);
        }

        return redirect()->route('admin.moderasi.index', ['ubah' => $moderasi->id]);
    }

    public function update(ModerasiKontenRequest $request, ModerasiKonten $moderasi)
    {
        if (! $moderasi->isLatest()) {
            return $this->rejectOutdated($moderasi);
        }

        $data = $request->validated();

        DB::transaction(function () use ($data, $request, $moderasi) {
            $before = $moderasi->status_label;

            $moderasi->update([
                'status'       => $data['status'],
                'action'       => ModerasiKonten::ACTIONS[$data['status']],
                'reason'       => $data['reason'] ?? null,
                'report_id'    => $data['report_id'] ?? null,
                'moderator_id' => $request->user()->id,
                'moderated_at' => now(),
            ]);

            if ($moderasi->wasChanged(['status', 'reason', 'report_id'])) {
                $change = $before !== $moderasi->status_label ? " (dari {$before} menjadi {$moderasi->status_label})" : '';
                AdminActionPerformed::dispatch($request->user(), 'moderasi.ubah', $this->describe($moderasi, 'Mengubah moderasi') . $change, $moderasi);
            }
        });

        return redirect()->route('admin.moderasi.show', $moderasi)
            ->with('success', 'Keputusan moderasi disimpan.');
    }

    public function destroy(Request $request, ModerasiKonten $moderasi)
    {
        $label = "{$moderasi->type_label} #{$moderasi->content_id}";

        DB::transaction(function () use ($request, $moderasi) {
            AdminActionPerformed::dispatch($request->user(), 'moderasi.hapus', $this->describe($moderasi, 'Menghapus catatan moderasi'), $moderasi);
            $moderasi->delete();
        });

        return redirect()->route('admin.moderasi.index')
            ->with('success', "Catatan moderasi {$label} dihapus. Riwayatnya tetap ada di Log Admin.");
    }

    private function rejectOutdated(ModerasiKonten $moderasi)
    {
        return redirect()->route('admin.moderasi.show', $moderasi)
            ->with('error', 'Keputusan ini sudah digantikan keputusan yang lebih baru. Ubah keputusan terbarunya, atau tambah keputusan baru.');
    }

    /** Deskripsi untuk admin_logs, mis. 'Memoderasi Jasa #3 → Disembunyikan: "Konten tidak pantas"'. */
    private function describe(ModerasiKonten $item, string $verb): string
    {
        $reason = $item->reason ? ': "' . Str::limit($item->reason, 80) . '"' : '';

        return "{$verb} {$item->type_label} #{$item->content_id} → {$item->status_label}{$reason}";
    }

    /**
     * Laporan pengguna yang bisa ditautkan (PBI-18, hanya dibaca): 50 terbaru,
     * ditambah yang sudah tertaut agar tautannya tidak hilang saat keputusan diubah.
     */
    private function reportOptions($linked)
    {
        $columns = ['id', 'reason', 'content_type', 'content_id', 'status'];

        return Report::orderByDesc('id')->take(50)->get($columns)
            ->merge(Report::whereIn('id', $linked)->get($columns))
            ->sortByDesc('id')
            ->values()
            ->map(fn ($r) => [
                'id'    => $r->id,
                'label' => "#{$r->id} · " . Str::limit((string) $r->reason, 40) . " ({$r->content_type} #{$r->content_id})",
            ]);
    }
}
