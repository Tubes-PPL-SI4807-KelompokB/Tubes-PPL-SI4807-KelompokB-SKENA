<?php

namespace App\Http\Controllers;

use App\Http\Requests\DeliverWorkRequest;
use App\Http\Requests\RevisionRequest;
use App\Http\Requests\WorkProgressRequest;
use App\Models\Order;
use App\Models\Payment;
use App\Models\WorkProgress;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class WorkProgressController extends Controller
{
    public function __construct(private readonly NotificationService $notifications) {}

    public function index(Request $request)
    {
        $user   = auth()->user();
        $role   = $request->input('role', 'penyedia');
        $status = $request->input('status', 'semua');
        $search = trim((string) $request->input('search', ''));

        $query = Order::with([
            'service.provider',
            'serviceRequest',
            'seeker',
            'payment',
            'latestWorkProgress',
        ])->whereHas('payment', fn ($q) => $q->where('status', Payment::STATUS_LUNAS));

        if (!$user->isAdmin()) {
            if ($role === 'pencari') {
                $query->asSeeker($user->id);
            } else {
                $role = 'penyedia';
                $query->asProvider($user->id);
            }
        }

        if ($search !== '') {
            $numericSearch = ltrim(str_ireplace(['#SKN-', '#ORD-', '#'], '', $search), '0');
            $query->where(function ($q) use ($search, $numericSearch) {
                $q->whereHas('service', fn ($s) => $s->where('judul', 'like', "%{$search}%"));
                if ($numericSearch !== '' && ctype_digit($numericSearch)) {
                    $q->orWhere('id', (int) $numericSearch);
                }
            });
        }

        $orders = $query->latest()->get();

        if (in_array($status, WorkProgress::STATUSES, true)) {
            $orders = $orders->filter(function (Order $order) use ($status) {
                $current = $order->latestWorkProgress?->status ?? WorkProgress::STATUS_MENUNGGU;
                return $current === $status;
            })->values();
        } else {
            $status = 'semua';
        }

        return view('work-progress.index', compact('orders', 'role', 'status', 'search'));
    }

    public function show($id)
    {
        $user  = auth()->user();
        $order = Order::with([
            'service.provider',
            'service.category',
            'serviceRequest',
            'seeker',
            'payment',
            'workProgresses.updater',
        ])->findOrFail($id);

        abort_if(!$order->isVisibleTo($user), 403, 'Anda tidak memiliki akses ke status pengerjaan pesanan ini.');

        $canUpdate     = $user->isAdmin() || $order->isProvider($user);
        $isSeeker      = (int) $order->seeker_id === (int) $user->id;
        $latest        = $order->workProgresses->first();
        $currentStatus = $latest?->status ?? WorkProgress::STATUS_MENUNGGU;
        $revisionLimit = WorkProgress::revisionLimit($order);
        $revisionsUsed = $order->workProgresses->where('status', WorkProgress::STATUS_REVISI)->count();
        $delivery      = $currentStatus === WorkProgress::STATUS_DIKIRIM ? $latest : null;

        return view('work-progress.show', compact(
            'order', 'canUpdate', 'isSeeker', 'currentStatus', 'revisionLimit', 'revisionsUsed', 'delivery'
        ));
    }

    public function update(WorkProgressRequest $request, $id)
    {
        $user  = auth()->user();
        $order = Order::with(['service', 'payment'])->findOrFail($id);

        abort_if(
            !$user->isAdmin() && !$order->isProvider($user),
            403,
            'Hanya penyedia jasa terkait yang dapat memperbarui status pengerjaan.'
        );

        $this->ensureProviderCanWork($order);

        $validated = $request->validated();
        $newStatus = $validated['status'];
        $note      = isset($validated['description']) ? trim((string) $validated['description']) : null;

        WorkProgress::create([
            'order_id'     => $order->id,
            'updated_by'   => $user->id,
            'title'        => WorkProgress::LABELS[$newStatus] ?? ucfirst($newStatus),
            'description'  => $note !== '' ? $note : null,
            'status'       => $newStatus,
            'completed_at' => $newStatus === WorkProgress::STATUS_SELESAI ? now() : null,
        ]);

        $order->update(['status' => WorkProgress::orderStatusFor($newStatus)]);

        if ($order->seeker_id && (int) $order->seeker_id !== (int) $user->id) {
            $label = WorkProgress::LABELS[$newStatus] ?? ucfirst($newStatus);
            $this->notifications->send(
                (int) $order->seeker_id,
                'work_progress',
                'Status Pengerjaan Diperbarui',
                "Status pesanan {$order->code} kini: {$label}" . ($note ? " — {$note}" : '.'),
                ['order_id' => $order->id, 'status' => $newStatus]
            );
        }

        return redirect()->route('work-progress.show', $order->id)
            ->with('success', 'Status pengerjaan berhasil diperbarui.');
    }

    public function updateNote(Request $request, $progressId)
    {
        $user     = auth()->user();
        $progress = WorkProgress::with('order.service')->findOrFail($progressId);
        $order    = $progress->order;

        abort_if(
            !$user->isAdmin() && !$order->isProvider($user),
            403,
            'Hanya penyedia jasa terkait yang dapat mengubah catatan progres.'
        );
        abort_unless(
            $progress->isEditableNote(),
            403,
            'Hasil yang dikirim, permintaan revisi, dan persetujuan tidak bisa diubah.'
        );

        $validated = $request->validate([
            'description' => ['nullable', 'string', 'max:1000'],
        ], [
            'description.max' => 'Catatan progres maksimal 1000 karakter.',
        ]);

        $note = isset($validated['description']) ? trim((string) $validated['description']) : null;
        $progress->update(['description' => $note !== '' ? $note : null]);

        return redirect()->route('work-progress.show', $order->id)
            ->with('success', 'Catatan progres berhasil diperbarui.');
    }

    public function destroyNote($progressId)
    {
        $user     = auth()->user();
        $progress = WorkProgress::with('order.service')->findOrFail($progressId);
        $order    = $progress->order;

        abort_if(
            !$user->isAdmin() && !$order->isProvider($user),
            403,
            'Hanya penyedia jasa terkait yang dapat menghapus catatan progres.'
        );
        abort_unless(
            $progress->isEditableNote(),
            403,
            'Hasil yang dikirim, permintaan revisi, dan persetujuan tidak bisa dihapus.'
        );

        $progress->delete();

        $latest = $order->workProgresses()->first();
        $order->update(['status' => WorkProgress::orderStatusFor($latest?->status)]);

        return redirect()->route('work-progress.show', $order->id)
            ->with('success', 'Riwayat progres berhasil dihapus.');
    }
    /**
     * Penyedia mengirim hasil pekerjaan (file opsional + keterangan/tautan).
     * Pesanan menunggu persetujuan pencari jasa; belum dianggap selesai.
     */
    public function deliver(DeliverWorkRequest $request, $id)
    {
        $user  = auth()->user();
        $order = Order::with(['service', 'payment'])->findOrFail($id);

        abort_if(
            !$user->isAdmin() && !$order->isProvider($user),
            403,
            'Hanya penyedia jasa terkait yang dapat mengirim hasil pekerjaan.'
        );
        $this->ensureProviderCanWork($order);

        $validated = $request->validated();
        $path      = $request->file('file')?->store(WorkProgress::ATTACHMENT_DIR, WorkProgress::ATTACHMENT_DISK);

        WorkProgress::create([
            'order_id'        => $order->id,
            'updated_by'      => $user->id,
            'title'           => 'Hasil Dikirim',
            'description'     => trim($validated['description']),
            'status'          => WorkProgress::STATUS_DIKIRIM,
            'attachment_path' => $path,
        ]);
        $order->update(['status' => WorkProgress::orderStatusFor(WorkProgress::STATUS_DIKIRIM)]);

        if ($order->seeker_id) {
            $this->notifications->send(
                (int) $order->seeker_id,
                'work_progress',
                'Hasil pekerjaan siap ditinjau',
                "Penyedia mengirim hasil pesanan {$order->code}. Tinjau lalu setujui atau minta revisi.",
                ['order_id' => $order->id, 'status' => WorkProgress::STATUS_DIKIRIM]
            );
        }

        return redirect()->route('work-progress.show', $order->id)
            ->with('success', 'Hasil pekerjaan terkirim. Pencari jasa akan meninjau dan menyetujuinya.');
    }

    /** Pencari jasa menyetujui hasil → pesanan selesai dan bisa diulas. */
    public function approve($id)
    {
        $user  = auth()->user();
        $order = Order::with('service')->findOrFail($id);

        $this->ensureSeekerCanReview($order);

        DB::transaction(function () use ($order, $user) {
            WorkProgress::create([
                'order_id'     => $order->id,
                'updated_by'   => $user->id,
                'title'        => 'Hasil Disetujui',
                'description'  => 'Pencari jasa menyetujui hasil pekerjaan.',
                'status'       => WorkProgress::STATUS_SELESAI,
                'completed_at' => now(),
            ]);
            $order->update(['status' => WorkProgress::orderStatusFor(WorkProgress::STATUS_SELESAI)]);
        });

        if ($order->service?->provider_id) {
            $this->notifications->send(
                (int) $order->service->provider_id,
                'work_progress',
                'Hasil pekerjaan disetujui',
                "{$user->name} menyetujui hasil pesanan {$order->code}. Pesanan selesai.",
                ['order_id' => $order->id, 'status' => WorkProgress::STATUS_SELESAI]
            );
        }

        return redirect()->route('work-progress.show', $order->id)
            ->with('success', 'Hasil disetujui dan pesanan selesai. Jangan lupa beri ulasan untuk penyedia.');
    }

    /** Pencari jasa meminta revisi, selama kuota revisi dari penyedia belum habis. */
    public function requestRevision(RevisionRequest $request, $id)
    {
        $user  = auth()->user();
        $order = Order::with('service')->findOrFail($id);

        $this->ensureSeekerCanReview($order);

        $limit = WorkProgress::revisionLimit($order);
        $used  = WorkProgress::revisionsUsed($order);

        if ($used >= $limit) {
            return back()->withInput()->withErrors([
                'reason' => $limit === 0
                    ? 'Jasa ini tidak menyediakan revisi. Hubungi penyedia lewat Chat bila ada yang perlu dibahas.'
                    : "Batas revisi ({$limit} kali) sudah habis. Hubungi penyedia lewat Chat bila masih ada yang perlu dibahas.",
            ]);
        }

        WorkProgress::create([
            'order_id'    => $order->id,
            'updated_by'  => $user->id,
            'title'       => 'Revisi ' . ($used + 1) . ' dari ' . $limit,
            'description' => trim($request->validated()['reason']),
            'status'      => WorkProgress::STATUS_REVISI,
        ]);
        $order->update(['status' => WorkProgress::orderStatusFor(WorkProgress::STATUS_REVISI)]);

        if ($order->service?->provider_id) {
            $this->notifications->send(
                (int) $order->service->provider_id,
                'work_progress',
                'Revisi diminta',
                "{$user->name} meminta revisi " . ($used + 1) . " dari {$limit} untuk pesanan {$order->code}.",
                ['order_id' => $order->id, 'status' => WorkProgress::STATUS_REVISI]
            );
        }

        return redirect()->route('work-progress.show', $order->id)
            ->with('success', 'Permintaan revisi terkirim ke penyedia. Sisa revisi: ' . ($limit - $used - 1) . '.');
    }

    /** Unduh file hasil pekerjaan; hanya untuk pihak pesanan dan admin. */
    public function download($progressId)
    {
        $progress = WorkProgress::with('order.service')->findOrFail($progressId);

        abort_unless($progress->order->isVisibleTo(auth()->user()), 403, 'Kamu tidak memiliki akses ke file ini.');
        abort_unless(
            $progress->hasAttachment() && Storage::disk(WorkProgress::ATTACHMENT_DISK)->exists($progress->attachment_path),
            404,
            'File hasil tidak ditemukan.'
        );

        return Storage::disk(WorkProgress::ATTACHMENT_DISK)
            ->download($progress->attachment_path, $progress->attachmentDownloadName());
    }

    /** Penyedia hanya bisa bekerja pada pesanan lunas yang belum selesai dan tidak sedang ditinjau. */
    private function ensureProviderCanWork(Order $order): void
    {
        abort_if(
            !$order->payment || $order->payment->status !== Payment::STATUS_LUNAS,
            422,
            'Status pengerjaan baru dapat diperbarui setelah pembayaran lunas.'
        );

        $current = $order->workProgresses()->value('status');

        abort_if($current === WorkProgress::STATUS_SELESAI, 422, 'Pesanan sudah selesai dan disetujui pencari jasa.');
        abort_if(
            $current === WorkProgress::STATUS_DIKIRIM,
            422,
            'Hasil sedang ditinjau pencari jasa. Tunggu persetujuan atau permintaan revisi.'
        );
    }

    /** Persetujuan/revisi hanya oleh pencari jasa pesanan, dan hanya saat ada hasil yang menunggu ditinjau. */
    private function ensureSeekerCanReview(Order $order): void
    {
        abort_unless(
            (int) $order->seeker_id === (int) auth()->id(),
            403,
            'Hanya pencari jasa pesanan ini yang dapat menyetujui hasil atau meminta revisi.'
        );
        abort_unless(
            $order->workProgresses()->value('status') === WorkProgress::STATUS_DIKIRIM,
            422,
            'Belum ada hasil yang menunggu persetujuanmu.'
        );
    }
}
