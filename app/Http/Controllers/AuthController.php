<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showRegister() { return view('auth.register'); }
    public function showLogin()    { return view('auth.login'); }

    public function register(Request $request)
    {
        $data = $request->validate(
            [
                'name'     => 'required|string|max:100',
                'email'    => ['required', 'email', 'max:150', 'unique:users,email', 'not_regex:/admin|disperindagkop/i'],
                'password' => 'required|min:8|confirmed',
            ],
            ['email.not_regex' => 'Gunakan email pribadi. Email yang mengandung kata admin atau disperindagkop tidak boleh dipakai.']
        );

        $user = User::create($data + ['role' => 'pedagang']);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'login'    => 'required|string',
            'password' => 'required',
        ]);

        $kolom = filter_var($data['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        if (Auth::attempt([$kolom => $data['login'], 'password' => $data['password']], $request->boolean('remember'))) {
            $u = Auth::user();

            // Akun admin wajib berinisial "admin" di emailnya
            if ($u->role === 'admin' && stripos($u->email, 'admin') === false) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return back()->withErrors(['login' => 'Email akun admin harus mengandung kata admin.'])->onlyInput('login');
            }

            $request->session()->regenerate();
            return redirect()->route('dashboard');
        }

        return back()->withErrors(['login' => 'Email/username atau password salah.'])->onlyInput('login');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    // Arahkan sesuai role
    public function dashboard()
    {
        $role = Auth::user()->role;

        return match ($role) {
            'admin'    => redirect()->route('admin.dashboard'),
            'pedagang' => redirect()->route('pedagang.dashboard'),
            default    => redirect()->route('user.dashboard'),
        };
    }
}