<?php

return [
    'edition' => env('APP_EDITION', 'self-hosted'),
    'version' => '0.1.0',
    'geocoder_url' => env('GEOCODER_URL', 'https://nominatim.openstreetmap.org/search'),
    'geocoder_user_agent' => env('GEOCODER_USER_AGENT', 'TrackRide/0.1'),
    'geocoder_api_key' => env('GEOCODER_API_KEY'),
];
