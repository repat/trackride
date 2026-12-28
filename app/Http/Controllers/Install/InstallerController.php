<?php

namespace App\Http\Controllers\Install;

use App\Http\Controllers\Controller;
use App\Http\Requests\InstallRequest;
use App\Services\InstallerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class InstallerController extends Controller
{
    public function __construct(private readonly InstallerService $installer) {}

    public function index(): View
    {
        return view('install.index', [
            'checks' => $this->installer->hostChecks(),
        ]);
    }

    public function store(InstallRequest $request): RedirectResponse
    {
        try {
            $this->installer->install($request->validated());
        } catch (\RuntimeException $e) {
            return back()
                ->withErrors(['db' => $e->getMessage()])
                ->withInput($request->except(['admin_password', 'admin_password_confirmation', 'db_password']));
        }

        return redirect()->route('login')->with('status', 'TrackRide is installed. Sign in with your administrator account.');
    }
}
