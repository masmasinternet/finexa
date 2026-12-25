@extends('layouts.app')
@section('title', 'Profil Saya')
@section('content')
<form method="POST" action="{{ route('profile.update') }}" class="card max-w-2xl">
    @csrf @method('PUT')
    <div class="card-header"><span class="card-title">{{ $user->levelLabel() }}{{ $user->position ? ' · '.$user->position : '' }}{{ $user->division ? ' · '.$user->division->name : '' }}</span></div>
    <div class="card-body grid sm:grid-cols-2 gap-4">
        <div class="sm:col-span-2"><label class="label">Nama</label><input name="name" value="{{ old('name', $user->name) }}" class="input" required></div>
        <div><label class="label">Email</label><input type="email" name="email" value="{{ old('email', $user->email) }}" class="input" required></div>
        <div><label class="label">No. HP</label><input name="phone" value="{{ old('phone', $user->phone) }}" class="input"></div>
        <div class="sm:col-span-2 pt-2 border-t border-slate-100 text-sm font-semibold text-navy-900">Ganti Password</div>
        <div class="sm:col-span-2"><label class="label">Password saat ini</label><input type="password" name="current_password" class="input"></div>
        <div><label class="label">Password baru</label><input type="password" name="password" class="input"></div>
        <div><label class="label">Ulangi password baru</label><input type="password" name="password_confirmation" class="input"></div>
    </div>
    <div class="px-5 py-4 border-t border-slate-100 flex justify-end"><button class="btn btn-primary">Simpan</button></div>
</form>
@endsection
