@extends('layouts.app')

@section('title', 'Pengguna')
@section('section', 'Pengguna')

@section('content')
    <div class="page-heading">
        <div><p class="eyebrow">AKSES SISTEM</p><h1>Pengguna</h1><p class="muted">Kelola akun Operator yang dapat mengoperasikan bel.</p></div>
        <a class="button button-primary" href="{{ route('operators.create') }}">＋ Tambah operator</a>
    </div>
    <section class="panel">
        <div class="table-wrap">
            <table>
                <thead><tr><th>Nama</th><th>Email</th><th>Dibuat</th><th>Aksi</th></tr></thead>
                <tbody>
                    @forelse($operators as $operator)
                        <tr>
                            <td><strong>{{ $operator->name }}</strong></td>
                            <td>{{ $operator->email }}</td>
                            <td>{{ $operator->created_at->format('d/m/Y') }}</td>
                            <td>
                                <div class="action-row">
                                    <a class="button button-quiet button-small" href="{{ route('operators.edit', $operator) }}">Ubah</a>
                                    <form method="POST" action="{{ route('operators.destroy', $operator) }}" onsubmit="return confirm('Hapus akun operator ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="button button-danger button-small" type="submit">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td class="empty-state" colspan="4">Belum ada akun operator.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
