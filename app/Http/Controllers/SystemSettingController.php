<?php

namespace App\Http\Controllers;

use App\Models\SystemSetting;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SystemSettingController extends Controller
{
    public const TIMEZONES = [
        'Asia/Jakarta' => 'WIB — Asia/Jakarta (UTC+7)',
        'Asia/Makassar' => 'WITA — Asia/Makassar (UTC+8)',
        'Asia/Jayapura' => 'WIT — Asia/Jayapura (UTC+9)',
        'UTC' => 'UTC (Universal Time)',
    ];

    public function index(): View
    {
        $settings = SystemSetting::allSettings();
        $connection = config('database.default');
        $dbPath = config("database.connections.{$connection}.database");
        $dbSizeBytes = ($connection === 'sqlite' && is_string($dbPath) && file_exists($dbPath))
            ? filesize($dbPath)
            : null;

        return view('settings.index', [
            'settings' => $settings,
            'timezones' => self::TIMEZONES,
            'dbDriver' => $connection,
            'dbSizeBytes' => $dbSizeBytes,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'org_name' => ['required', 'string', 'max:120'],
            'org_email' => ['required', 'email', 'max:150'],
            'org_phone' => ['required', 'string', 'max:40'],
            'org_address' => ['required', 'string', 'max:300'],
            'default_min_stock' => ['required', 'integer', 'min:0', 'max:100000'],
            'timezone' => ['required', Rule::in(array_keys(self::TIMEZONES))],
        ], [
            'org_name.required' => 'Nama organisasi wajib diisi.',
            'org_email.required' => 'Email organisasi wajib diisi.',
            'org_email.email' => 'Format email organisasi tidak valid.',
            'org_phone.required' => 'Telepon organisasi wajib diisi.',
            'org_address.required' => 'Alamat organisasi wajib diisi.',
            'default_min_stock.required' => 'Batas stok minimum default wajib diisi.',
            'default_min_stock.integer' => 'Batas stok minimum harus berupa angka bulat.',
            'timezone.required' => 'Zona waktu wajib dipilih.',
            'timezone.in' => 'Zona waktu tidak valid.',
        ]);

        $oldValues = SystemSetting::allSettings();

        foreach ($validated as $key => $value) {
            SystemSetting::setValue($key, (string) $value);
        }

        $anchor = SystemSetting::where('key', 'org_name')->firstOrFail();

        AuditLogger::record(
            'updated',
            $anchor,
            'Memperbarui pengaturan sistem & profil organisasi',
            $oldValues,
            $validated
        );

        return redirect()
            ->route('settings.index')
            ->with('status', 'Pengaturan sistem berhasil disimpan.');
    }

    public function backupDatabase(): BinaryFileResponse|StreamedResponse|RedirectResponse
    {
        $connection = config('database.default');
        $dbPath = config("database.connections.{$connection}.database");
        $anchor = SystemSetting::firstOrCreate(['key' => 'org_name'], ['value' => config('app.name', 'BloomStock')]);

        if ($connection === 'sqlite' && is_string($dbPath) && file_exists($dbPath)) {
            $backupName = 'backup-inventory-' . now()->format('Ymd-His') . '.sqlite';

            AuditLogger::record(
                'backup',
                $anchor,
                "Mengunduh backup database SQLite ({$backupName})",
                null,
                ['driver' => 'sqlite', 'filename' => $backupName]
            );

            return response()->download($dbPath, $backupName, [
                'Content-Type' => 'application/x-sqlite3',
            ]);
        }

        // Fallback JSON snapshot untuk driver non-file (misal :memory: saat test atau MySQL)
        $tables = ['users', 'categories', 'units', 'suppliers', 'locations', 'items', 'inventory_transactions', 'outgoing_requests', 'stock_opnames', 'system_settings'];
        $snapshot = [];
        foreach ($tables as $table) {
            if (DB::getSchemaBuilder()->hasTable($table)) {
                $snapshot[$table] = DB::table($table)->get()->toArray();
            }
        }

        $backupName = 'backup-inventory-' . now()->format('Ymd-His') . '.json';

        AuditLogger::record(
            'backup',
            $anchor,
            "Mengunduh snapshot backup database ({$backupName})",
            null,
            ['driver' => $connection, 'filename' => $backupName]
        );

        return response()->streamDownload(function () use ($snapshot): void {
            echo json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }, $backupName, [
            'Content-Type' => 'application/json; charset=UTF-8',
        ]);
    }
}
