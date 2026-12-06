<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class LoginController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Auth/Login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            $this->logActivity($request, null, 'auth.login_failed', ['email' => $credentials['email']]);
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }
        if (! $request->user()->is_active) {
            $this->logActivity($request, $request->user(), 'auth.login_failed', ['reason' => 'inactive_account']);
            Auth::logout();
            throw ValidationException::withMessages(['email' => 'Hisob faolsizlantirilgan. Administratorga murojaat qiling.']);
        }
        $request->session()->regenerate();
        $request->user()->forceFill(['last_login_at' => now()])->save();
        $this->logActivity($request, $request->user(), 'auth.login', []);

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->logActivity($request, $request->user(), 'auth.logout', []);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login');
    }

    /** @param array<string, string> $properties */
    private function logActivity(Request $request, ?User $user, string $action, array $properties): void
    {
        ActivityLog::create([
            'user_id' => $user?->id,
            'action' => $action,
            'subject_type' => User::class,
            'subject_id' => $user?->id,
            'properties' => $properties,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);
    }
}
