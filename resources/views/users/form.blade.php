@extends('layouts.app')
@section('title', $user->exists ? 'Ubah User' : 'Tambah User')
@section('content')
<form method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" class="card max-w-3xl">
    @csrf
    @if($user->exists) @method('PUT') @endif
    <div class="card-header"><span class="card-title">{{ $user->exists ? $user->name : 'User Baru' }}</span></div>
    <div class="card-body grid sm:grid-cols-2 gap-4">
        <div class="sm:col-span-2"><label class="label">Nama Lengkap {{ $user->exists ? '*' : '(boleh dikosongkan, diambil dari email)' }}</label><input name="name" value="{{ old('name', $user->name) }}" class="input" @required($user->exists)></div>
        @php $coDomains = \App\Models\Company::find($user->company_id ?? \App\Support\Access::companyId())?->domains() ?? []; @endphp
        <div class="sm:col-span-2"><label class="label">Email perusahaan * <span class="font-normal text-slate-400">(dipakai untuk login)</span></label><input type="email" name="email" value="{{ old('email', $user->email) }}" class="input" required placeholder="{{ $coDomains ? 'nama@'.$coDomains[0] : '' }}"><x-field-error name="email" />
            <p class="text-[11px] mt-1 {{ $user->email_verified_at ? 'text-emerald-700' : 'text-slate-500' }}">
                @if($user->email_verified_at)✓ Terverifikasi {{ $user->email_verified_at->format('d M Y') }} · @endif
                {{ $coDomains ? 'Wajib domain @'.implode(', @', $coDomains) : 'Domain email perusahaan belum diatur (menu Perusahaan).' }}</p>
            @if($user->exists && $coDomains && ! $user->company?->acceptsEmail($user->email))<p class="text-[11px] mt-1 text-amber-700">Email saat ini belum memakai domain perusahaan. Ganti agar user bisa login & reset password dengan email perusahaan.</p>@endif</div>
        <div><label class="label">No. HP</label><input name="phone" value="{{ old('phone', $user->phone) }}" class="input"></div>
        <div><label class="label">Jenjang *</label>
            <select name="level" class="input" @disabled($user->id === auth()->id())>@foreach($levels as $k => $v)<option value="{{ $k }}" @selected(old('level', $user->level) === $k)>{{ $v }}</option>@endforeach</select></div>
        <div><label class="label">Jabatan</label><input name="position" value="{{ old('position', $user->position) }}" class="input" placeholder="mis. IT Support Internal"></div>
        <div><label class="label">Divisi</label>
            <select name="division_id" class="input"><option value="">—</option>@foreach($divisions as $d)<option value="{{ $d->id }}" @selected(old('division_id', $user->division_id) == $d->id)>{{ $d->parent ? $d->parent->name.' › ' : '' }}{{ $d->name }}</option>@endforeach</select></div>
        <div class="sm:col-span-2"><label class="label">Atasan Langsung</label>
            <select name="supervisor_id" class="input"><option value="">—</option>@foreach($supervisors as $s)<option value="{{ $s->id }}" @selected(old('supervisor_id', $user->supervisor_id) == $s->id)>{{ $s->name }} · {{ $s->levelLabel() }}{{ $s->division ? ' · '.$s->division->name : '' }}</option>@endforeach</select></div>
        <div><label class="label">Password {{ $user->exists ? '(kosongkan jika tidak diganti)' : '*' }}</label><input type="password" name="password" class="input" autocomplete="new-password" @required(! $user->exists)><x-field-error name="password" /></div>
        <div><label class="label">Ulangi Password</label><input type="password" name="password_confirmation" class="input" autocomplete="new-password" @required(! $user->exists)></div>
        <label class="flex items-center gap-2 text-sm"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active ?? true))> Akun aktif</label>
    </div>
    <div class="px-5 py-4 border-t border-slate-100 flex justify-end gap-2"><a href="{{ route('users.index') }}" class="btn btn-outline">Batal</a><button class="btn btn-primary">Simpan</button></div>
</form>
@endsection
