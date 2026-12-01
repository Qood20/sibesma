<form class="panel stack-form form-panel narrow-form" method="POST" action="{{ $action }}">
    @csrf
    @if($method !== 'POST')
        @method($method)
    @endif
    <label>
        <span>Nama</span>
        <input name="name" type="text" value="{{ old('name', $operator->name) }}" maxlength="255" required>
    </label>
    <label>
        <span>Email</span>
        <input name="email" type="email" value="{{ old('email', $operator->email) }}" autocomplete="email" required>
    </label>
    <label>
        <span>Password {{ $method === 'POST' ? '' : '(opsional)' }}</span>
        <input name="password" type="password" autocomplete="new-password" {{ $method === 'POST' ? 'required' : '' }}>
    </label>
    <label>
        <span>Konfirmasi password</span>
        <input name="password_confirmation" type="password" autocomplete="new-password" {{ $method === 'POST' ? 'required' : '' }}>
    </label>
    <div class="form-actions">
        <a class="button button-quiet" href="{{ route('operators.index') }}">Batal</a>
        <button class="button button-primary" type="submit">Simpan operator</button>
    </div>
</form>
