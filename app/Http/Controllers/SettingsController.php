<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\ActivityLogger;
use App\Services\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class SettingsController extends Controller
{
    public function edit(SettingService $settings): Response
    {
        return Inertia::render('Settings/Index', ['settings' => [
            'org_name' => $settings->get('org_name', 'Tashkilot'),
            'allow_public_scan' => (bool) $settings->get('allow_public_scan', config('netaegis.allow_public_scan', false)),
            'sla_days' => $settings->get('sla_days', config('netaegis.sla_days')),
            'scan_mode' => $settings->get('scan_mode', config('netaegis.scan_driver', 'simulated')),
            'scan_concurrency' => (int) $settings->get('scan_concurrency', config('netaegis.scan_max_concurrency', 20)),
            'scan_timeout' => (float) $settings->get('scan_timeout', config('netaegis.scan_connect_timeout', 1.5)),
            'email_notifications' => (bool) $settings->get('email_notifications', false),
        ]]);
    }

    public function update(Request $request, SettingService $settings, ActivityLogger $activity): RedirectResponse
    {
        $data = $request->validate([
            'org_name' => ['required', 'string', 'max:160'], 'allow_public_scan' => ['required', 'boolean'],
            'sla_days.critical' => ['required', 'integer', 'between:1,30'], 'sla_days.high' => ['required', 'integer', 'between:1,60'],
            'sla_days.medium' => ['required', 'integer', 'between:1,180'], 'sla_days.low' => ['required', 'integer', 'between:1,365'],
            'scan_mode' => ['required', Rule::in(['simulated', 'real'])], 'scan_concurrency' => ['required', 'integer', 'between:1,64'],
            'scan_timeout' => ['required', 'numeric', 'between:0.5,5'], 'email_notifications' => ['required', 'boolean'],
        ]);
        foreach ($data as $key => $value) {
            $settings->put($key, $value);
        }
        config([
            'netaegis.allow_public_scan' => (bool) $data['allow_public_scan'], 'netaegis.sla_days' => $data['sla_days'],
            'netaegis.scan_driver' => $data['scan_mode'], 'netaegis.scan_max_concurrency' => (int) $data['scan_concurrency'],
            'netaegis.scan_connect_timeout' => (float) $data['scan_timeout'],
        ]);
        $activity->record($request, $request->user(), 'settings.updated', null, ['keys' => array_keys($data)]);

        return back()->with('toast', ['type' => 'success', 'message' => 'Sozlamalar saqlandi.']);
    }
}
