<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Location extends Model
{
    protected $fillable = [
        'warehouse',
        'rack',
        'location_name',
        'capacity',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }

    public function displayLabel(): string
    {
        return "{$this->warehouse} / {$this->rack} — {$this->location_name}";
    }
}
