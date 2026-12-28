<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Route;
use App\Services\RouteImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RouteImportController extends Controller
{
    public function __construct(private readonly RouteImportService $routeImport) {}

    public function show(Request $request, Route $route): View
    {
        $this->authorize('update', $route);

        $raw = $this->ensureRawToken($request, $route);
        $token = $this->routeImport->tokenForRoute($route);
        $qrSvg = $this->routeImport->renderQrSvg($this->routeImport->qrPayload($raw));

        return view('admin.routes.import-qr', compact('route', 'token', 'qrSvg'));
    }

    public function download(Request $request, Route $route): StreamedResponse
    {
        $this->authorize('update', $route);

        $raw = $this->ensureRawToken($request, $route);
        $image = $this->routeImport->renderQrImage($this->routeImport->qrPayload($raw));

        return response()->streamDownload(
            function () use ($image): void {
                echo $image['data'];
            },
            'trackride-route-qr-'.$route->id.'.'.$image['extension'],
            ['Content-Type' => $image['mime']]
        );
    }

    public function email(Request $request, Route $route): RedirectResponse
    {
        $this->authorize('update', $route);

        $driver = $route->driver;
        if ($driver === null || empty($driver->email)) {
            return back()->withErrors([
                'driver_email' => 'Driver has no e-mail address on file. Add one to the driver record or deliver the QR via download instead.',
            ]);
        }

        $raw = $this->ensureRawToken($request, $route);

        try {
            $this->routeImport->sendByEmail($route, $raw);
        } catch (\Throwable $e) {
            return back()
                ->withErrors(['mail' => 'Sending the route QR e-mail failed: '.$e->getMessage()])
                ->with('import_warning', 'The QR token remains valid — use Download QR Code as a fallback.');
        }

        return back()->with('status', 'Route QR e-mail sent to '.$driver->email.'.');
    }

    public function revoke(Request $request, Route $route): RedirectResponse
    {
        $this->authorize('update', $route);

        $this->routeImport->revokeForRoute($route, 'manual');
        $request->session()->forget($this->sessionKey($route));

        return back()->with('status', 'Route QR token revoked.');
    }

    protected function ensureRawToken(Request $request, Route $route): string
    {
        $sessionRaw = $request->session()->get($this->sessionKey($route));
        $token = $this->routeImport->tokenForRoute($route);

        if (is_string($sessionRaw) && $token !== null && $token->isUsable()
            && hash_equals($token->token_hash, hash('sha256', $sessionRaw))) {
            return $sessionRaw;
        }

        $result = $this->routeImport->mint($route, $request->user());
        $request->session()->put($this->sessionKey($route), $result['raw']);

        return $result['raw'];
    }

    protected function sessionKey(Route $route): string
    {
        return 'route_import_raw_'.$route->id;
    }
}
