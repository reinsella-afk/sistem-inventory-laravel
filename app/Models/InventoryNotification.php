<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryNotification extends Model
{
    public const TYPE_LOW_STOCK = 'low_stock';
    public const TYPE_TRANSACTION_IN = 'transaction_in';
    public const TYPE_TRANSACTION_OUT = 'transaction_out';
    public const TYPE_OUTGOING_REQUEST = 'outgoing_request';
    public const TYPE_STOCK_OPNAME = 'stock_opname';

    protected $fillable = [
        'user_id',
        'type',
        'title',
        'message',
        'link',
        'is_read',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'is_read' => 'boolean',
            'read_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function markAsRead(): void
    {
        if (! $this->is_read) {
            $this->update([
                'is_read' => true,
                'read_at' => now(),
            ]);
        }
    }
}
