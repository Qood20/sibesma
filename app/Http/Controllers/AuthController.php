<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (! User::query()->where('role', 'admin')->exists()) {
            return redirect()->route('setup');
        }

        return view('auth.login');
    }

    public function setup(): View|RedirectResponse
    {
        if (User::query()->where('role', 'admin')->exists()) {
            return redirect()->route('login');
        }

        return view('auth.setup');
    }

    public function storeAdmin(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $created = DB::transaction(function () use ($data): bool {
            Setting::query()->whereKey(1)->lockForUpdate()->firstOrFail();

            if (User::query()->where('role', 'admin')->exists()) {
                return false;
            }

            User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'role' => 'admin',
            ]);

            return true;
        }, attempts: 3);

        if (! $created) {
            return redirect()->route('login')->with('error', 'Akun Admin sudah terdaftar. Silakan masuk.');
        }

        return redirect()->route('login')->with('success', 'Akun Admin berhasil dibuat. Silakan masuk.');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'Email atau password tidak sesuai.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
