<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Driver;
use App\Models\DriverDevice;
use App\Services\PairingService;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DevicePairingController extends Controller
{
    public function __construct(private readonly PairingService $pairing) {}

    public function store(Request $request, Driver $driver): View
    {
        $this->authorize('pair', [DriverDevice::class, $driver]);

        $raw = $this->pairing->createPairingToken($driver, $request->user());
        $payload = $this->pairing->pairingQrPayload($raw);
        $qrSvg = $this->qrSvg($payload);

        return view('admin.drivers.pairing', compact('driver', 'qrSvg'));
    }

    public function revoke(Request $request, DriverDevice $device): RedirectResponse
    {
        $this->authorize('revoke', $device);
        $this->pairing->revokeDevice($device);

        return back()->with('status', __('ui.flash.device_revoked'));
    }

    protected function qrSvg(string $payload): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle(320, 2), new SvgImageBackEnd));

        return $writer->writeString($payload, 'UTF-8', ErrorCorrectionLevel::M());
    }
}
