<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Finding;
use App\Models\Scan;
use Illuminate\Http\Request;
use Inertia\Middleware;

final class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        $user = $request->user();
        $openStatuses = ['new', 'confirmed', 'in_progress', 'retest'];
        $criticalHighCount = $user ? Finding::whereIn('status', $openStatuses)->whereIn('severity', ['critical', 'high'])->count() : 0;
        $myOpenCount = $user && $user->role?->value === 'engineer' ? Finding::where('assignee_id', $user->id)->whereIn('status', $openStatuses)->count() : 0;
        $runningScan = $user && $user->role?->value !== 'engineer' ? Scan::whereIn('status', ['queued', 'running'])->latest('id')->first(['id', 'name', 'progress']) : null;
        $notifications = $user ? $user->notifications()->latest()->limit(6)->get()->map(fn ($notification): array => [
            'id' => $notification->id,
            'title' => $notification->data['title'] ?? 'NetAegis',
            'body' => $notification->data['body'] ?? '',
            'url' => $notification->data['url'] ?? '/dashboard',
            'read' => $notification->read_at !== null,
            'created_at' => $notification->created_at?->toISOString(),
        ]) : collect();

        return [
            ...parent::share($request),
            'auth' => ['user' => $user ? [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role?->value ?? 'auditor',
                'position' => $user->position ?? null,
                'initials' => collect(preg_split('/\s+/', trim($user->name)) ?: [])->map(fn (string $part): string => mb_substr($part, 0, 1))->take(2)->implode(''),
                'theme' => $user->theme ?? 'system',
            ] : null],
            'can' => [
                'assets' => ['view' => $user !== null, 'create' => in_array($user?->role?->value, ['admin', 'auditor'], true)],
                'topology' => ['view' => $user !== null],
                'audits' => ['view' => $user !== null, 'create' => in_array($user?->role?->value, ['admin', 'auditor'], true)],
                'scans' => ['create' => in_array($user?->role?->value, ['admin', 'auditor'], true), 'view' => in_array($user?->role?->value, ['admin', 'auditor', 'manager'], true)],
                'findings' => ['create' => in_array($user?->role?->value, ['admin', 'auditor'], true)],
                'reports' => ['view' => $user !== null, 'create' => in_array($user?->role?->value, ['admin', 'auditor', 'manager'], true)],
                'users' => ['manage' => $user?->role?->value === 'admin'],
                'settings' => ['manage' => $user?->role?->value === 'admin'],
            ],
            'flash' => ['toast' => fn (): ?array => session()->has('toast') ? session('toast') : null],
            'counts' => ['openCriticalHigh' => $criticalHighCount, 'myOpen' => $myOpenCount],
            'runningScan' => $runningScan,
            'notifications' => $notifications,
            'unreadNotifications' => $user?->unreadNotifications()->count() ?? 0,
            'demoMode' => (bool) config('netaegis.demo_mode', true),
            'appName' => config('app.name', 'NetAegis'),
        ];
    }
}
