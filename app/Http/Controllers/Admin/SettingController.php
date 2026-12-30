<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSettingsRequest;
use App\Models\CompanySetting;
use App\Services\AuditLogger;
use App\Services\CompanyMailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly CompanyMailService $mailService,
    ) {}

    public function index(): View
    {
        $settings = $this->settings();
        $this->authorize('view', $settings);

        return view('admin.settings.index', compact('settings'));
    }

    public function update(StoreSettingsRequest $request): RedirectResponse
    {
        $settings = $this->settings();
        $this->authorize('update', $settings);

        $data = $request->validated();

        foreach (['live_location_enabled', 'show_driver_name', 'location_history_enabled', 'geocoding_enabled', 'mail_enabled'] as $boolean) {
            $data[$boolean] = $request->boolean($boolean);
        }

        if (empty($data['mail_password'])) {
            unset($data['mail_password']);
        }

        if (! empty($data['mail_host'])) {
            $this->mailService->assertHostAllowed($data['mail_host']);
        }

        $settings->update($data);
        $this->audit->log('settings.updated', $settings, ['fields' => array_keys($data)], $settings->company_id);

        return redirect()->route('settings.index')->with('status', __('ui.flash.settings_saved'));
    }

    public function testMail(Request $request): RedirectResponse
    {
        $settings = $this->settings();
        $this->authorize('update', $settings);

        $request->validate(['recipient' => ['required', 'email']]);

        try {
            $this->mailService->sendTestEmail($request->user()->company, $request->string('recipient')->toString());
        } catch (\Throwable $e) {
            return back()->withErrors(['mail' => 'Test email failed: '.$e->getMessage()]);
        }

        return back()->with('status', __('ui.flash.test_email_sent'));
    }

    protected function settings(): CompanySetting
    {
        return CompanySetting::query()
            ->firstOrCreate(['company_id' => request()->user()->company_id]);
    }
}
