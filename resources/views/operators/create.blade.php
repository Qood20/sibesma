@extends('layouts.app')

@section('title', 'Tambah Operator')
@section('section', 'Pengguna / Tambah')

@section('content')
    <div class="page-heading">
        <div><p class="eyebrow">AKUN OPERATOR</p><h1>Tambah operator</h1><p class="muted">Buat akun dengan akses dashboard, jadwal, dan bel manual.</p></div>
        <a class="button button-quiet" href="{{ route('operators.index') }}">← Kembali</a>
    </div>
    @include('operators.form', ['action' => route('operators.store'), 'method' => 'POST'])
@endsection
