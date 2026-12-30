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
            'trackingTranslations' => [
                'scheduled' => __('ui.customer.js_scheduled'),
                'waiting' => __('ui.customer.js_waiting'),
                'en_route' => __('ui.customer.js_en_route'),
                'arrived' => __('ui.customer.js_arrived'),
                'completed' => __('ui.customer.js_completed'),
                'skipped' => __('ui.customer.js_skipped'),
                'cancelled' => __('ui.customer.js_cancelled'),
                'expired' => __('ui.customer.js_expired'),
                'you_are_next' => __('ui.customer.js_you_are_next'),
                'before_one' => __('ui.customer.js_before_one'),
                'before_many' => __('ui.customer.js_before_many'),
                'eta_prefix' => __('ui.customer.js_eta_prefix'),
                'last_updated' => __('ui.customer.js_last_updated'),
            ],
            'companyName' => $company->name,
            'contactPhone' => $settings?->contact_phone,
            'contactUrl' => $settings?->contact_url,
            'mapTileUrl' => $settings?->map_tile_url,
        ]);
    }
}
