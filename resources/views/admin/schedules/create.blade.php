@extends('layouts.admin')

@section('title', 'Tambah Jadwal')

@section('content')
<div class="page-header">
    <h1>Tambah Jadwal Dosen</h1>
</div>

<div class="card">
    <form method="POST" action="{{ route('admin.schedules.store') }}">
        @csrf
        @include('admin.schedules._form')
    </form>
</div>
@endsection