<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStaffFunction
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();

        if (!$user || !$user->isStaff()) {
            abort(403, 'Hanya petugas bioskop yang dapat mengakses halaman ini.');
        }

        $allowed = match ($permission) {
            'validate' => $user->canValidate(),
            'cashier' => $user->canCashier(),
            default => false,
        };

        if (!$allowed) {
            AuditLog::record(
                'UNAUTHORIZED_STAFF_FUNCTION',
                "Petugas {$user->email} mencoba mengakses fungsi {$permission} tanpa izin",
                'Route',
                $request->path(),
                null,
                ['permission' => $permission],
                null,
                $user
            );
            abort(403, 'Izin fungsi Anda tidak mencakup fitur ini.');
        }

        return $next($request);
    }
}
