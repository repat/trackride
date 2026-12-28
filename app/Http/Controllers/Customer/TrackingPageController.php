<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Services\TrackingTokenService;
use Illuminate\View\View;

class TrackingPageController extends Controller
{
    public function __construct(private readonly TrackingTokenService $trackingTokens) {}

    public function show(string $token): View
    {
        $link = $this->trackingTokens->resolve($token);
        $valid = $link !== null && ! $link->stop->route->company?->isSuspended();

        if (! $valid) {
            return view('customer.expired');
        }

        $company = $link->stop->route->company;
        $settings = $company->settings;

        return view('customer.tracking', [
            'token' => $token,
            'companyName' => $company->name,
            'contactPhone' => $settings?->contact_phone,
            'contactUrl' => $settings?->contact_url,
            'mapTileUrl' => $settings?->map_tile_url,
        ]);
    }
}
