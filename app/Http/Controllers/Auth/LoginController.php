<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
        ]);

        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$credentials['email']])
            ->where('is_active', true)
            ->first();

        if ($user && blank($user->getAuthPassword())) {
            return back()->withErrors([
                'email' => 'This account uses Google sign-in and does not have a password. Please use Continue with Google.',
            ])->onlyInput('email');
        }

        if ($user && ! preg_match('/^\$2[ayb]\$/', (string) $user->getAuthPassword())) {
            Log::warning('Password login blocked because the stored password is not a valid bcrypt hash.', [
                'user_id' => $user->getKey(),
            ]);

            return back()->withErrors([
                'email' => 'This account password needs to be reset before password sign-in can be used.',
            ])->onlyInput('email');
        }

        if (Auth::attempt([...$credentials, 'is_active' => true], $request->boolean('remember'))) {
            $request->session()->regenerate();

            return redirect()->intended('/dashboard');
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
