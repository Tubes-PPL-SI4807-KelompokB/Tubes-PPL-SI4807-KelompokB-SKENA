<?php

namespace App\Http\Controllers;

use App\Http\Requests\MessageRequest;
use App\Models\Message;
use App\Models\Order;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class MessageController extends Controller
{
    public function __construct(private readonly NotificationService $notifications) {}

    public function index(Request $request)
    {
        $user   = auth()->user();
        $search = trim((string) $request->input('search', ''));

        $query = Order::with([
            'service.provider',
            'seeker',
            'latestWorkProgress',
            'messages' => fn ($q) => $q->with('sender')->orderBy('created_at'),
        ])->latest();

        if (!$user->isAdmin()) {
            $query->where(function ($q) use ($user) {
                $q->where('seeker_id', $user->id)
                  ->orWhereHas('service', fn ($s) => $s->where('provider_id', $user->id));
            });
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->whereHas('service', fn ($s) => $s->where('judul', 'like', "%{$search}%"))
                  ->orWhereHas('seeker', fn ($u) => $u->where('name', 'like', "%{$search}%"))
                  ->orWhereHas('service.provider', fn ($u) => $u->where('name', 'like', "%{$search}%"));
            });
        }

        $orders = $query->get();
        $rooms  = $this->groupIntoRooms($orders, (int) $user->id);

        // Room dipilih lewat ?room=, atau lewat ?order_id= (tautan dari halaman pesanan).
        $selectedOrderId = (int) $request->input('order_id', 0);
        $roomKey         = (string) $request->input('room', '');

        $activeRoom = $rooms->firstWhere('key', $roomKey)
            ?? ($selectedOrderId > 0 ? $rooms->first(fn ($r) => $r->orders->contains('id', $selectedOrderId)) : null)
            ?? $rooms->first();

        // Pesanan yang dipakai saat mengirim pesan: yang diminta, pesanan dari pesan terakhir,
        // atau pesanan terbaru di room itu.
        $activeOrder = $activeRoom
            ? ($activeRoom->orders->firstWhere('id', $selectedOrderId)
                ?? $activeRoom->orders->firstWhere('id', $activeRoom->lastMessage?->order_id)
                ?? $activeRoom->orders->first())
            : null;

        if ($activeRoom) {
            $unreadIds = $activeRoom->messages
                ->where('sender_id', '!=', $user->id)
                ->whereNull('read_at')
                ->pluck('id');

            if ($unreadIds->isNotEmpty()) {
                Message::whereIn('id', $unreadIds)->update(['read_at' => now()]);
                $activeRoom->unread = 0;
            }
        }

        $totalUnread = $rooms->sum('unread');

        return view('messages.index', compact('rooms', 'activeRoom', 'activeOrder', 'search', 'totalUnread'));
    }

    /**
     * Satukan pesanan per pasangan akun (pencari ↔ penyedia) menjadi satu room,
     * seperti chat pribadi. Setiap pesan tetap tercatat pada pesanannya.
     */
    private function groupIntoRooms(Collection $orders, int $userId): Collection
    {
        return $orders
            ->filter(fn (Order $o) => $o->service?->provider_id !== null)
            ->groupBy(function (Order $o) {
                $pair = [(int) $o->seeker_id, (int) $o->service->provider_id];
                sort($pair);

                return implode('-', $pair);
            })
            ->map(function (Collection $orders, string $key) use ($userId) {
                $first    = $orders->first();
                $seeker   = $first->seeker;
                $provider = $first->service->provider;
                $isParty  = in_array($userId, [(int) $seeker?->id, (int) $provider?->id], true);
                $partner  = (int) $seeker?->id === $userId ? $provider : $seeker;

                // Peran lawan bicara bisa berbeda antar pesanan (dia penyedia di satu jasa, pencari di jasa lain).
                $roles = $orders->map(fn (Order $o) => (int) $o->seeker_id === $userId ? 'Penyedia Jasa' : 'Pencari Jasa')->unique();

                $messages = $orders->flatMap->messages
                    ->sortBy([['created_at', 'asc'], ['id', 'asc']])
                    ->values();

                $last = $messages->last();

                return (object) [
                    'key'          => $key,
                    'title'        => $isParty
                        ? ($partner?->name ?? 'Pengguna SKENA')
                        : ($seeker?->name ?? 'Pengguna') . ' & ' . ($provider?->name ?? 'Pengguna'),
                    'partner'      => $isParty ? $partner : null,
                    'partnerRole'  => $isParty ? $roles->implode(' & ') : 'Pencari & Penyedia Jasa',
                    'orders'       => $orders->values(),
                    'messages'     => $messages,
                    'lastMessage'  => $last,
                    'lastActivity' => $last?->created_at ?? $first->created_at,
                    'unread'       => $messages->where('sender_id', '!=', $userId)->whereNull('read_at')->count(),
                ];
            })
            ->sortByDesc(fn ($room) => $room->lastActivity?->getTimestamp() ?? 0)
            ->values();
    }

    public function store(MessageRequest $request)
    {
        $user      = auth()->user();
        $validated = $request->validated();
        $order     = Order::with(['service', 'seeker'])->findOrFail($validated['order_id']);

        abort_if(!$order->isVisibleTo($user), 403, 'Anda tidak memiliki akses ke percakapan pesanan ini.');

        $msg = Message::create([
            'order_id'  => $order->id,
            'sender_id' => $user->id,
            'message'   => trim($validated['message']),
        ]);

        $recipientId = (int) $order->seeker_id === (int) $user->id
            ? $order->service?->provider_id
            : $order->seeker_id;

        if ($recipientId && (int) $recipientId !== (int) $user->id) {
            $this->notifications->send(
                (int) $recipientId,
                'message',
                'Pesan Baru',
                "{$user->name} mengirim pesan baru pada pesanan {$order->code}.",
                ['order_id' => $order->id, 'message_id' => $msg->id]
            );
        }

        if ($request->expectsJson()) {
            // Pemisah tanggal/pesanan hanya disisipkan bila berbeda dari pesan terakhir di layar.
            $date      = $msg->created_at?->timezone('Asia/Jakarta')->format('Y-m-d');
            $newDate   = $date !== (string) $request->input('last_date', '');
            $showOrder = $request->boolean('multi')
                && ($newDate || (int) $request->input('last_order_id') !== (int) $order->id);

            return response()->json([
                'html' => view('messages._item', [
                    'msg'        => $msg,
                    'dateLabel'  => $newDate ? $msg->chatDateLabel() : null,
                    'orderLabel' => $showOrder ? ($order->service?->judul ?? 'Pesanan') . ' · ' . $order->code : null,
                ])->render(),
            ], 201);
        }

        return redirect()->route('messages.index', ['order_id' => $order->id]);
    }

    /** Gelembung pesan saja (tanpa pemisah), untuk mengganti pesan yang diubah/dihapus di tempat. */
    private function bubbleJson(Message $message)
    {
        return response()->json([
            'html' => view('messages._item', ['msg' => $message, 'dateLabel' => null, 'orderLabel' => null])->render(),
        ]);
    }

    public function update(Request $request, $id)
    {
        $user    = auth()->user();
        $message = Message::with('order')->findOrFail($id);

        abort_if(
            (int) $message->sender_id !== (int) $user->id,
            403,
            'Anda hanya dapat mengubah pesan milik sendiri.'
        );

        abort_if($message->isDeleted(), 422, 'Pesan yang sudah dihapus tidak dapat diubah.');

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ], [
            'message.required' => 'Pesan tidak boleh kosong.',
            'message.max'      => 'Pesan maksimal 2000 karakter.',
        ]);

        $message->update([
            'message'   => trim($validated['message']),
            'edited_at' => now(),
        ]);

        if ($request->expectsJson()) {
            return $this->bubbleJson($message);
        }

        return redirect()->route('messages.index', ['order_id' => $message->order_id])
            ->with('success', 'Pesan berhasil diubah.');
    }

    public function destroy(Request $request, $id)
    {
        $user    = auth()->user();
        $message = Message::with('order')->findOrFail($id);

        abort_if(
            (int) $message->sender_id !== (int) $user->id,
            403,
            'Anda hanya dapat menghapus pesan milik sendiri.'
        );

        $message->update([
            'deleted_at' => now(),
        ]);

        if ($request->expectsJson()) {
            return $this->bubbleJson($message);
        }

        return redirect()->route('messages.index', ['order_id' => $message->order_id])
            ->with('success', 'Pesan berhasil dihapus.');
    }
}
