<?php

namespace App\Services;

use App\Models\InventoryNotification;
use App\Models\Item;
use App\Models\User;

class NotificationService
{
    /**
     * Send a notification to all active users matching the given roles.
     *
     * @param  array<int, string>  $roles
     */
    public static function notifyRoles(
        array $roles,
        string $type,
        string $title,
        string $message,
        ?string $link = null
    ): void {
        $users = User::where('is_active', true)
            ->whereIn('role', $roles)
            ->get(['id']);

        foreach ($users as $user) {
            InventoryNotification::create([
                'user_id' => $user->id,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'link' => $link,
                'is_read' => false,
            ]);
        }
    }

    public static function notifyUser(
        int $userId,
        string $type,
        string $title,
        string $message,
        ?string $link = null
    ): void {
        InventoryNotification::create([
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'link' => $link,
            'is_read' => false,
        ]);
    }

    public static function notifyLowStockIfNeeded(Item $item): void
    {
        if (! $item->isLowStock()) {
            return;
        }

        $unitAbbr = $item->unit?->abbreviation ?? 'pcs';

        self::notifyRoles(
            [User::ROLE_ADMIN, User::ROLE_MANAJER, User::ROLE_PETUGAS_GUDANG],
            InventoryNotification::TYPE_LOW_STOCK,
            "Stok Minimum: {$item->name}",
            "Stok [{$item->sku}] {$item->name} tersisa {$item->stock} {$unitAbbr} (batas minimum {$item->min_stock} {$unitAbbr}).",
            route('items.stock-card', $item)
        );
    }
}
