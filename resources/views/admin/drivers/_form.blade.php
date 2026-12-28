<label>Name *
    <input name="name" value="{{ old('name', $driver->name ?? '') }}" required>
</label>
<label>Phone
    <input name="phone" value="{{ old('phone', $driver->phone ?? '') }}">
</label>
<label>E-mail
    <input type="email" name="email" value="{{ old('email', $driver->email ?? '') }}">
</label>
<label>Status
    <select name="status">
        @foreach (['active', 'inactive', 'suspended'] as $status)
            <option value="{{ $status }}" @selected(old('status', $driver->status ?? 'active') === $status)>{{ $status }}</option>
        @endforeach
    </select>
</label>
<label>Linked login user (optional, for drivers who also dispatch)
    <select name="user_id">
        <option value="">— none —</option>
        @foreach ($users ?? [] as $user)
            <option value="{{ $user->id }}" @selected((string) old('user_id', $driver->user_id ?? '') === (string) $user->id)>{{ $user->name }} ({{ $user->email }})</option>
        @endforeach
    </select>
</label>
<label>Notes
    <textarea name="notes" rows="3">{{ old('notes', $driver->notes ?? '') }}</textarea>
</label>
