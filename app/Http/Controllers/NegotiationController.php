<?php

namespace App\Http\Controllers;

use App\Models\Negotiation;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NegotiationController extends Controller
{
    public function __construct(
        private NotificationService $notifier
    ) {}

    /**
     * Dashboard daftar seluruh negosiasi pengguna.
     * PBI-12: p12-1
     */
    public function dashboard(Request $request)
    {
        $user = $request->user();

        $peran = $request->query('peran');

        if (! in_array($peran, ['penyedia', 'pencari'], true)) {
            $peran = $user->isFreelancer() ? 'penyedia' : 'pencari';
        }

        $status = $request->query('status', 'semua');

        if (! in_array($status, [
            'semua',
            'berlangsung',
            'disepakati',
            'tidak_sepakat',
        ], true)) {
            $status = 'semua';
        }

        $search = trim((string) $request->query('q', ''));

        $query = Order::query()
            ->whereHas('negotiations')
            ->with([
                'service:id,judul,provider_id,harga',
                'service.provider:id,name',
                'seeker:id,name',
                'negotiations.pengaju:id,name',
                'payment:id,order_id,status',
            ]);

        // Batasi pesanan berdasarkan peran pengguna.
        if (! $user->isAdmin()) {
            if ($peran === 'penyedia') {
                $query->whereHas('service', function ($q) use ($user) {
                    $q->where('provider_id', $user->id);
                });
            } else {
                $query->where('seeker_id', $user->id);
            }
        }

        // Filter status negosiasi.
        if ($status === 'berlangsung') {
            $query->whereHas('negotiations', function ($q) {
                $q->where('status', Negotiation::STATUS_PENDING);
            });
        } elseif ($status === 'disepakati') {
            $query->whereHas('negotiations', function ($q) {
                $q->where('status', Negotiation::STATUS_ACCEPTED);
            });
        } elseif ($status === 'tidak_sepakat') {
            $query->whereHas('negotiations', function ($q) {
                $q->where('status', Negotiation::STATUS_REJECTED);
            })->whereDoesntHave('negotiations', function ($q) {
                $q->whereIn('status', [
                    Negotiation::STATUS_PENDING,
                    Negotiation::STATUS_ACCEPTED,
                ]);
            });
        }

        // Pencarian jasa dan nama pihak lainnya.
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $like = '%' . $search . '%';

                $q->whereHas('service', function ($s) use ($like) {
                    $s->where('judul', 'like', $like);
                })->orWhereHas('seeker', function ($s) use ($like) {
                    $s->where('name', 'like', $like);
                })->orWhereHas('service.provider', function ($s) use ($like) {
                    $s->where('name', 'like', $like);
                });
            });
        }

        $orders = $query
            ->latest()
            ->paginate(9)
            ->withQueryString();

        // Informasi penawaran terakhir dan status keseluruhan.
        foreach ($orders as $order) {
            $offers = $order->negotiations->sortBy('created_at');

            $order->setAttribute(
                'latest_offer',
                $offers->last()
            );

            if ($offers->contains(
                fn ($offer) => $offer->status === Negotiation::STATUS_ACCEPTED
            )) {
                $overallStatus = 'disepakati';
            } elseif ($offers->contains(
                fn ($offer) => $offer->status === Negotiation::STATUS_PENDING
            )) {
                $overallStatus = 'berlangsung';
            } elseif ($offers->contains(
                fn ($offer) => $offer->status === Negotiation::STATUS_REJECTED
            )) {
                $overallStatus = 'tidak_sepakat';
            } else {
                $overallStatus = 'ditarik';
            }

            $order->setAttribute('negotiation_status', $overallStatus);
        }

        return view('negotiations.index', compact(
            'orders',
            'peran',
            'status',
            'search'
        ));
    }

    /**
     * Daftar riwayat negosiasi dalam satu pesanan.
     */
    public function index(Request $request, Order $order)
    {
        return $this->showOrderThread($request, $order);
    }

    /**
     * Form membuat penawaran baru.
     */
    public function create(Request $request, Order $order)
    {
        return $this->showOrderThread(
            $request,
            $order,
            null,
            null,
            true
        );
    }

    /**
     * Menyimpan penawaran harga baru.
     */
    public function store(Request $request, Order $order)
    {
        $user = $request->user();

        $data = $request->validate([
            'harga_tawar' => [
                'required',
                'numeric',
                'min:1',
                'max:9999999999.99',
            ],
            'catatan' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        $negotiation = DB::transaction(function () use (
            $order,
            $user,
            $data
        ) {
            $lockedOrder = Order::with([
                'service',
                'payment',
            ])->lockForUpdate()->findOrFail($order->id);

            $this->assertCanNegotiate($lockedOrder, $user);

            // Satu penawaran aktif dari setiap pihak.
            $hasPending = $lockedOrder->negotiations()
                ->where('pengaju_id', $user->id)
                ->where('status', Negotiation::STATUS_PENDING)
                ->lockForUpdate()
                ->exists();

            abort_if(
                $hasPending,
                422,
                'Kamu masih memiliki penawaran yang menunggu tanggapan.'
            );

            return $lockedOrder->negotiations()->create([
                'pengaju_id' => $user->id,
                'harga_tawar' => $data['harga_tawar'],
                'catatan' => $data['catatan'] ?? null,
                'status' => Negotiation::STATUS_PENDING,
            ]);
        });

        $recipientId = $this->getOtherPartyId(
            $order,
            $user
        );

        $this->notifier->send(
            $recipientId,
            'negosiasi_baru',
            'Penawaran harga baru',
            $user->name . ' mengajukan penawaran sebesar Rp' .
                number_format((float) $negotiation->harga_tawar, 0, ',', '.') . '.',
            [
                'order_id' => $order->id,
                'negotiation_id' => $negotiation->id,
            ]
        );

        return redirect()
            ->route('negotiations.show', $negotiation)
            ->with('success', 'Penawaran harga berhasil dikirim.');
    }

    /**
     * Detail negosiasi dan riwayat penawaran.
     */
    public function show(Request $request, Negotiation $negotiation)
    {
        $negotiation->load('order');

        return $this->showOrderThread(
            $request,
            $negotiation->order,
            $negotiation
        );
    }

    /**
     * Form mengubah penawaran sendiri.
     */
    public function edit(Request $request, Negotiation $negotiation)
    {
        $negotiation->load('order.service', 'order.payment');

        abort_unless(
            $negotiation->isOwnedBy($request->user()),
            403,
            'Kamu hanya dapat mengubah penawaran milik sendiri.'
        );

        abort_unless(
            $negotiation->isPending(),
            422,
            'Penawaran ini sudah tidak dapat diubah.'
        );

        $this->assertCanNegotiate(
            $negotiation->order,
            $request->user()
        );

        return $this->showOrderThread(
            $request,
            $negotiation->order,
            $negotiation,
            $negotiation,
            true
        );
    }

    /**
     * Menyetujui, menolak, atau mengubah penawaran.
     */
    public function update(
        Request $request,
        Negotiation $negotiation
    ) {
        $user = $request->user();

        $action = $request->input('action', 'edit');

        if (in_array($action, ['accept', 'reject'], true)) {
            $result = DB::transaction(function () use (
                $negotiation,
                $user,
                $action
            ) {
                $offer = Negotiation::lockForUpdate()
                    ->findOrFail($negotiation->id);

                $order = Order::with([
                    'service',
                    'payment',
                ])->lockForUpdate()->findOrFail($offer->order_id);

                $this->assertCanNegotiate($order, $user);

                abort_unless(
                    $offer->isPending(),
                    422,
                    'Penawaran ini sudah diproses.'
                );

                abort_if(
                    $offer->isOwnedBy($user),
                    403,
                    'Kamu tidak dapat memproses penawaran sendiri.'
                );

                if ($action === 'accept') {
                    $offer->update([
                        'status' => Negotiation::STATUS_ACCEPTED,
                    ]);

                    // Harga final mengikuti harga yang disepakati.
                    $order->update([
                        'harga_final' => $offer->harga_tawar,
                    ]);

                    // Penawaran aktif lainnya menjadi tidak berlaku.
                    $order->negotiations()
                        ->where('id', '!=', $offer->id)
                        ->where('status', Negotiation::STATUS_PENDING)
                        ->update([
                            'status' => Negotiation::STATUS_WITHDRAWN,
                        ]);

                    // Perbarui nominal jika pembayaran masih menunggu.
                    if (
                        $order->payment &&
                        $order->payment->status === Payment::STATUS_MENUNGGU_PEMBAYARAN
                    ) {
                        $order->payment->update([
                            'amount' => (int) round(
                                (float) $offer->harga_tawar
                            ),
                        ]);
                    }
                } else {
                    $offer->update([
                        'status' => Negotiation::STATUS_REJECTED,
                    ]);
                }

                return [
                    'offer' => $offer,
                    'order' => $order,
                ];
            });

            $offer = $result['offer'];
            $order = $result['order'];

            $accepted = $action === 'accept';

            $this->notifier->send(
                (int) $offer->pengaju_id,
                $accepted ? 'negosiasi_disepakati' : 'negosiasi_ditolak',
                $accepted ? 'Penawaran disepakati' : 'Penawaran ditolak',
                $accepted
                    ? 'Penawaran harga Rp' .
                        number_format((float) $offer->harga_tawar, 0, ',', '.') .
                        ' telah disepakati. Silakan lanjutkan ke pembayaran.'
                    : 'Penawaran harga yang kamu ajukan ditolak. Kamu masih dapat mengajukan tawaran baru.',
                [
                    'order_id' => $order->id,
                    'negotiation_id' => $offer->id,
                ]
            );

            return redirect()
                ->route('negotiations.show', $offer)
                ->with(
                    'success',
                    $accepted
                        ? 'Penawaran berhasil disepakati.'
                        : 'Penawaran berhasil ditolak.'
                );
        }

        abort_unless(
            $action === 'edit',
            422,
            'Aksi negosiasi tidak valid.'
        );

        $negotiation->load('order.service', 'order.payment');

        abort_unless(
            $negotiation->isOwnedBy($user),
            403,
            'Kamu hanya dapat mengubah penawaran sendiri.'
        );

        abort_unless(
            $negotiation->isPending(),
            422,
            'Penawaran ini sudah tidak dapat diubah.'
        );

        $this->assertCanNegotiate(
            $negotiation->order,
            $user
        );

        $data = $request->validate([
            'harga_tawar' => [
                'required',
                'numeric',
                'min:1',
                'max:9999999999.99',
            ],
            'catatan' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        $negotiation->update([
            'harga_tawar' => $data['harga_tawar'],
            'catatan' => $data['catatan'] ?? null,
        ]);

        $recipientId = $this->getOtherPartyId(
            $negotiation->order,
            $user
        );

        $this->notifier->send(
            $recipientId,
            'negosiasi_diperbarui',
            'Penawaran harga diperbarui',
            $user->name . ' memperbarui penawaran menjadi Rp' .
                number_format((float) $negotiation->harga_tawar, 0, ',', '.') . '.',
            [
                'order_id' => $negotiation->order_id,
                'negotiation_id' => $negotiation->id,
            ]
        );

        return redirect()
            ->route('negotiations.show', $negotiation)
            ->with('success', 'Penawaran berhasil diperbarui.');
    }

    /**
     * Menarik penawaran sendiri.
     * Riwayat tetap disimpan, tidak dihapus permanen.
     */
    public function destroy(
        Request $request,
        Negotiation $negotiation
    ) {
        $user = $request->user();

        $result = DB::transaction(function () use (
            $negotiation,
            $user
        ) {
            $offer = Negotiation::lockForUpdate()
                ->findOrFail($negotiation->id);

            $order = Order::with([
                'service',
                'payment',
            ])->lockForUpdate()->findOrFail($offer->order_id);

            $this->assertCanNegotiate($order, $user);

            abort_unless(
                $offer->isOwnedBy($user),
                403,
                'Kamu hanya dapat menarik penawaran milik sendiri.'
            );

            abort_unless(
                $offer->isPending(),
                422,
                'Penawaran ini sudah tidak dapat ditarik.'
            );

            $offer->update([
                'status' => Negotiation::STATUS_WITHDRAWN,
            ]);

            return [
                'offer' => $offer,
                'order' => $order,
            ];
        });

        $recipientId = $this->getOtherPartyId(
            $result['order'],
            $user
        );

        $this->notifier->send(
            $recipientId,
            'negosiasi_ditarik',
            'Penawaran ditarik',
            $user->name . ' telah menarik penawaran harga.',
            [
                'order_id' => $result['order']->id,
                'negotiation_id' => $result['offer']->id,
            ]
        );

        return redirect()
            ->route('negotiations.show', $result['offer'])
            ->with('success', 'Penawaran berhasil ditarik.');
    }

    /**
     * Menampilkan riwayat penawaran dalam satu pesanan.
     */
    private function showOrderThread(
        Request $request,
        Order $order,
        ?Negotiation $focus = null,
        ?Negotiation $editing = null,
        bool $showForm = false
    ) {
        $user = $request->user();

        $order->load([
            'service:id,judul,provider_id,category_id,harga',
            'service.category:id,nama_kategori',
            'service.provider:id,name',
            'seeker:id,name',
            'payment',
        ]);

        abort_unless(
            $order->isVisibleTo($user),
            403,
            'Kamu tidak memiliki akses ke pesanan ini.'
        );

        $negotiations = $order->negotiations()
            ->with('pengaju:id,name')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $myPending = $negotiations->first(
            fn ($offer) =>
                $offer->isPending() && $offer->isOwnedBy($user)
        );

        $waitingForMe = $negotiations->first(
            fn ($offer) =>
                $offer->isPending() && ! $offer->isOwnedBy($user)
        );

        $canNegotiate = $this->canNegotiate($order, $user);

        $canCreateOffer = $canNegotiate && ! $myPending;

        $latestOffer = $negotiations->last();

        return view('negotiations.show', compact(
            'order',
            'negotiations',
            'focus',
            'editing',
            'myPending',
            'waitingForMe',
            'latestOffer',
            'canNegotiate',
            'canCreateOffer',
            'showForm'
        ));
    }

    /**
     * Memastikan pengguna merupakan pencari atau penyedia jasa
     * dan pesanan masih dapat dinegosiasikan.
     */
    private function assertCanNegotiate(
        Order $order,
        User $user
    ): void {
        $order->loadMissing(['service', 'payment']);

        $isParticipant = $order->isSeeker($user)
            || $order->isProvider($user);

        abort_unless(
            $isParticipant,
            403,
            'Kamu bukan pihak yang terlibat dalam pesanan ini.'
        );

        abort_unless(
            in_array($order->status, [
                Order::DIKERJAKAN,
                Order::REVISI,
            ], true),
            422,
            'Pesanan tidak dapat dinegosiasikan pada status sekarang.'
        );

        if ($order->payment) {
            abort_unless(
                in_array($order->payment->status, [
                    Payment::STATUS_MENUNGGU_PEMBAYARAN,
                    Payment::STATUS_DITOLAK,
                ], true),
                422,
                'Negosiasi tidak dapat dilakukan karena pembayaran sudah diproses.'
            );
        }

        abort_if(
            $order->negotiations()
                ->where('status', Negotiation::STATUS_ACCEPTED)
                ->exists(),
            422,
            'Negosiasi pada pesanan ini sudah disepakati.'
        );
    }

    /**
     * Memeriksa apakah negosiasi masih diperbolehkan.
     */
    private function canNegotiate(
        Order $order,
        User $user
    ): bool {
        if (
            ! $order->isSeeker($user) &&
            ! $order->isProvider($user)
        ) {
            return false;
        }

        if (! in_array($order->status, [
            Order::DIKERJAKAN,
            Order::REVISI,
        ], true)) {
            return false;
        }

        $payment = $order->payment;

        if (
            $payment &&
            ! in_array($payment->status, [
                Payment::STATUS_MENUNGGU_PEMBAYARAN,
                Payment::STATUS_DITOLAK,
            ], true)
        ) {
            return false;
        }

        return ! $order->negotiations()
            ->where('status', Negotiation::STATUS_ACCEPTED)
            ->exists();
    }

    /**
     * Mengambil ID pihak lain dalam pesanan.
     */
    private function getOtherPartyId(
        Order $order,
        User $user
    ): int {
        $order->loadMissing('service');

        if ($order->isSeeker($user)) {
            return (int) $order->service->provider_id;
        }

        return (int) $order->seeker_id;
    }
}
