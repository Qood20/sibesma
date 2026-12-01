@extends('layouts.app')

@section('title', 'Jadwal Bel')
@section('section', 'Jadwal Bel')

@section('content')
    <div class="page-heading">
        <div>
            <p class="eyebrow">PENGELOLAAN WAKTU</p>
            <h1>Jadwal bel</h1>
            <p class="muted">Atur kegiatan sekolah yang dijalankan secara otomatis.</p>
        </div>
        @if(auth()->user()->isAdmin())
            <a class="button button-primary" href="{{ route('schedules.create') }}">＋ Tambah jadwal</a>
        @endif
    </div>

    <section class="panel">
        <div class="table-wrap">
            <table>
                <thead>                <tr><th>Kegiatan</th><th>Waktu</th><th>Hari</th><th>Suara</th><th>Status</th>@if(auth()->user()->isAdmin())<th>Aksi</th>@endif</tr></thead>
                <tbody>
                    @forelse($schedules as $schedule)
                        <tr>
                            <td><strong>{{ $schedule->name }}</strong></td>
                            <td class="time-cell">{{ substr($schedule->time, 0, 5) }}</td>
                            <td>{{ collect($schedule->days)->map(fn ($day) => $dayNames[(int) $day] ?? '')->filter()->join(', ') }}</td>
                            <td>
                                @if($schedule->sound)
                                    {{ basename($schedule->sound) }}
                                @elseif($defaultSound)
                                    {{ basename($defaultSound) }} <small>(jadwal lama)</small>
                                @else
                                    Belum dipilih
                                @endif
                            </td>
                            <td><span class="badge {{ $schedule->is_active ? 'badge-success' : 'badge-muted' }}">{{ $schedule->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                            @if(auth()->user()->isAdmin())
                                <td>
                                    <div class="action-row">
                                        <a class="button button-quiet button-small" href="{{ route('schedules.edit', $schedule) }}">Ubah</a>
                                        <form method="POST" action="{{ route('schedules.destroy', $schedule) }}" onsubmit="return confirm('Hapus jadwal ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="button button-danger button-small" type="submit">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td class="empty-state" colspan="{{ auth()->user()->isAdmin() ? 6 : 5 }}">Belum ada jadwal bel.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
