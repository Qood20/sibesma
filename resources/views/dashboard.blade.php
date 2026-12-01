@extends('layouts.app')

@section('title', 'Dashboard')
@section('section', 'Dashboard')

@section('content')
    <div class="page-heading">
        <div>
            <p class="eyebrow">RINGKASAN OPERASIONAL</p>
            <h1>Selamat datang, {{ auth()->user()->name }}</h1>
            <p class="muted"><span data-clock data-timezone="{{ $settings->timezone }}">{{ $now->format('d/m/Y H:i:s') }}</span> · Waktu sekolah</p>
        </div>
        <div class="dashboard-heading-actions">
            <div class="status-pill {{ $settings->automatic_enabled ? 'status-on' : 'status-off' }}">
                <span class="status-dot"></span>
                Otomatis {{ $settings->automatic_enabled ? 'aktif' : 'nonaktif' }}
            </div>
            @if($settings->automatic_enabled)
                <div
                    class="auto-alarm-control"
                    data-auto-alarm
                    data-timezone="{{ $settings->timezone }}"
                    data-volume="{{ $settings->volume }}"
                    data-audio-url="{{ route('manual-bell.audio') }}"
                    data-history-url="{{ route('schedules.playback-history', ['schedule' => '__schedule__']) }}"
                >
                    <script type="application/json" data-auto-bell-schedules>@json($autoBellSchedules)</script>
                    <button class="button button-secondary" type="button" data-enable-auto-alarm @disabled($autoBellSchedules->isEmpty())>
                        Aktifkan alarm di perangkat ini
                    </button>
                    <p class="muted" data-auto-alarm-status aria-live="polite">
                        @if($autoBellSchedules->isEmpty())
                            Belum ada jadwal aktif.
                        @else
                            Aktifkan sekali. Biarkan Dashboard terbuka; di HP, jaga browser tetap di layar.
                        @endif
                    </p>
                </div>
            @endif
        </div>
    </div>

    <section class="summary-grid" aria-label="Ringkasan sistem">
        <article class="summary-card">
            <div class="summary-icon icon-blue">◷</div>
            <div><span class="summary-label">Jadwal hari ini</span><strong>{{ $todayScheduleCount }}</strong><small>jadwal aktif</small></div>
        </article>
        <article class="summary-card">
            <div class="summary-icon icon-mint">♫</div>
            <div><span class="summary-label">Perangkat pemutar</span><strong class="summary-status">Browser ini</strong><small>Mengikuti speaker atau headset perangkat</small></div>
        </article>
        <article class="summary-card next-card">
            <div class="summary-icon icon-amber">↗</div>
            <div>
                <span class="summary-label">Jadwal berikutnya</span>
                @if($nextSchedule)
                    <strong class="summary-status">{{ $nextSchedule['schedule']->name }}</strong>
                    <small>{{ $nextSchedule['occurs_at']->format('D, d M · H:i') }}</small>
                @else
                    <strong class="summary-status">Belum ada</strong>
                    <small>Tambahkan jadwal aktif</small>
                @endif
            </div>
        </article>
    </section>

    <section class="panel manual-panel" id="bel-manual">
        <div class="panel-heading">
            <div>
                <p class="eyebrow">KONTROL LANGSUNG</p>
                <h2>Bel manual</h2>
                <p class="muted">Putar suara melalui perangkat audio yang terhubung ke browser ini.</p>
            </div>
            <span class="manual-icon">♫</span>
        </div>
        <form
            class="manual-form"
            method="POST"
            action="{{ route('manual-bell.store') }}"
            data-manual-bell-form
            data-audio-url="{{ route('manual-bell.audio') }}"
            data-default-sound="{{ $manualDefaultSound }}"
            data-volume="{{ $settings->volume }}"
        >
            @csrf
            <input type="hidden" name="browser_status" value="">
            <label class="field-grow" for="manual-sound">
                <span>Pilih suara</span>
                <select id="manual-sound" name="sound" required @disabled($soundFiles === [])>
                    <option value="" disabled @selected($manualDefaultSound === null)>Pilih suara</option>
                    @foreach($soundFiles as $soundFile)
                        <option value="{{ $soundFile }}" @selected(old('sound', $manualDefaultSound) === $soundFile)>
                            {{ basename($soundFile) }}
                        </option>
                    @endforeach
                </select>
            </label>
            <button class="button button-bell" type="submit" @disabled($soundFiles === [])>▶&nbsp; Bunyikan bel</button>
        </form>
        <p class="inline-hint" data-manual-bell-status aria-live="polite"></p>
        @if($soundFiles === [])
            <p class="inline-hint">Unggah file suara di Pengaturan sebelum membunyikan bel.</p>
        @endif
    </section>

    <section class="panel history-panel">
        <div class="panel-heading compact-heading">
            <div>
                <p class="eyebrow">AKTIVITAS TERBARU</p>
                <h2>Riwayat bel</h2>
            </div>
            <span class="muted">10 aktivitas per halaman</span>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Waktu</th><th>Kegiatan</th><th>Operasi</th><th>Pengguna</th><th>Status</th></tr>
                </thead>
                <tbody>
                    @forelse($histories as $history)
                        <tr>
                            <td>{{ $history->created_at->timezone($settings->timezone)->format('d/m/Y H:i:s') }}</td>
                            <td>{{ $history->schedule?->name ?? ($history->sound ? basename($history->sound) : 'Bel manual') }}</td>
                            <td>{{ $history->operation === 'automatic' ? 'Otomatis' : 'Manual' }}</td>
                            <td>{{ $history->user?->name ?? 'Sistem' }}</td>
                            <td><span class="badge badge-{{ $history->status }}">{{ ucfirst($history->status) }}</span></td>
                        </tr>
                        @if($history->message)
                            <tr class="history-message"><td colspan="5">{{ $history->message }}</td></tr>
                        @endif
                    @empty
                        <tr><td class="empty-state" colspan="5">Belum ada aktivitas. Riwayat pemutaran akan muncul di sini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination-wrap">{{ $histories->links() }}</div>
    </section>
@endsection
