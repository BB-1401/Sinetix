<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class StaffAuthController extends Controller
{
    public function showLogin()
    {
        return view('staff.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', strtolower($request->input('email')))
            ->where('role', 'STAFF')
            ->with('staffProfile')
            ->first();

        if (!$user || $user->status !== 'ACTIVE' || !Hash::check($request->input('password'), $user->password)) {
            AuditLog::record('STAFF_LOGIN_FAILED', "Login petugas gagal untuk {$request->input('email')}");
            return back()->withInput()->withErrors(['email' => 'Email atau kata sandi petugas tidak valid.']);
        }

        Auth::login($user);
        $request->session()->regenerate();
        AuditLog::record('STAFF_LOGIN_SUCCESS', "Petugas {$user->email} masuk ke panel petugas", 'User', $user->id, null, null, null, $user);

        if ($user->staffProfile?->must_change_password) {
            return redirect()->route('staff.password.first');
        }

        return redirect()->route('staff.home');
    }

    public function showChangePassword()
    {
        return view('staff.change-password');
    }

    public function changePassword(Request $request)
    {
        $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed', 'regex:/[A-Za-z]/', 'regex:/[0-9]/'],
        ]);

        $user = auth()->user();
        $user->update(['password' => Hash::make($request->input('password'))]);
        $user->staffProfile?->update(['must_change_password' => false]);

        return redirect()->route('staff.home')->with('toast', 'Kata sandi berhasil diperbarui.');
    }

    public function logout(Request $request)
    {
        AuditLog::record('STAFF_LOGOUT', 'Petugas keluar dari panel');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('staff.login');
    }
}
