<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public const ACTIONS = [
        'login' => 'Login',
        'created' => 'Tambah (Created)',
        'updated' => 'Ubah (Updated)',
        'deleted' => 'Hapus (Deleted)',
        'backup' => 'Backup Database',
    ];

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $userId = (string) $request->query('user_id', '');
        $actionFilter = (string) $request->query('action', '');
        $dateFrom = (string) $request->query('date_from', '');
        $dateTo = (string) $request->query('date_to', '');

        $logs = AuditLog::with('user')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('description', 'like', "%{$search}%")
                        ->orWhere('auditable_type', 'like', "%{$search}%");
                });
            })
            ->when($userId !== '', fn ($query) => $query->where('user_id', $userId))
            ->when($actionFilter !== '' && array_key_exists($actionFilter, self::ACTIONS), function ($query) use ($actionFilter): void {
                $query->where('action', $actionFilter);
            })
            ->when($dateFrom !== '', fn ($query) => $query->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($query) => $query->whereDate('created_at', '<=', $dateTo))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('audit-logs.index', [
            'logs' => $logs,
            'users' => User::orderBy('name')->get(['id', 'name', 'role']),
            'actions' => self::ACTIONS,
            'filters' => [
                'q' => $search,
                'user_id' => $userId,
                'action' => $actionFilter,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ]);
    }
}
