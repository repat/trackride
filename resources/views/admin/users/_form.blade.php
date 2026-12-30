<label>Name *
    <input name="name" value="{{ old('name', $user->name ?? '') }}" required>
</label>
<label>E-mail *
    <input type="email" name="email" value="{{ old('email', $user->email ?? '') }}" required>
</label>
<label>Role *
    <select name="role">
        @foreach (['admin', 'dispatcher'] as $role)
            <option value="{{ $role }}" @selected(old('role', $user->role->value ?? 'dispatcher') === $role)>{{ \App\Enums\UserRole::from($role)->label() }}</option>
        @endforeach
    </select>
</label>
<label>Status
    <select name="status">
        @foreach (['active', 'suspended'] as $status)
            <option value="{{ $status }}" @selected(old('status', $user->status ?? 'active') === $status)>{{ $status }}</option>
        @endforeach
    </select>
</label>
<label>Language
    <select name="locale">
        <option value="">— default —</option>
        @foreach (['de', 'en'] as $locale)
            <option value="{{ $locale }}" @selected(old('locale', $user->locale ?? '') === $locale)>{{ $locale }}</option>
        @endforeach
    </select>
</label>
<label>Password {{ isset($user) ? '(blank = keep current)' : '*' }}
    <input type="password" name="password" autocomplete="new-password">
</label>
<label>Confirm password
    <input type="password" name="password_confirmation" autocomplete="new-password">
</label>
