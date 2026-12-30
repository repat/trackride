<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><title>{{ __('ui.emails.route_qr_subject') }}</title></head>
<body style="font-family: sans-serif; color: #17202a;">
    <p>Hello {{ $driverName }},</p>
    <p><strong>{{ $companyName }}</strong> {{ __('ui.emails.route_qr_intro_prepared') }} <strong>{{ $serviceDate }}</strong>.</p>
    <p>{{ __('ui.emails.route_qr_intro_action') }}</p>
    <p>{{ __('ui.emails.route_qr_intro_valid') }}</p>
    <p>— TrackRide</p>
</body>
</html>
