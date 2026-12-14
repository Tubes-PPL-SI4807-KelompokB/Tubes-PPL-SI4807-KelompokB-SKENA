<?php

namespace App\Http\Controllers;

use App\Http\Requests\MessageRequest;
use App\Models\Message;
use App\Models\Order;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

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

        $conversations = $query->get();

        $selectedOrderId = (int) $request->input('order_id', 0);
        $activeOrder = $selectedOrderId > 0
            ? $conversations->firstWhere('id', $selectedOrderId)
            : $conversations->first();

        if ($activeOrder) {
            Message::where('order_id', $activeOrder->id)
                ->where('sender_id', '!=', $user->id)
                ->whereNull('read_at')
                ->update(['read_at' => now()]);
        }

        $totalUnread = Message::whereIn('order_id', $conversations->pluck('id'))
            ->where('sender_id', '!=', $user->id)
            ->whereNull('read_at')
            ->count();

        return view('messages.index', compact('conversations', 'activeOrder', 'search', 'totalUnread'));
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
                "{$user->name} mengirim pesan pada pesanan {$order->code}: " . Str::limit($msg->message, 80),
                ['order_id' => $order->id, 'message_id' => $msg->id]
            );
        }

        return redirect()->route('messages.index', ['order_id' => $order->id]);
    }

    public function update(Request $request, $id)
    {
        $user    = auth()->user();
        $message = Message::with('order')->findOrFail($id);

        abort_if(
            !$user->isAdmin() && (int) $message->sender_id !== (int) $user->id,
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

        return redirect()->route('messages.index', ['order_id' => $message->order_id])
            ->with('success', 'Pesan berhasil diubah.');
    }

    public function destroy($id)
    {
        $user    = auth()->user();
        $message = Message::with('order')->findOrFail($id);

        abort_if(
            !$user->isAdmin() && (int) $message->sender_id !== (int) $user->id,
            403,
            'Anda hanya dapat menghapus pesan milik sendiri.'
        );

        $message->update([
            'message'    => 'Pesan dihapus',
            'deleted_at' => now(),
        ]);

        return redirect()->route('messages.index', ['order_id' => $message->order_id])
            ->with('success', 'Pesan berhasil dihapus.');
    }
}
