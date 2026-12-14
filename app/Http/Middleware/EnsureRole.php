<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Silakan masuk terlebih dahulu.'], 401);
            }
            if (in_array('ADMIN', $roles, true)) {
                return redirect()->route('admin.login');
            }
            if (in_array('STAFF', $roles, true)) {
                return redirect()->route('staff.login');
            }
            return redirect()->route('login');
        }

        if ($user->status === 'INACTIVE') {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login')->withErrors(['email' => 'Akun Anda dinonaktifkan.']);
        }

        if (!in_array($user->role, $roles, true)) {
            AuditLog::record(
                'UNAUTHORIZED_ACCESS_ATTEMPT',
                "Percobaan akses tidak sah ke {$request->path()} oleh {$user->email} ({$user->role})",
                'Route',
                $request->path(),
                null,
                ['required_roles' => $roles],
                null,
                $user
            );

            abort(403, 'Anda tidak memiliki hak akses ke halaman ini.');
        }

        return $next($request);
    }
}
