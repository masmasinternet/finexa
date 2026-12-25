<form method="POST" action="{{ $d->exists ? route('divisions.update', $d) : route('divisions.store') }}" id="{{ $id }}" class="{{ ($show ?? false) ? '' : 'hidden' }} p-5 grid sm:grid-cols-2 gap-3 border-b border-slate-100 bg-slate-50">
    @csrf
    @if($d->exists) @method('PUT') @endif
    <div><label class="label">Nama</label><input name="name" value="{{ $d->name }}" class="input" required></div>
    <div><label class="label">Kode</label><input name="code" value="{{ $d->code }}" class="input" required></div>
    <div><label class="label">Tipe</label><select name="type" class="input"><option value="department" @selected($d->type === 'department')>Departemen</option><option value="division" @selected($d->type === 'division')>Divisi</option></select></div>
    <div><label class="label">Induk</label><select name="parent_id" class="input"><option value="">— Tidak ada —</option>@foreach($all->where('id', '!=', $d->id) as $p)<option value="{{ $p->id }}" @selected($d->parent_id == $p->id)>{{ $p->name }}</option>@endforeach</select></div>
    <div class="sm:col-span-2"><label class="label">Keterangan</label><input name="description" value="{{ $d->description }}" class="input"></div>
    <div class="sm:col-span-2 flex gap-2 justify-end">
        <button class="btn btn-primary btn-sm">Simpan</button>
    </div>
</form>
@if($d->exists && $d->users_count === 0)
<form method="POST" action="{{ route('divisions.destroy', $d) }}" class="hidden px-5 pb-3 text-right" id="{{ $id }}-del">@csrf @method('DELETE')<button class="btn btn-danger btn-sm" data-confirm="Hapus divisi?">Hapus divisi</button></form>
@endif
