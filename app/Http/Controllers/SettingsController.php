<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class SettingsController extends Controller
{
    public function edit(): Response
    {
        $values = Setting::query()->get()->mapWithKeys(fn (Setting $setting) => [$setting->key => $setting->value]);

        return Inertia::render('Settings/Index', ['settings' => [
            'org_name' => $values->get('org_name', 'Tashkilot'), 'allow_public_scan' => (bool) $values->get('allow_public_scan', false),
            'sla_days' => $values->get('sla_days', config('netaegis.sla_days')),
        ]]);
    }

    public function update(Request $request, SettingService $settings): RedirectResponse
    {
        $data = $request->validate([
            'org_name' => ['required', 'string', 'max:160'], 'allow_public_scan' => ['required', 'boolean'],
            'sla_days.critical' => ['required', 'integer', 'between:1,30'], 'sla_days.high' => ['required', 'integer', 'between:1,60'],
            'sla_days.medium' => ['required', 'integer', 'between:1,180'], 'sla_days.low' => ['required', 'integer', 'between:1,365'],
        ]);
        foreach ($data as $key => $value) {
            $settings->put($key, $value);
        }
        config(['netaegis.allow_public_scan' => (bool) $data['allow_public_scan'], 'netaegis.sla_days' => $data['sla_days']]);

        return back()->with('toast', ['type' => 'success', 'message' => 'Sozlamalar saqlandi.']);
    }
}
