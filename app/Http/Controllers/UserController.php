<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class UserController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Users/Index', [
            'users' => User::query()->select(['id', 'name', 'email', 'role', 'position', 'phone', 'is_active', 'last_login_at'])->orderBy('name')->paginate(20),
            'currentUserId' => (int) $request->user()->id,
        ]);
    }

    public function store(Request $request, ActivityLogger $activity): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'email' => ['required', 'email', 'max:190', 'unique:users'], 'role' => ['required', Rule::in(['admin', 'auditor', 'engineer', 'manager'])], 'position' => ['nullable', 'string', 'max:120'], 'phone' => ['nullable', 'string', 'max:40'], 'password' => ['required', 'string', 'min:12']]);
        $data['password'] = Hash::make($data['password']);
        $created = User::create($data);
        $activity->record($request, $request->user(), 'user.created', $created, ['role' => $created->role->value]);

        return to_route('users.index')->with('toast', ['type' => 'success', 'message' => 'Foydalanuvchi yaratildi.']);
    }

    public function update(Request $request, User $user, ActivityLogger $activity): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'email' => ['required', 'email', 'max:190', Rule::unique('users')->ignore($user->id)], 'role' => ['required', Rule::in(['admin', 'auditor', 'engineer', 'manager'])], 'position' => ['nullable', 'string', 'max:120'], 'phone' => ['nullable', 'string', 'max:40'], 'is_active' => ['required', 'boolean'], 'password' => ['nullable', 'string', 'min:12']]);
        if ($user->is($request->user()) && ! $data['is_active']) {
            return back()->withErrors(['is_active' => 'O‘zingizning hisobingizni faolsizlantira olmaysiz.']);
        }
        if ($user->is($request->user()) && $data['role'] !== $user->role->value) {
            return back()->withErrors(['role' => 'O‘zingizning rolingizni o‘zgartira olmaysiz.']);
        }
        if (empty($data['password'])) {
            unset($data['password']);
        } else {
            $data['password'] = Hash::make($data['password']);
        }
        $user->update($data);
        $activity->record($request, $request->user(), 'user.updated', $user, ['changed' => array_keys($user->getChanges())]);

        return to_route('users.index')->with('toast', ['type' => 'success', 'message' => 'Foydalanuvchi yangilandi.']);
    }

    public function status(Request $request, User $user, ActivityLogger $activity): RedirectResponse
    {
        $data = $request->validate(['is_active' => ['required', 'boolean']]);
        if ($user->is($request->user()) && ! $data['is_active']) {
            return back()->withErrors(['is_active' => 'O‘zingizning hisobingizni faolsizlantira olmaysiz.']);
        }

        $user->update($data);
        $activity->record($request, $request->user(), 'user.status_changed', $user, ['is_active' => $user->is_active]);

        return back()->with('toast', ['type' => 'success', 'message' => $user->is_active ? 'Hisob faollashtirildi.' : 'Hisob faolsizlantirildi.']);
    }

    public function destroy(Request $request, User $user, ActivityLogger $activity): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => 'O‘zingizning hisobingizni o‘chira olmaysiz.']);
        }

        DB::transaction(function () use ($request, $user, $activity): void {
            $activity->record($request, $request->user(), 'user.deleted', $user, ['email' => $user->email]);
            $user->delete();
        });

        return to_route('users.index')->with('toast', ['type' => 'success', 'message' => 'Foydalanuvchi o‘chirildi.']);
    }
}
