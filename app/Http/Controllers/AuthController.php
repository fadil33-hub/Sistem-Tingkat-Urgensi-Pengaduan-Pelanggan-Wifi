<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin(Request $request)
    {
        if ($request->session()->get('auth_role') === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        if ($request->session()->get('auth_role') === 'user') {
            return redirect()->route('pengaduan.index');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return back()
                ->withInput($request->only('email'))
                ->with('error', 'Email atau password tidak sesuai.');
        }

        $request->session()->put([
            'auth_id' => $user->id,
            'auth_name' => $user->name,
            'auth_email' => $user->email,
            'auth_role' => $user->role,
        ]);

        $request->session()->regenerate();

        if ($user->role === 'admin') {
            return redirect()->route('admin.dashboard')
                ->with('success', "Selamat datang, {$user->name} (Admin).");
        }

        return redirect()->route('pengaduan.index')
            ->with('success', "Selamat datang, {$user->name} (User).");
    }

    public function showRegister(Request $request)
    {
        if ($request->session()->get('auth_role') === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        if ($request->session()->get('auth_role') === 'user') {
            return redirect()->route('pengaduan.index');
        }

        return view('auth.register');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => 'user',
        ]);

        $request->session()->put([
            'auth_id' => $user->id,
            'auth_name' => $user->name,
            'auth_email' => $user->email,
            'auth_role' => $user->role,
        ]);

        $request->session()->regenerate();

        return redirect()->route('pengaduan.index')
            ->with('success', "Akun berhasil dibuat. Selamat datang, {$user->name}!");
    }

    public function logout(Request $request)
    {
        $request->session()->forget(['auth_id', 'auth_name', 'auth_email', 'auth_role']);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('success', 'Anda telah keluar.');
    }
}