<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class ProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        return Inertia::render('Profile/Edit', ['user' => $request->user()->only(['id', 'name', 'email', 'position', 'phone', 'theme'])]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'], 'position' => ['nullable', 'string', 'max:120'], 'phone' => ['nullable', 'string', 'max:40'],
            'current_password' => [Rule::requiredIf($request->filled('password')), 'current_password'], 'password' => ['nullable', 'string', 'min:12', 'confirmed'],
        ]);
        if (empty($data['password'])) {
            unset($data['password']);
        }
        unset($data['current_password']);
        $request->user()->update($data);

        return back()->with('toast', ['type' => 'success', 'message' => 'Profil yangilandi.']);
    }

    public function theme(Request $request): RedirectResponse
    {
        $data = $request->validate(['theme' => ['required', Rule::in(['light', 'dark', 'system'])]]);
        $request->user()->update(['theme' => $data['theme']]);

        return back();
    }
}
