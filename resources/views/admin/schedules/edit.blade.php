@extends('layouts.admin')

@section('title', 'Edit Jadwal')

@section('content')
<div class="page-header">
    <h1>Edit Jadwal Dosen</h1>
</div>

<div class="card">
    <form method="POST"
          action="{{ route('admin.schedules.update', $schedule) }}">
        @csrf
        @method('PUT')

        @include('admin.schedules._form')
    </form>
</div>
@endsection