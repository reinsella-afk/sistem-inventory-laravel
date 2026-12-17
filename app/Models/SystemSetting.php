<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class SystemSetting extends Model
{
    public const DEFAULTS = [
        'org_name' => 'BloomStock Inventory',
        'org_email' => 'inventory@bloomstock.test',
        'org_phone' => '021-5550100',
        'org_address' => 'Jl. Jend. Sudirman Kav. 10, Jakarta Pusat',
        'default_min_stock' => '10',
        'timezone' => 'Asia/Jakarta',
    ];

    protected $fillable = [
        'key',
        'value',
    ];

    public static function getValue(string $key, ?string $fallback = null): ?string
    {
        $default = $fallback ?? (self::DEFAULTS[$key] ?? null);

        if (! Schema::hasTable('system_settings')) {
            return $default;
        }

        $record = self::where('key', $key)->first();

        return $record?->value ?? $default;
    }

    public static function setValue(string $key, ?string $value): void
    {
        self::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    /**
     * @return array<string, string>
     */
    public static function allSettings(): array
    {
        $settings = self::DEFAULTS;

        if (! Schema::hasTable('system_settings')) {
            return $settings;
        }

        foreach (self::all() as $row) {
            $settings[$row->key] = (string) ($row->value ?? '');
        }

        return $settings;
    }
}
