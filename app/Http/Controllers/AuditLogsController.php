<?php

namespace App\Http\Controllers;

use App\Models\AuditLogs;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogsController extends Controller
{
    /**
     * Menampilkan riwayat perubahan data dari tabel audit_logs.
     *
     * Hanya dapat diakses oleh admin dan pimpinan (lihat route middleware).
     */
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'action' => ['nullable', 'string', 'max:100'],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date'],
        ]);

        $query = AuditLogs::query()
            ->with('user:id,name,email,role');

        $query->when(
            $filters['search'] ?? null,
            function ($query, string $search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('action', 'like', "%{$search}%")
                        ->orWhere('auditable_type', 'like', "%{$search}%")
                        ->orWhereHas('user', function ($user) use ($search) {
                            $user->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                });
            }
        );

        $query->when(
            $filters['action'] ?? null,
            fn ($query, string $action) => $query->where('action', $action)
        );

        $query->when(
            $filters['dari'] ?? null,
            fn ($query, string $dari) => $query->whereDate('created_at', '>=', $dari)
        );

        $query->when(
            $filters['sampai'] ?? null,
            fn ($query, string $sampai) => $query->whereDate('created_at', '<=', $sampai)
        );

        $logs = $query
            ->latest('created_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $actions = AuditLogs::query()
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action')
            ->values();

        return Inertia::render('AuditLogs/Index', [
            'logs' => $logs,
            'actions' => $actions,
            'filters' => [
                'search' => $filters['search'] ?? '',
                'action' => $filters['action'] ?? '',
                'dari' => $filters['dari'] ?? '',
                'sampai' => $filters['sampai'] ?? '',
            ],
        ]);
    }
}
