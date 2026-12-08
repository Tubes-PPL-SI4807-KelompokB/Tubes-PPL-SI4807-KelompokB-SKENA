<?php

namespace App\Http\Controllers;

use App\Http\Requests\WorkProgressRequest;
use App\Models\Order;
use App\Models\Payment;
use App\Models\WorkProgress;
use Illuminate\Http\Request;

class WorkProgressController extends Controller
{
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

        // Filter berdasarkan status progres terbaru (default: menunggu)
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

        $canUpdate = $user->isAdmin() || $order->isProvider($user);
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

        WorkProgress::create([
            'order_id'     => $order->id,
            'updated_by'   => $user->id,
            'title'        => WorkProgress::LABELS[$newStatus] ?? ucfirst($newStatus),
            'description'  => $validated['description'] ?? null,
            'status'       => $newStatus,
            'completed_at' => $newStatus === WorkProgress::STATUS_SELESAI ? now() : null,
        ]);

        // Sinkronkan status utama pada tabel orders
        $orderStatus = match ($newStatus) {
            WorkProgress::STATUS_SELESAI => Order::SELESAI,
            WorkProgress::STATUS_REVISI  => Order::REVISI,
            default                      => Order::DIKERJAKAN,
        };
        $order->update(['status' => $orderStatus]);

        return redirect()->route('work-progress.show', $order->id)
            ->with('success', 'Status pengerjaan berhasil diperbarui.');
    }
}
