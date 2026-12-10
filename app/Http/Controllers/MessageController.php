<?php

namespace App\Http\Controllers;

use App\Http\Requests\MessageRequest;
use App\Models\Message;
use App\Models\Order;
use Illuminate\Http\Request;

class MessageController extends Controller
{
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

        Message::create([
            'order_id'  => $order->id,
            'sender_id' => $user->id,
            'message'   => trim($validated['message']),
        ]);

        return redirect()->route('messages.index', ['order_id' => $order->id]);
    }
}
