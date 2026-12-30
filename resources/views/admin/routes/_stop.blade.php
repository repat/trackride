@php($isPending = $stop->status->value === 'pending')
<div class="card" data-stop-row data-stop-id="{{ $stop->id }}" @if ($isPending) data-pending-stop="1" @endif style="margin-bottom:.6rem">
    <strong>Stop {{ $stop->position }}: {{ $stop->customer_name }}</strong>
    <span class="badge">{{ $stop->status->label() }}</span>
    @if ($stop->geocode_status)
        <span class="badge">{{ $stop->geocode_status->label() }}</span>
    @endif
    <div class="muted">
        {{ $stop->address_line }}, {{ $stop->postal_code }} {{ $stop->city }} {{ $stop->country_code }}
        @if ($stop->customer_phone) · {{ $stop->customer_phone }} @endif
        · {{ $stop->service_duration_minutes }} min
        @if ($stop->latitude !== null) · {{ $stop->latitude }}, {{ $stop->longitude }} @endif
        @if ($stop->visibility_mode) · visibility: {{ $stop->visibility_mode->label() }} @endif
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
            <form method="POST" action="{{ route('stops.tracking.rotate', $stop) }}" onsubmit="return confirm('Rotate link? The old customer link stops working immediately.')">@csrf<button class="secondary small" type="submit">Rotate link</button></form>
            <form method="POST" action="{{ route('stops.tracking.revoke', $stop) }}" onsubmit="return confirm('Revoke this tracking link?')">@csrf @method('DELETE')<button class="danger small" type="submit">Revoke link</button></form>
        @else
            <form method="POST" action="{{ route('stops.tracking.store', $stop) }}">@csrf<button class="small" type="submit">Generate tracking link</button></form>
        @endif
    </div>

    <details class="stop-edit">
        <summary>Edit stop / place pin</summary>
        <form method="POST" action="{{ route('stops.update', $stop) }}" style="margin-top:.6rem">
            @csrf
            @method('PATCH')
            <div class="form-grid">
                <label>Customer name<input name="customer_name" value="{{ $stop->customer_name }}"></label>
                <label>Phone<input name="customer_phone" value="{{ $stop->customer_phone }}"></label>
                <label>Address<input name="address_line" value="{{ $stop->address_line }}"></label>
                <label>Postal code<input name="postal_code" value="{{ $stop->postal_code }}"></label>
                <label>City<input name="city" value="{{ $stop->city }}"></label>
                <label>Country
                    <select name="country_code">
                        @foreach (config('countries') as $code => $countryName)
                            <option value="{{ $code }}" @selected(old('country_code', $stop->country_code) === $code)>{{ $countryName }} ({{ $code }})</option>
                        @endforeach
                    </select>
                </label>
                <label>Latitude<input id="lat-{{ $stop->id }}" name="latitude" value="{{ $stop->latitude }}" inputmode="decimal"></label>
                <label>Longitude<input id="lng-{{ $stop->id }}" name="longitude" value="{{ $stop->longitude }}" inputmode="decimal"></label>
                <input type="hidden" id="geocode-status-{{ $stop->id }}" name="geocode_status" value="{{ $stop->geocode_status->value }}">
                <label>Service minutes<input type="number" name="service_duration_minutes" min="0" value="{{ $stop->service_duration_minutes }}"></label>
                <label>Buffer minutes<input type="number" name="buffer_minutes" min="0" value="{{ $stop->buffer_minutes }}"></label>
                <label>Visibility override
                    <select name="visibility_mode">
                        <option value="">inherit company</option>
                        @foreach (['private', 'queue', 'eta', 'live'] as $mode)
                            <option value="{{ $mode }}" @selected($stop->visibility_mode?->value === $mode)>{{ \App\Enums\VisibilityMode::from($mode)->label() }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Instructions<textarea name="instructions" rows="2">{{ $stop->instructions }}</textarea></label>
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
                <p class="muted">Click the map or drag the pin to set the exact location (fallback if address search fails).</p>
            @endif

            <div class="actions"><button type="submit">Save stop</button></div>
        </form>

        @if ($route->company->settings?->geocoding_enabled)
            <form method="POST" action="{{ route('stops.geocode', $stop) }}" class="actions">
                @csrf
                <button class="secondary" type="submit">Find coordinates from address</button>
                <span class="muted">Sends the address to the configured geocoder; result is cached.</span>
            </form>
        @endif

        @if ($isPending)
            <form method="POST" action="{{ route('stops.destroy', $stop) }}" class="actions" onsubmit="return confirm('Delete this pending stop?')">
                @csrf @method('DELETE')
                <button class="danger small" type="submit">Delete stop</button>
            </form>
        @endif
    </details>
</div>
