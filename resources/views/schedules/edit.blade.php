@extends('layouts.app')

@section('title', 'Ubah Jadwal')
@section('section', 'Jadwal Bel / Ubah')

@section('content')
    <div class="page-heading">
        <div><p class="eyebrow">JADWAL BEL</p><h1>Ubah jadwal</h1><p class="muted">Perbarui informasi atau status jadwal bel.</p></div>
        <a class="button button-quiet" href="{{ route('schedules.index') }}">← Kembali</a>
    </div>
    @include('schedules.form', ['action' => route('schedules.update', $schedule), 'method' => 'PUT'])
@endsection
