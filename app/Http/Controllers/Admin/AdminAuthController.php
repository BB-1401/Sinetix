<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AdminAuthController extends Controller
{
    public function showLogin()
    {
        return view('admin.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', strtolower($request->input('email')))
            ->where('role', 'ADMIN')
            ->first();

        if (!$user || $user->status !== 'ACTIVE' || !Hash::check($request->input('password'), $user->password)) {
            AuditLog::record('ADMIN_LOGIN_FAILED', "Percobaan login admin gagal untuk {$request->input('email')}");
            return back()->withInput()->withErrors(['email' => 'Kredensial admin tidak valid.']);
        }

        Auth::login($user);
        $request->session()->regenerate();
        AuditLog::record('ADMIN_LOGIN_SUCCESS', "Admin {$user->email} masuk ke panel admin", 'User', $user->id, null, null, null, $user);

        return redirect()->route('admin.dashboard');
    }

    public function logout(Request $request)
    {
        AuditLog::record('ADMIN_LOGOUT', 'Admin keluar dari panel');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
