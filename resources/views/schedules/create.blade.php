@extends('layouts.app')

@section('title', 'Tambah Jadwal')
@section('section', 'Jadwal Bel / Tambah')

@section('content')
    <div class="page-heading">
        <div><p class="eyebrow">JADWAL BEL</p><h1>Tambah jadwal</h1><p class="muted">Tentukan waktu, hari, dan suara untuk kegiatan sekolah.</p></div>
        <a class="button button-quiet" href="{{ route('schedules.index') }}">← Kembali</a>
    </div>
    @include('schedules.form', ['action' => route('schedules.store'), 'method' => 'POST'])
@endsection
