<label>{{ __('ui.common.name') }} *
    <input name="name" value="{{ old('name', $driver->name ?? '') }}" required>
</label>
<label>{{ __('ui.common.phone') }}
    <input name="phone" value="{{ old('phone', $driver->phone ?? '') }}">
</label>
<label>{{ __('ui.auth.email') }}
    <input type="email" name="email" value="{{ old('email', $driver->email ?? '') }}">
</label>
<label>{{ __('ui.dashboard.status') }}
    <select name="status">
        @foreach (['active', 'inactive', 'suspended'] as $status)
            <option value="{{ $status }}" @selected(old('status', $driver->status ?? 'active') === $status)>{{ $status }}</option>
        @endforeach
    </select>
</label>
<label>{{ __('ui.drivers.linked_user') }}
    <select name="user_id">
        <option value="">{{ __('ui.drivers.none_option') }}</option>
        @foreach ($users ?? [] as $user)
            <option value="{{ $user->id }}" @selected((string) old('user_id', $driver->user_id ?? '') === (string) $user->id)>{{ $user->name }} ({{ $user->email }})</option>
        @endforeach
    </select>
</label>
<label>{{ __('ui.common.notes') }}
    <textarea name="notes" rows="3">{{ old('notes', $driver->notes ?? '') }}</textarea>
</label>
