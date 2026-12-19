@extends('layouts.admin')

@section('title', 'Tambah User')

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-title">Tambah User</h1>
            <p class="page-subtitle">Buat akun baru untuk admin, dosen, atau mahasiswa.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('admin.users.index') }}" class="btn btn-outline"><x-icon name="arrow-left" /> Kembali</a>
        </div>
    </div>

    <section class="panel" style="max-width:820px;">
        <div class="panel-body">
            <form method="POST" action="{{ route('admin.users.store') }}">
                @csrf
                @include('admin.users._form')
            </form>
        </div>
    </section>
@endsection
