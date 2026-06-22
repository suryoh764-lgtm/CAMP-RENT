<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $credentials['email'])->first();

        // Note: The database uses bcrypt password hashes.
        // We verify the password against the password_hash column in the user table.
        if ($user && Hash::check($credentials['password'], $user->password_hash)) {
            if (!$user->is_active) {
                return back()->withErrors([
                    'email' => 'Akun Anda tidak aktif.',
                ]);
            }
            Auth::login($user);
            $request->session()->regenerate();

            // Update login metadata
            $user->update([
                'last_login_at' => now(),
                'last_login_ip' => $request->ip()
            ]);

            if ($user->isAdmin()) {
                return redirect()->route('admin.dashboard');
            }

            return redirect()->intended(route('dashboard'));
        }

        return back()->withErrors([
            'email' => 'Email atau password yang Anda masukkan salah.',
        ])->onlyInput('email');
    }

    public function showRegister()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|string|email|max:190|unique:users',
            'phone' => 'required|string|max:20',
            'password' => 'required|string|min:6|confirmed',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
        ]);

        // Create the user using bcrypt for password_hash
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'password_hash' => bcrypt($data['password']),
            'role' => 'customer',
            'address' => $data['address'] ?? null,
            'city' => $data['city'] ?? null,
            'is_verified' => 0,
            'is_active' => 1,
        ]);

        Auth::login($user);

        return redirect()->route('dashboard')->with('success', 'Pendaftaran berhasil! Selamat datang.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('home');
    }
}
