<?php

namespace App\Http\Controllers;

use App\Models\InventoryNotification;
use App\Models\Item;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $statusFilter = (string) $request->query('status', '');
        $typeFilter = (string) $request->query('type', '');

        $notifications = InventoryNotification::where('user_id', $user->id)
            ->when($statusFilter === 'unread', fn ($q) => $q->where('is_read', false))
            ->when($statusFilter === 'read', fn ($q) => $q->where('is_read', true))
            ->when($typeFilter !== '', fn ($q) => $q->where('type', $typeFilter))
            ->orderBy('is_read')
            ->orderByDesc('created_at')
            ->paginate(12)
            ->withQueryString();

        $unreadCount = InventoryNotification::where('user_id', $user->id)
            ->where('is_read', false)
            ->count();

        $lowStockItems = $user->hasAnyRole(['admin', 'manajer', 'petugas_gudang'])
            ? Item::with(['unit', 'location'])->lowStock()->orderBy('stock')->get()
            : collect();

        return view('notifications.index', [
            'notifications' => $notifications,
            'unreadCount' => $unreadCount,
            'lowStockItems' => $lowStockItems,
            'filters' => [
                'status' => $statusFilter,
                'type' => $typeFilter,
            ],
        ]);
    }

    public function markRead(Request $request, InventoryNotification $notification): RedirectResponse
    {
        if ($notification->user_id !== $request->user()->id) {
            abort(403, 'Anda tidak dapat mengakses notifikasi milik pengguna lain.');
        }

        $notification->markAsRead();

        AuditLogger::record(
            'updated',
            $notification,
            "Menandai notifikasi sebagai sudah dibaca: {$notification->title}",
            ['is_read' => false],
            ['is_read' => true]
        );

        return back()->with('status', 'Notifikasi ditandai sudah dibaca.');
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $user = $request->user();
        $updatedCount = InventoryNotification::where('user_id', $user->id)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        if ($updatedCount > 0) {
            AuditLogger::record(
                'updated',
                $user,
                "Menandai {$updatedCount} notifikasi sebagai sudah dibaca",
                null,
                ['marked_read_count' => $updatedCount]
            );
        }

        return back()->with('status', "{$updatedCount} notifikasi ditandai sudah dibaca.");
    }
}
