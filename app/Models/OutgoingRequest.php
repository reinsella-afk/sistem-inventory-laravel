<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OutgoingRequest extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_COMPLETED = 'completed';

    public const STATUSES = [
        self::STATUS_PENDING => 'Menunggu Persetujuan',
        self::STATUS_APPROVED => 'Disetujui Manajer',
        self::STATUS_REJECTED => 'Ditolak',
        self::STATUS_COMPLETED => 'Selesai Dikeluarkan',
    ];

    protected $fillable = [
        'request_code',
        'item_id',
        'requester_id',
        'quantity',
        'requested_at',
        'purpose',
        'status',
        'manager_id',
        'manager_notes',
        'reviewed_at',
        'warehouse_officer_id',
        'processed_at',
        'inventory_transaction_id',
    ];

    protected function casts(): array
    {
        return [
            'requested_at' => 'date',
            'reviewed_at' => 'datetime',
            'processed_at' => 'datetime',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function warehouseOfficer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'warehouse_officer_id');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(InventoryTransaction::class, 'inventory_transaction_id');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }
}

