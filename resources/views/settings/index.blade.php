@extends('layouts.app')

@section('title', 'Pengaturan')
@section('section', 'Pengaturan')

@section('content')
    <div class="page-heading">
        <div><p class="eyebrow">KONFIGURASI SISTEM</p><h1>Pengaturan</h1><p class="muted">Atur alarm otomatis dan waktu sekolah. Pilih suara di setiap jadwal.</p></div>
    </div>

    <a class="panel settings-account-link" href="{{ route('operators.index') }}">
        <span class="account-link-icon">♙</span>
        <span class="account-link-copy"><strong>Akun Operator</strong><small>Tambah atau ubah akun petugas yang dapat menjalankan bel.</small></span>
        <span class="account-link-arrow">→</span>
    </a>

    <div class="settings-grid">
        <section class="panel">
            <div class="panel-heading compact-heading"><div><p class="eyebrow">OPERASIONAL</p><h2>Pengaturan bel</h2></div></div>
            <form class="stack-form settings-form" method="POST" action="{{ route('settings.update') }}">
                @csrf
                @method('PUT')
                <label class="toggle-row">
                    <span><strong>Mode otomatis</strong><small>Bunyikan jadwal pada browser yang mengaktifkan alarm.</small></span>
                    <span class="toggle-control">
                        <input type="hidden" name="automatic_enabled" value="0">
                        <input type="checkbox" name="automatic_enabled" value="1" @checked(old('automatic_enabled', $settings->automatic_enabled))>
                        <span class="toggle-visual"></span>
                    </span>
                </label>
                <details class="advanced-settings">
                    <summary>Volume dan waktu sekolah</summary>
                    <div class="advanced-settings-fields">
                        <div class="form-grid">
                            <label><span>Volume (0–100)</span><input name="volume" type="number" min="0" max="100" value="{{ old('volume', $settings->volume) }}" required></label>
                            <label>
                                <span>Zona waktu sekolah</span>
                                <input name="timezone" type="text" value="{{ old('timezone', $settings->timezone) }}" placeholder="Asia/Jakarta" required>
                                <small class="field-hint">Contoh: Asia/Jakarta.</small>
                            </label>
                        </div>
                    </div>
                </details>
                <div class="form-actions"><button class="button button-primary" type="submit">Simpan pengaturan</button></div>
            </form>
        </section>

        <section class="panel sound-panel">
            <div class="panel-heading compact-heading"><div><p class="eyebrow">PUSTAKA AUDIO</p><h2>File suara bel</h2></div></div>
            <form class="upload-form" method="POST" action="{{ route('settings.sounds.store') }}" enctype="multipart/form-data">
                @csrf
                <label class="upload-control">
                    <span class="upload-icon">↑</span>
                    <span><strong>Unggah suara</strong><small>MP3, MP4/M4A, WAV, atau OGG · maks. 10 MB</small></span>
                    <input name="sound" type="file" accept=".mp3,.mpeg,.mpga,.mp4,.m4a,.wav,.ogg,.oga,audio/mpeg,audio/mp4,audio/wav,audio/ogg,video/mp4" required>
                </label>
                <button class="button button-secondary button-wide" type="submit">Unggah file</button>
            </form>

            <div class="sound-list">
                @forelse($soundFiles as $soundFile)
                    <div class="sound-item">
                        <span class="sound-file-icon">♫</span>
                        <span class="sound-name"><strong>{{ basename($soundFile) }}</strong><small>File audio</small></span>
                        <form method="POST" action="{{ route('settings.sounds.destroy', basename($soundFile)) }}" onsubmit="return confirm('Hapus file suara ini?')">
                            @csrf
                            @method('DELETE')
                            <button class="button button-quiet button-small" type="submit" aria-label="Hapus {{ basename($soundFile) }}">Hapus</button>
                        </form>
                    </div>
                @empty
                    <p class="empty-state">Belum ada file suara. Unggah file audio untuk mulai menggunakannya.</p>
                @endforelse
            </div>
        </section>
    </div>

    <details class="panel audio-note">
        <summary>Bagaimana alarm otomatis berbunyi?</summary>
        <p>Di halaman Dashboard, aktifkan alarm pada perangkat yang ingin dipakai. Browser tersebut harus tetap terbuka; pilih suara masing-masing jadwal pada menu Jadwal Bel. Muat ulang Dashboard setelah mengubah pengaturan atau jadwal.</p>
    </details>
@endsection
