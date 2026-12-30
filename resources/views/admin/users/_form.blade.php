<label>{{ __('ui.common.name') }} *
    <input name="name" value="{{ old('name', $user->name ?? '') }}" required>
</label>
<label>{{ __('ui.auth.email') }} *
    <input type="email" name="email" value="{{ old('email', $user->email ?? '') }}" required>
</label>
<label>{{ __('ui.users.role') }} *
    <select name="role">
        @foreach (['admin', 'dispatcher'] as $role)
            <option value="{{ $role }}" @selected(old('role', $user->role->value ?? 'dispatcher') === $role)>{{ \App\Enums\UserRole::from($role)->label() }}</option>
        @endforeach
    </select>
</label>
<label>{{ __('ui.dashboard.status') }}
    <select name="status">
        @foreach (['active', 'suspended'] as $status)
            <option value="{{ $status }}" @selected(old('status', $user->status ?? 'active') === $status)>{{ $status }}</option>
        @endforeach
    </select>
</label>
<label>{{ __('ui.users.language') }}
    <select name="locale">
        <option value="">{{ __('ui.users.default_option') }}</option>
        @foreach (['de', 'en'] as $locale)
            <option value="{{ $locale }}" @selected(old('locale', $user->locale ?? '') === $locale)>{{ $locale }}</option>
        @endforeach
    </select>
</label>
<label>{{ __('ui.auth.password') }} {{ isset($user) ? '(' . __('ui.users.password_keep_hint') . ')' : '*' }}
    <input type="password" name="password" autocomplete="new-password">
</label>
<label>{{ __('ui.users.confirm_password') }}
    <input type="password" name="password_confirmation" autocomplete="new-password">
</label>
