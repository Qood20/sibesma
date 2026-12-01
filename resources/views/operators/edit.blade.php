@extends('layouts.app')

@section('title', 'Ubah Operator')
@section('section', 'Pengguna / Ubah')

@section('content')
    <div class="page-heading">
        <div><p class="eyebrow">AKUN OPERATOR</p><h1>Ubah operator</h1><p class="muted">Biarkan password kosong jika tidak ingin menggantinya.</p></div>
        <a class="button button-quiet" href="{{ route('operators.index') }}">← Kembali</a>
    </div>
    @include('operators.form', ['action' => route('operators.update', $operator), 'method' => 'PUT'])
@endsection
