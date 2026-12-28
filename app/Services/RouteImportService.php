<?php

namespace App\Services;

use App\Mail\RouteQrMail;
use App\Models\DriverDevice;
use App\Models\Route;
use App\Models\RouteImportToken;
use App\Models\User;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Carbon\CarbonImmutable;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\HttpFoundation\Response;

class RouteImportService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly CompanyMailService $companyMail,
    ) {}

    public function generateRawToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    public function hash(string $rawToken): string
    {
        return hash('sha256', $rawToken);
    }

    /**
     * Mint (or rotate) the import token for a route. One token per route:
     * rotating replaces the hash, instantly invalidating previously shared QRs.
     *
     * @return array{token: RouteImportToken, raw: string}
     */
    public function mint(Route $route, ?User $createdBy = null): array
    {
        $raw = $this->generateRawToken();
        $existed = RouteImportToken::query()->where('route_id', $route->id)->exists();

        $token = RouteImportToken::updateOrCreate(
            ['route_id' => $route->id],
            [
                'company_id' => $route->company_id,
                'driver_id' => $route->driver_id,
                'token_hash' => $this->hash($raw),
                'expires_at' => $this->expiryFor($route),
                'used_at' => null,
                'used_by_device_id' => null,
                'revoked_at' => null,
                'created_by' => $createdBy?->id,
            ]
        );

        $this->audit->log($existed ? 'route.import_token_rotated' : 'route.import_token_created', $token, ['route_id' => $route->id], $route->company_id);

        return ['token' => $token, 'raw' => $raw];
    }

    public function tokenForRoute(Route $route): ?RouteImportToken
    {
        return RouteImportToken::query()->where('route_id', $route->id)->first();
    }

    public function revokeForRoute(Route $route, string $reason = 'manual'): void
    {
        $token = $this->tokenForRoute($route);

        if ($token !== null && $token->revoked_at === null) {
            $token->forceFill(['revoked_at' => now()])->save();
            $this->audit->log('route.import_token_revoked', $token, ['route_id' => $route->id, 'reason' => $reason], $route->company_id);
        }
    }

    /**
     * Exchange a scanned QR token for the route, from a paired device belonging
     * to the token's driver. The same device may re-exchange until expiry
     * (idempotent retry); any other device is rejected.
     */
    public function exchange(DriverDevice $device, string $rawToken): Route
    {
        return DB::transaction(function () use ($device, $rawToken) {
            $token = RouteImportToken::query()
                ->where('token_hash', $this->hash($rawToken))
                ->lockForUpdate()
                ->first();

            if ($token === null || ! $token->isUsable()) {
                throw new HttpResponseException(response()->json([
                    'error' => ['code' => 'invalid_route_import_token', 'message' => 'Route import token is invalid, expired or revoked.'],
                ], Response::HTTP_NOT_FOUND));
            }

            if ((int) $token->driver_id !== (int) $device->driver_id) {
                throw new HttpResponseException(response()->json([
                    'error' => ['code' => 'route_import_driver_mismatch', 'message' => 'This QR code is for another driver.'],
                ], Response::HTTP_FORBIDDEN));
            }

            if ($token->used_by_device_id !== null && (int) $token->used_by_device_id !== (int) $device->id) {
                throw new HttpResponseException(response()->json([
                    'error' => ['code' => 'route_import_token_already_used', 'message' => 'This QR code has already been used by another device. Generate a new one in the admin UI.'],
                ], Response::HTTP_FORBIDDEN));
            }

            $route = Route::query()->whereKey($token->route_id)->with('stops')->firstOrFail();

            if ((int) $route->driver_id !== (int) $token->driver_id) {
                throw new HttpResponseException(response()->json([
                    'error' => ['code' => 'invalid_route_import_token', 'message' => 'Route import token is invalid, expired or revoked.'],
                ], Response::HTTP_NOT_FOUND));
            }

            if ($token->used_at === null) {
                $token->forceFill([
                    'used_at' => now(),
                    'used_by_device_id' => $device->id,
                ])->save();
            }

            $this->audit->log('route.imported', $token, ['route_id' => $route->id], $route->company_id);

            return $route;
        });
    }

    public function qrPayload(string $rawToken): string
    {
        return json_encode([
            'type' => 'route-import',
            'server_url' => rtrim(config('app.url'), '/'),
            'token' => $rawToken,
        ], JSON_THROW_ON_ERROR);
    }

    public function renderQrSvg(string $payload): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle(320, 2), new SvgImageBackEnd));

        return $writer->writeString($payload, 'UTF-8', ErrorCorrectionLevel::M());
    }

    /**
     * Render the QR as PNG via GD (module-by-module from the Bacon matrix).
     * Falls back to SVG when GD is unavailable.
     *
     * @return array{data: string, extension: string, mime: string}
     */
    public function renderQrImage(string $payload): array
    {
        if (! extension_loaded('gd')) {
            return [
                'data' => $this->renderQrSvg($payload),
                'extension' => 'svg',
                'mime' => 'image/svg+xml',
            ];
        }

        $matrix = Encoder::encode($payload, ErrorCorrectionLevel::M(), 'UTF-8')->getMatrix();
        $module = 12;
        $quiet = 4;
        $width = $matrix->getWidth();
        $height = $matrix->getHeight();
        $sizeX = ($width + $quiet * 2) * $module;
        $sizeY = ($height + $quiet * 2) * $module;

        $image = imagecreatetruecolor($sizeX, $sizeY);
        $white = imagecolorallocate($image, 255, 255, 255);
        $black = imagecolorallocate($image, 0, 0, 0);
        imagefilledrectangle($image, 0, 0, $sizeX, $sizeY, $white);

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                if ($matrix->get($x, $y) === 1) {
                    $px = ($x + $quiet) * $module;
                    $py = ($y + $quiet) * $module;
                    imagefilledrectangle($image, $px, $py, $px + $module - 1, $py + $module - 1, $black);
                }
            }
        }

        ob_start();
        imagepng($image);
        $data = (string) ob_get_clean();
        imagedestroy($image);

        return ['data' => $data, 'extension' => 'png', 'mime' => 'image/png'];
    }

    public function sendByEmail(Route $route, string $rawToken): void
    {
        $driver = $route->driver;
        abort_if($driver === null || empty($driver->email), 422, 'Driver has no e-mail address on file.');

        $this->companyMail->applyForCompany($route->company);
        $image = $this->renderQrImage($this->qrPayload($rawToken));

        Mail::to($driver->email)->send(new RouteQrMail(
            companyName: (string) $route->company?->name,
            driverName: (string) $driver->name,
            serviceDate: $route->service_date->toDateString(),
            qrData: $image['data'],
            qrFilename: 'trackride-route-qr.'.$image['extension'],
            qrMime: $image['mime'],
        ));

        $this->audit->log('route.import_token_emailed', $this->tokenForRoute($route), ['route_id' => $route->id, 'driver_id' => $driver->id], $route->company_id);
    }

    protected function expiryFor(Route $route): CarbonImmutable
    {
        $timezone = $route->company?->timezone ?? config('app.timezone', 'UTC');
        $endOfDay = CarbonImmutable::parse($route->service_date->toDateString(), $timezone)->endOfDay();

        return CarbonImmutable::now()->addDay()->startOfSecond()->min($endOfDay);
    }
}
