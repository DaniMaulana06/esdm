<?php

namespace App\Http\Controllers;

use App\Http\Resources\NotificationResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    private const LIMIT = 10;

    /**
     * Daftar notifikasi terbaru milik user yang sedang login.
     */
    public function index(Request $request): JsonResponse
    {
        $notifications = $request->user()
            ->notifications()
            ->reorder()
            ->orderByRaw('read_at IS NULL DESC')
            ->latest()
            ->take(self::LIMIT)
            ->get();

        return response()->json([
            'notifications' => NotificationResource::collection($notifications)->resolve(),
            'unread_count' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    /**
     * Tandai satu notifikasi sebagai dibaca lalu arahkan ke halaman terkait.
     */
    public function markAsRead(Request $request, string $notification): RedirectResponse
    {
        $item = $request->user()
            ->notifications()
            ->whereKey($notification)
            ->firstOrFail();

        if ($item->read_at === null) {
            $item->markAsRead();
        }

        return redirect($item->data['url'] ?? route('dashboard'));
    }

    /**
     * Tandai semua notifikasi milik user sebagai dibaca.
     */
    public function markAllAsRead(Request $request): RedirectResponse
    {
        $request->user()
            ->unreadNotifications()
            ->update(['read_at' => now()]);

        return back();
    }
}
