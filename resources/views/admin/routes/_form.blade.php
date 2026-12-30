<label>{{ __('ui.dashboard.driver') }} *
    <select name="driver_id" required>
        <option value="">— select —</option>
        @foreach ($drivers as $driver)
            <option value="{{ $driver->id }}" @selected((string) old('driver_id', $route->driver_id ?? '') === (string) $driver->id)>{{ $driver->name }}</option>
        @endforeach
    </select>
</label>
<label>{{ __('ui.routes.title_label') }}
    <input name="title" value="{{ old('title', $route->title ?? '') }}">
</label>
<label>{{ __('ui.routes.service_date') }} *
    <input type="date" name="service_date" value="{{ old('service_date', isset($route) ? $route->service_date->toDateString() : now()->toDateString()) }}" required>
</label>
<label>{{ __('ui.routes.scheduled_start') }}
    <input type="datetime-local" name="scheduled_start_at" value="{{ old('scheduled_start_at', isset($route) && $route->scheduled_start_at ? $route->scheduled_start_at->format('Y-m-d\TH:i') : '') }}">
</label>
<label>{{ __('ui.common.notes') }}
    <textarea name="notes" rows="3">{{ old('notes', $route->notes ?? '') }}</textarea>
</label>
