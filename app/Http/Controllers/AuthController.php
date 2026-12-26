<?php

namespace App\Http\Controllers;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'These credentials do not match our records.'])->onlyInput('email');
        }

        if (Auth::user()->is_active === false) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors(['email' => 'Your account has been deactivated. Please contact an administrator.'])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended($this->dashboardFor(Auth::user()));
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', 'in:buyer,seller'],
            'seller_type' => ['nullable', 'required_if:role,seller', 'in:individual,business'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $sellerType = $data['seller_type'] ?? null;
        unset($data['seller_type']);
        $data['password'] = Hash::make($data['password']);

        // User + seller profile are created atomically: no seller account without a profile.
        $user = DB::transaction(function () use ($data, $sellerType) {
            $user = User::create($data);

            if ($user->role === 'seller') {
                $user->sellerProfile()->create([
                    'seller_type' => $sellerType,
                    'legal_name' => $user->name,
                    'display_name' => $user->name,
                    'contact_email' => $user->email,
                    'contact_phone' => $user->phone,
                    'status' => 'pending',
                    'verification_source' => 'none',
                ]);
            }

            return $user;
        });

        Auth::login($user);

        return redirect($this->dashboardFor($user))->with('success', 'Account created. Welcome to Safe Cart!');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    // ---- Demo Forgot / Reset Password (Simulated Notification, No SMTP) ----
    public function showForgotPassword()
    {
        return view('auth.forgot-password');
    }

    public function sendResetCode(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $normalizedEmail = mb_strtolower(trim($data['email']));
        $throttleKey = 'pwd-reset-req:' . $normalizedEmail . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 3)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withErrors([
                'email' => "Too many reset requests. Please try again in {$seconds} seconds.",
            ])->onlyInput('email');
        }
        RateLimiter::hit($throttleKey, 600);

        $user = User::whereRaw('LOWER(email) = ?', [$normalizedEmail])->first();

        $redirect = redirect()->route('password.reset')
            ->with('info', 'If an account exists for that email address, a 6-digit password reset code has been generated.')
            ->with('reset_email', $normalizedEmail);

        if ($user && $user->is_active !== false) {
            $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $user->email],
                [
                    'token' => Hash::make($code),
                    'created_at' => now(),
                ]
            );

            RateLimiter::clear('pwd-reset-try:' . $normalizedEmail);

            $redirect->with('demo_reset_payload', Crypt::encryptString($code));
        }

        return $redirect;
    }

    public function showResetPassword()
    {
        return view('auth.reset-password');
    }

    public function resetPassword(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'code' => ['required', 'string', 'size:6'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $normalizedEmail = mb_strtolower(trim($data['email']));
        $attemptKey = 'pwd-reset-try:' . $normalizedEmail;

        if (RateLimiter::tooManyAttempts($attemptKey, 5)) {
            DB::table('password_reset_tokens')->whereRaw('LOWER(email) = ?', [$normalizedEmail])->delete();

            return back()->withErrors([
                'code' => 'Too many incorrect attempts. Please request a new reset code.',
            ])->withInput($request->only('email'));
        }

        $user = User::whereRaw('LOWER(email) = ?', [$normalizedEmail])->first();
        $record = $user
            ? DB::table('password_reset_tokens')->where('email', $user->email)->first()
            : null;

        if (! $user || ! $record) {
            RateLimiter::hit($attemptKey, 600);

            return back()->withErrors([
                'code' => 'Invalid or expired reset code.',
            ])->withInput($request->only('email'));
        }

        if (Carbon::parse($record->created_at)->addMinutes(10)->isPast()) {
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();

            return back()->withErrors([
                'code' => 'This reset code has expired. Please request a new one.',
            ])->withInput($request->only('email'));
        }

        if (! Hash::check($data['code'], $record->token)) {
            RateLimiter::hit($attemptKey, 600);
            if (RateLimiter::tooManyAttempts($attemptKey, 5)) {
                DB::table('password_reset_tokens')->where('email', $user->email)->delete();

                return back()->withErrors([
                    'code' => 'Too many incorrect attempts. Please request a new reset code.',
                ])->withInput($request->only('email'));
            }

            return back()->withErrors([
                'code' => 'Invalid or expired reset code.',
            ])->withInput($request->only('email'));
        }

        $user->update(['password' => Hash::make($data['password'])]);
        DB::table('password_reset_tokens')->where('email', $user->email)->delete();
        RateLimiter::clear($attemptKey);

        return redirect()->route('login')
            ->with('success', 'Your password has been reset. You can now log in with your new password.');
    }

    // Send each role to its own dashboard after login.
    private function dashboardFor(User $user): string
    {
        return match ($user->role) {
            'admin' => '/admin',
            'seller' => '/seller/dashboard',
            'delivery' => '/delivery/dashboard',
            default => '/buyer/dashboard',
        };
    }
}
