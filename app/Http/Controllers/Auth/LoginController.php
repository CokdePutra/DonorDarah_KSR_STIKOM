<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function showUser()
    {
        return view('auth.login');
    }

    public function showAdmin()
    {
        return view('auth.admin-login');
    }

    public function loginUser(Request $request)
    {
        return $this->attempt($request, 'user', route('user.dashboard'));
    }

    public function loginAdmin(Request $request)
    {
        return $this->attempt($request, 'admin', route('admin.dashboard'));
    }

    private function attempt(Request $request, string $role, string $redirect)
    {
        $data = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $key = Str::lower($data['login']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'login' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)]),
            ]);
        }

        // Login bisa menggunakan email atau NIM
        $field = filter_var($data['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'nim';
        $credentials = [$field => $data['login'], 'password' => $data['password'], 'role' => $role];

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['login' => __('auth.failed')]);
        }

        RateLimiter::clear($key);

        if (! Auth::user()->is_active) {
            Auth::logout();
            throw ValidationException::withMessages(['login' => 'Akun Anda dinonaktifkan. Hubungi panitia.']);
        }

        $request->session()->regenerate();

        return redirect()->intended($redirect);
    }

    public function logout(Request $request)
    {
        $wasAdmin = $request->user()?->isAdmin();
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route($wasAdmin ? 'admin.login' : 'home')->with('success', 'Anda berhasil logout.');
    }
}
