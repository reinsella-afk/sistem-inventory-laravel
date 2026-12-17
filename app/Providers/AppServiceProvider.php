<?php

namespace App\Providers;

use App\Models\InventoryNotification;
use App\Models\SystemSetting;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        try {
            $timezone = SystemSetting::getValue('timezone');
            if ($timezone && in_array($timezone, timezone_identifiers_list(), true)) {
                Config::set('app.timezone', $timezone);
                date_default_timezone_set($timezone);
            }

            $orgName = SystemSetting::getValue('org_name');
            if ($orgName) {
                Config::set('app.name', $orgName);
            }
        } catch (Throwable) {
            // Abaikan saat aplikasi belum bermigrasi
        }

        View::composer('layouts.app', function ($view): void {
            $unreadCount = 0;
            $orgName = config('app.name', 'BloomStock');

            try {
                if (auth()->check()) {
                    $unreadCount = InventoryNotification::where('user_id', auth()->id())
                        ->where('is_read', false)
                        ->count();
                }
                $orgName = SystemSetting::getValue('org_name', $orgName) ?? $orgName;
            } catch (Throwable) {
                // Abaikan jika tabel belum tersedia
            }

            $view->with([
                'unreadNotificationsCount' => $unreadCount,
                'systemOrgName' => $orgName,
            ]);
        });
    }
}
