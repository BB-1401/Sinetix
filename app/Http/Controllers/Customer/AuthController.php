<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    private const COMMON_PASSWORDS = ['password', '12345678', 'qwerty123', 'admin123', 'sinetix123'];

    public function showRegister()
    {
        return view('customer.auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['required', 'string', 'min:9', 'max:20'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'regex:/[A-Za-z]/', 'regex:/[0-9]/'],
            'consent' => ['accepted'],
        ], [
            'password.regex' => 'Kata sandi wajib mengandung kombinasi huruf dan angka (minimal 8 karakter).',
            'consent.accepted' => 'Anda wajib menyetujui pemrosesan data pribadi untuk mendaftar.',
        ]);

        if (in_array(strtolower($data['password']), self::COMMON_PASSWORDS, true)) {
            return back()->withInput()->withErrors(['password' => 'Kata sandi terlalu umum. Gunakan kombinasi yang lebih kuat.']);
        }

        $phone = preg_replace('/[^0-9+]/', '', $data['phone']);
        if (str_starts_with($phone, '0')) {
            $phone = '+62' . substr($phone, 1);
        } elseif (!str_starts_with($phone, '+')) {
            $phone = '+62' . $phone;
        }

        if (User::where('email', $data['email'])->orWhere('phone', $phone)->exists()) {
            return back()->withInput()->withErrors([
                'email' => 'Email atau nomor telepon tidak dapat didaftarkan. Silakan masuk atau gunakan data lain.',
            ]);
        }

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $user = User::create([
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'phone' => $phone,
            'password' => Hash::make($data['password']),
            'role' => 'CUSTOMER',
            'status' => 'UNVERIFIED',
            'otp_code' => $otp,
            'otp_expires_at' => now()->addMinutes(10),
        ]);

        Log::info("[Sinetix OTP] Email: {$user->email} | Kode OTP: {$otp}");
        session(['pending_verify_email' => $user->email, 'demo_otp' => $otp]);

        return redirect()->route('verify.show')->with('status', 'Kode verifikasi 6 digit telah dikirim ke email Anda.');
    }

    public function showVerify()
    {
        $email = session('pending_verify_email');
        if (!$email) {
            return redirect()->route('register');
        }
        $demoOtp = config('app.debug') ? session('demo_otp') : null;
        return view('customer.auth.verify', compact('email', 'demoOtp'));
    }

    public function verify(Request $request)
    {
        $request->validate(['otp' => ['required', 'digits:6']]);
        $email = session('pending_verify_email');
        $user = User::where('email', $email)->where('role', 'CUSTOMER')->first();

        if (!$user) {
            return redirect()->route('register');
        }
        if (!$user->otp_expires_at || $user->otp_expires_at->isPast()) {
            return back()->withErrors(['otp' => 'Kode OTP telah kedaluwarsa. Klik Kirim ulang kode.']);
        }
        if (!hash_equals((string) $user->otp_code, (string) $request->input('otp'))) {
            return back()->withErrors(['otp' => 'Kode OTP salah. Periksa kembali 6 digit kode Anda.']);
        }

        $user->update([
            'status' => 'ACTIVE',
            'email_verified_at' => now(),
            'otp_code' => null,
            'otp_expires_at' => null,
        ]);

        session()->forget(['pending_verify_email', 'demo_otp']);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('home')->with('toast', 'Email berhasil diverifikasi. Selamat datang di Sinetix!');
    }

    public function resendOtp()
    {
        $email = session('pending_verify_email');
        $user = User::where('email', $email)->where('status', 'UNVERIFIED')->first();
        if (!$user) {
            return redirect()->route('register');
        }

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $user->update([
            'otp_code' => $otp,
            'otp_expires_at' => now()->addMinutes(10),
        ]);
        Log::info("[Sinetix OTP Resend] Email: {$user->email} | Kode OTP: {$otp}");
        session(['demo_otp' => $otp]);

        return back()->with('status', 'Kode verifikasi baru telah dikirim.');
    }

    public function showLogin()
    {
        return view('customer.auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $login = trim($request->input('login'));
        $normalizedPhone = preg_replace('/[^0-9+]/', '', $login);
        if (str_starts_with($normalizedPhone, '0')) {
            $normalizedPhone = '+62' . substr($normalizedPhone, 1);
        }

        $user = User::where('role', 'CUSTOMER')
            ->where(function ($q) use ($login, $normalizedPhone) {
                $q->where('email', strtolower($login))
                    ->orWhere('phone', $login)
                    ->orWhere('phone', $normalizedPhone);
            })
            ->first();

        if (!$user) {
            return back()->withInput()->withErrors(['login' => 'Email/telepon atau kata sandi tidak sesuai.']);
        }

        if ($user->isLocked()) {
            $remaining = now()->diffInSeconds($user->locked_until);
            $mins = floor($remaining / 60);
            $secs = $remaining % 60;
            return back()->withInput()->withErrors([
                'login' => sprintf('Terlalu banyak percobaan. Coba lagi dalam %02d:%02d.', $mins, $secs),
            ]);
        }

        if ($user->status === 'INACTIVE') {
            return back()->withInput()->withErrors(['login' => 'Akun Anda dinonaktifkan. Hubungi layanan pelanggan.']);
        }

        if (!Hash::check($request->input('password'), $user->password)) {
            $attempts = $user->failed_login_attempts + 1;
            $updates = ['failed_login_attempts' => $attempts];
            if ($attempts >= 5) {
                $updates['locked_until'] = now()->addMinutes(15);
                $updates['failed_login_attempts'] = 0;
            }
            $user->update($updates);
            return back()->withInput()->withErrors(['login' => 'Email/telepon atau kata sandi tidak sesuai.']);
        }

        if ($user->status === 'UNVERIFIED') {
            session(['pending_verify_email' => $user->email, 'demo_otp' => $user->otp_code]);
            return redirect()->route('verify.show')->with('status', 'Verifikasi email Anda terlebih dahulu.');
        }

        $user->update(['failed_login_attempts' => 0, 'locked_until' => null]);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    public function showForgot()
    {
        return view('customer.auth.forgot');
    }

    public function sendReset(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);
        $user = User::where('email', strtolower($request->input('email')))->where('role', 'CUSTOMER')->first();
        if ($user) {
            $token = Str::random(40);
            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $user->email],
                ['token' => hash('sha256', $token), 'created_at' => now()]
            );
            $resetUrl = route('password.reset', ['token' => $token, 'email' => $user->email]);
            Log::info("[Sinetix Reset Password] {$user->email} -> {$resetUrl}");
            if (config('app.debug')) {
                session()->flash('demo_reset_url', $resetUrl);
            }
        }
        return back()->with('status', 'Jika email terdaftar, tautan atur ulang kata sandi telah dikirim (berlaku 15 menit).');
    }

    public function showReset(Request $request)
    {
        return view('customer.auth.reset', [
            'token' => $request->query('token'),
            'email' => $request->query('email'),
        ]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'regex:/[A-Za-z]/', 'regex:/[0-9]/'],
        ]);

        $record = DB::table('password_reset_tokens')->where('email', strtolower($request->input('email')))->first();
        if (!$record
            || !hash_equals($record->token, hash('sha256', $request->input('token')))
            || \Carbon\Carbon::parse($record->created_at)->addMinutes(15)->isPast()
        ) {
            return back()->withErrors(['email' => 'Tautan atur ulang tidak valid atau telah kedaluwarsa (batas 15 menit).']);
        }

        $user = User::where('email', strtolower($request->input('email')))->firstOrFail();
        $user->update(['password' => Hash::make($request->input('password')), 'failed_login_attempts' => 0, 'locked_until' => null]);
        DB::table('password_reset_tokens')->where('email', $user->email)->delete();

        return redirect()->route('login')->with('status', 'Kata sandi berhasil diperbarui. Silakan masuk.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('home');
    }

    public function account()
    {
        return view('customer.account', ['user' => auth()->user()]);
    }

    public function updateProfile(Request $request)
    {
        $user = auth()->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'min:9', 'max:20', 'unique:users,phone,' . $user->id],
        ]);
        $user->update($data);
        return back()->with('toast', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request)
    {
        $user = auth()->user();
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'regex:/[A-Za-z]/', 'regex:/[0-9]/'],
        ]);
        $user->update(['password' => Hash::make($request->input('password'))]);
        return back()->with('toast', 'Kata sandi berhasil diubah.');
    }

    public function deactivateAccount(Request $request)
    {
        $request->validate(['password' => ['required', 'current_password']]);
        $user = auth()->user();
        $user->update(['status' => 'INACTIVE']);

        Booking::where('user_id', $user->id)->where('status', 'PENDING')->each(function (Booking $b) {
            $b->update(['status' => 'CANCELLED']);
            BookingSeat::where('booking_id', $b->id)->update(['seat_status' => 'RELEASED']);
        });

        AuditLog::record('CUSTOMER_SELF_DEACTIVATED', "Pelanggan {$user->email} menonaktifkan akunnya sendiri", 'User', $user->id);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('toast', 'Akun Anda telah dinonaktifkan.');
    }
}
