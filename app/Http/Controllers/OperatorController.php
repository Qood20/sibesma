<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class OperatorController extends Controller
{
    public function index(): View
    {
        return view('operators.index', [
            'operators' => User::query()->where('role', 'operator')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('operators.create', ['operator' => new User]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        User::query()->create([
            ...$data,
            'password' => Hash::make($data['password']),
            'role' => 'operator',
        ]);

        return redirect()->route('operators.index')->with('success', 'Akun operator berhasil ditambahkan.');
    }

    public function edit(User $operator): View
    {
        abort_unless($operator->role === 'operator', 404);

        return view('operators.edit', compact('operator'));
    }

    public function update(Request $request, User $operator): RedirectResponse
    {
        abort_unless($operator->role === 'operator', 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$operator->id],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        } else {
            $data['password'] = Hash::make($data['password']);
        }

        $operator->update($data);

        return redirect()->route('operators.index')->with('success', 'Akun operator berhasil diperbarui.');
    }

    public function destroy(User $operator): RedirectResponse
    {
        abort_unless($operator->role === 'operator', 404);
        $operator->delete();

        return redirect()->route('operators.index')->with('success', 'Akun operator berhasil dihapus.');
    }
}
