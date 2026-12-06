<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class UserController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Users/Index', ['users' => User::orderBy('name')->paginate(20)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'email' => ['required', 'email', 'max:190', 'unique:users'], 'role' => ['required', Rule::in(['admin', 'auditor', 'engineer', 'manager'])], 'position' => ['nullable', 'string', 'max:120'], 'phone' => ['nullable', 'string', 'max:40'], 'password' => ['required', 'string', 'min:12']]);
        $data['password'] = Hash::make($data['password']);
        User::create($data);

        return to_route('users.index')->with('toast', ['type' => 'success', 'message' => 'Foydalanuvchi yaratildi.']);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'email' => ['required', 'email', 'max:190', Rule::unique('users')->ignore($user->id)], 'role' => ['required', Rule::in(['admin', 'auditor', 'engineer', 'manager'])], 'position' => ['nullable', 'string', 'max:120'], 'phone' => ['nullable', 'string', 'max:40'], 'is_active' => ['required', 'boolean'], 'password' => ['nullable', 'string', 'min:12']]);
        if ($user->is($request->user()) && ! $data['is_active']) {
            return back()->withErrors(['is_active' => 'O‘zingizning hisobingizni faolsizlantira olmaysiz.']);
        }
        if (empty($data['password'])) {
            unset($data['password']);
        } else {
            $data['password'] = Hash::make($data['password']);
        }
        $user->update($data);

        return to_route('users.index')->with('toast', ['type' => 'success', 'message' => 'Foydalanuvchi yangilandi.']);
    }
}
