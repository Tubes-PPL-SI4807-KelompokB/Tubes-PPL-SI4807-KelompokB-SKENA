<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    /**
     * PBI-17 – daftar notifikasi dan filter.
     */

    public function index(Request $request)
    {
        $query = Notification::where('user_id', Auth::id());

        // Filter status.
        if ($request->query('status') === 'unread') {
            $query->unread();
        }

        // Filter jenis notifikasi.
        if ($request->filled('type') && $request->query('type') !== 'all') {
            $query->where('type', $request->query('type'));
        }

        $notifications = $query
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('notifications.index', compact('notifications'));
    }

    /**
     * PBI-17 – tandai satu notifikasi sudah dibaca.
     */
    public function update(Request $request, $id)
    {
        $notification = Notification::where('user_id', Auth::id())
            ->findOrFail($id);

        $notification->markAsRead();

        if ($request->boolean('buka') && $notification->url) {
            return redirect($notification->url);
        }

        return redirect()
            ->route('notifications.index')
            ->with('success', 'Notifikasi berhasil ditandai sudah dibaca.');
    }

    /**
     * PBI-17 – tandai semua notifikasi sudah dibaca.
     */
    public function markAllAsRead()
    {
        Notification::where('user_id', Auth::id())
            ->unread()
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return redirect()
            ->route('notifications.index')
            ->with('success', 'Semua notifikasi berhasil ditandai sudah dibaca.');
    }

    /**
     * PBI-17 – hapus satu notifikasi.
     */
    public function destroy($id)
    {
        $notification = Notification::where('user_id', Auth::id())
            ->findOrFail($id);

        $notification->delete();

        return redirect()
            ->route('notifications.index')
            ->with('success', 'Notifikasi berhasil dihapus.');
    }

    /**
     * PBI-17 – hapus semua notifikasi yang sudah dibaca.
     */
    public function destroyRead()
    {
        Notification::where('user_id', Auth::id())
            ->where('is_read', true)
            ->delete();

        return redirect()
            ->route('notifications.index')
            ->with('success', 'Semua notifikasi yang sudah dibaca berhasil dihapus.');
    }
}