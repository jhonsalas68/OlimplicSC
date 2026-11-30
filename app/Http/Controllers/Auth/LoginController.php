<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use App\Models\User;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $throttleKey = Str::lower($credentials['username']) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()->withErrors([
                'username' => "Demasiados intentos de inicio de sesión. Intenta nuevamente en {$seconds} segundos.",
            ])->onlyInput('username');
        }

        $genericError = 'Credenciales incorrectas o cuenta no habilitada.';
        $user = User::where('username', $credentials['username'])->first();

        if (!$user) {
            RateLimiter::hit($throttleKey, 60);
            \App\Services\ActivityLogger::logGuest('login_fallido', "Usuario no encontrado: {$credentials['username']}");
            return back()->withErrors([
                'username' => $genericError,
            ])->onlyInput('username');
        }

        if (!$user->is_active) {
            RateLimiter::hit($throttleKey, 60);
            \App\Services\ActivityLogger::logGuest('login_fallido', "Intento de inicio de sesión de usuario inactivo: {$credentials['username']}");
            return back()->withErrors([
                'username' => $genericError,
            ])->onlyInput('username');
        }

        if (Auth::attempt(['username' => $credentials['username'], 'password' => $credentials['password']], $request->filled('remember'))) {
            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();

            $user = Auth::user();
            \App\Services\ActivityLogger::log('inicio_sesion', "El usuario inició sesión.");

            if ($user->hasRole('Coach')) {
                return redirect()->route('coach.dashboard');
            }

            return redirect()->intended('/admin/dashboard');
        }

        RateLimiter::hit($throttleKey, 60);
        \App\Services\ActivityLogger::logGuest('login_fallido', "Contraseña incorrecta para el usuario: {$credentials['username']}");
        return back()->withErrors([
            'username' => $genericError,
        ])->onlyInput('username');
    }

    public function logout(Request $request)
    {
        if (Auth::check()) {
            \App\Services\ActivityLogger::log('cierre_sesion', "El usuario cerró sesión.");
        }
        
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }
}
