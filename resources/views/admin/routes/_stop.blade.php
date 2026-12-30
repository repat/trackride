@php($isPending = $stop->status->value === 'pending')
<div class="card" data-stop-row data-stop-id="{{ $stop->id }}" @if ($isPending) data-pending-stop="1" @endif style="margin-bottom:.6rem">
    <strong>{{ __('ui.stops.stop_label') }} {{ $stop->position }}: {{ $stop->customer_name }}</strong>
    <span class="badge">{{ $stop->status->label() }}</span>
    @if ($stop->geocode_status)
        <span class="badge">{{ $stop->geocode_status->label() }}</span>
    @endif
    <div class="muted">
        {{ $stop->address_line }}, {{ $stop->postal_code }} {{ $stop->city }} {{ $stop->country_code }}
        @if ($stop->customer_phone) · {{ $stop->customer_phone }} @endif
        · {{ $stop->service_duration_minutes }} min
        @if ($stop->latitude !== null) · {{ $stop->latitude }}, {{ $stop->longitude }} @endif
        @if ($stop->visibility_mode) · {{ __('ui.stops.visibility_prefix') }}: {{ $stop->visibility_mode->label() }} @endif
    </div>
    @if ($stop->instructions)<div>{{ $stop->instructions }}</div>@endif
    @if ($stop->arrived_at)<div class="muted">Arrived {{ $stop->arrived_at->format('H:i') }}</div>@endif
    @if ($stop->completed_at)<div class="muted">Completed {{ $stop->completed_at->format('H:i') }}</div>@endif

    @if ($isPending)
        <div class="actions">
            <button type="button" class="secondary small" data-move="up">↑</button>
            <button type="button" class="secondary small" data-move="down">↓</button>
        </div>
    @endif

    <div class="actions">
        @if ($stop->trackingLink && $stop->trackingLink->revoked_at === null)
            <span class="muted">Tracking link active @if ($stop->trackingLink->expires_at) (until {{ $stop->trackingLink->expires_at->format('d.m. H:i') }}) @endif</span>
            <form method="POST" action="{{ route('stops.tracking.rotate', $stop) }}" onsubmit="return confirm('Rotate link? The old customer link stops working immediately.')">@csrf<button class="secondary small" type="submit">{{ __('ui.stops.rotate_link') }}</button></form>
            <form method="POST" action="{{ route('stops.tracking.revoke', $stop) }}" onsubmit="return confirm('Revoke this tracking link?')">@csrf @method('DELETE')<button class="danger small" type="submit">{{ __('ui.stops.revoke_link') }}</button></form>
        @else
            <form method="POST" action="{{ route('stops.tracking.store', $stop) }}">@csrf<button class="small" type="submit">{{ __('ui.stops.generate_link') }}</button></form>
        @endif
    </div>

    <details class="stop-edit">
        <summary>{{ __('ui.stops.edit_place_pin') }}</summary>
        <form method="POST" action="{{ route('stops.update', $stop) }}" style="margin-top:.6rem">
            @csrf
            @method('PATCH')
            <div class="form-grid">
                <label>{{ __('ui.stops.customer_name') }}<input name="customer_name" value="{{ $stop->customer_name }}"></label>
                <label>{{ __('ui.common.phone') }}<input name="customer_phone" value="{{ $stop->customer_phone }}"></label>
                <label>{{ __('ui.stops.address') }}<input name="address_line" value="{{ $stop->address_line }}"></label>
                <label>{{ __('ui.stops.postal_code') }}<input name="postal_code" value="{{ $stop->postal_code }}"></label>
                <label>{{ __('ui.stops.city') }}<input name="city" value="{{ $stop->city }}"></label>
                <label>{{ __('ui.stops.country') }}
                    <select name="country_code">
                        @foreach (config('countries') as $code => $countryName)
                            <option value="{{ $code }}" @selected(old('country_code', $stop->country_code) === $code)>{{ $countryName }} ({{ $code }})</option>
                        @endforeach
                    </select>
                </label>
                <label>{{ __('ui.stops.latitude') }}<input id="lat-{{ $stop->id }}" name="latitude" value="{{ $stop->latitude }}" inputmode="decimal"></label>
                <label>{{ __('ui.stops.longitude') }}<input id="lng-{{ $stop->id }}" name="longitude" value="{{ $stop->longitude }}" inputmode="decimal"></label>
                <input type="hidden" id="geocode-status-{{ $stop->id }}" name="geocode_status" value="{{ $stop->geocode_status->value }}">
                <label>{{ __('ui.stops.service_minutes') }}<input type="number" name="service_duration_minutes" min="0" value="{{ $stop->service_duration_minutes }}"></label>
                <label>{{ __('ui.stops.buffer_minutes') }}<input type="number" name="buffer_minutes" min="0" value="{{ $stop->buffer_minutes }}"></label>
                <label>{{ __('ui.stops.visibility_override') }}
                    <select name="visibility_mode">
                        <option value="">{{ __('ui.stops.inherit_company') }}</option>
                        @foreach (['private', 'queue', 'eta', 'live'] as $mode)
                            <option value="{{ $mode }}" @selected($stop->visibility_mode?->value === $mode)>{{ \App\Enums\VisibilityMode::from($mode)->label() }}</option>
                        @endforeach
                    </select>
                </label>
                <label>{{ __('ui.stops.instructions') }}<textarea name="instructions" rows="2">{{ $stop->instructions }}</textarea></label>
            </div>

            @if ($route->company->settings?->map_tile_url)
                <div class="stop-map"
                     data-stop-map
                     data-tile-url="{{ $route->company->settings->map_tile_url }}"
                     data-lat="{{ $stop->latitude }}"
                     data-lng="{{ $stop->longitude }}"
                     data-lat-input="lat-{{ $stop->id }}"
                     data-lng-input="lng-{{ $stop->id }}"
                     data-status-input="geocode-status-{{ $stop->id }}"></div>
                <p class="muted">{{ __('ui.stops.pin_help') }}</p>
            @endif

            <div class="actions"><button type="submit">{{ __('ui.stops.save_stop') }}</button></div>
        </form>

        @if ($route->company->settings?->geocoding_enabled)
            <form method="POST" action="{{ route('stops.geocode', $stop) }}" class="actions">
                @csrf
                <button class="secondary" type="submit">{{ __('ui.stops.find_coordinates') }}</button>
                <span class="muted">{{ __('ui.stops.geocode_note') }}</span>
            </form>
        @endif

        @if ($isPending)
            <form method="POST" action="{{ route('stops.destroy', $stop) }}" class="actions" onsubmit="return confirm('Delete this pending stop?')">
                @csrf @method('DELETE')
                <button class="danger small" type="submit">{{ __('ui.stops.delete_stop') }}</button>
            </form>
        @endif
    </details>
</div>
