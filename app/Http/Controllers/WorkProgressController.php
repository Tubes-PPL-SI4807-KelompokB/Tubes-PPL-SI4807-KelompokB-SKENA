<?php

namespace App\Http\Controllers;

use App\Http\Requests\WorkProgressRequest;
use App\Models\Order;
use App\Models\Payment;
use App\Models\WorkProgress;
use App\Services\NotificationService;
use Illuminate\Http\Request;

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
        $currentStatus = $order->latestWorkProgress?->status ?? WorkProgress::STATUS_MENUNGGU;

        return view('work-progress.show', compact('order', 'canUpdate', 'currentStatus'));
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

        abort_if(
            !$order->payment || $order->payment->status !== Payment::STATUS_LUNAS,
            422,
            'Status pengerjaan baru dapat diperbarui setelah pembayaran lunas.'
        );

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

        $orderStatus = match ($newStatus) {
            WorkProgress::STATUS_SELESAI => Order::SELESAI,
            WorkProgress::STATUS_REVISI  => Order::REVISI,
            default                      => Order::DIKERJAKAN,
        };
        $order->update(['status' => $orderStatus]);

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

        $progress->delete();

        $latest = $order->workProgresses()->first();
        $orderStatus = match ($latest?->status) {
            WorkProgress::STATUS_SELESAI => Order::SELESAI,
            WorkProgress::STATUS_REVISI  => Order::REVISI,
            default                      => Order::DIKERJAKAN,
        };
        $order->update(['status' => $orderStatus]);

        return redirect()->route('work-progress.show', $order->id)
            ->with('success', 'Riwayat progres berhasil dihapus.');
    }
}
