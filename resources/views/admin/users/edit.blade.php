@extends('layouts.admin')

@section('title', 'Ubah User')

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-title">Ubah User</h1>
            <p class="page-subtitle">{{ $user->name }} &middot; {{ $user->email }}</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('admin.users.index') }}" class="btn btn-outline"><x-icon name="arrow-left" /> Kembali</a>
        </div>
    </div>

    <section class="panel" style="max-width:820px;">
        <div class="panel-body">
            <form method="POST" action="{{ route('admin.users.update', $user) }}">
                @csrf
                @method('PUT')
                @include('admin.users._form')
            </form>
        </div>
    </section>
@endsection
