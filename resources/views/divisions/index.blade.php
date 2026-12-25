@extends('layouts.app')
@section('title', 'Struktur Divisi')
@section('content')
<div class="flex flex-wrap items-center gap-3">
    <div class="text-sm text-slate-500"><strong class="text-navy-900">{{ $roots->count() }}</strong> departemen · <strong class="text-navy-900">{{ $all->count() - $roots->count() }}</strong> divisi · <strong class="text-navy-900">{{ $members->flatten()->count() }}</strong> anggota</div>
    <x-view-switch :current="$view" :views="['chart' => 'Bagan', 'list' => 'Daftar']" class="ml-auto" />
    @if($canManage && $view === 'chart')<button class="btn btn-primary btn-sm" data-toggle="#div-new-wrap"><x-icon name="plus" class="w-4 h-4" /> Tambah</button>@endif
</div>
@if($view === 'chart')
    @include('divisions._chart')
@else
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-4">
        @foreach($roots as $root)
            <div class="card">
                <div class="card-header bg-gradient-to-r from-navy-900 to-navy-700 rounded-t-xl text-white">
                    <div><div class="font-semibold">{{ $root->name }}</div>
                        <div class="text-xs text-navy-200">{{ $root->code }} · {{ $root->type === 'department' ? 'Departemen' : 'Divisi' }} · {{ $root->users_count }} anggota
                            @foreach($root->users as $h) · {{ $h->levelLabel() }}: {{ $h->name }}@endforeach</div></div>
                    @if($canManage)<button class="btn btn-sm bg-white/10 hover:bg-white/20 text-white" data-toggle="#div-{{ $root->id }}">Ubah</button>@endif
                </div>
                @if($canManage)@include('divisions._form', ['d' => $root, 'id' => 'div-'.$root->id])@endif
                <ul class="divide-y divide-slate-100">
                    @foreach($tree->get($root->id, collect()) as $child)
                        <li class="px-5 py-3">
                            <div class="flex items-center gap-3">
                                <span class="w-1.5 h-8 rounded-full bg-accent-500"></span>
                                <div class="flex-1"><div class="font-medium text-navy-900">{{ $child->name }}</div>
                                    <div class="text-xs text-slate-500">{{ $child->code }} · {{ $child->users_count }} anggota @foreach($child->users as $h) · {{ $h->levelLabel() }}: {{ $h->name }}@endforeach</div></div>
                                <a href="{{ route('users.index', ['division_id' => $child->id]) }}" class="btn btn-outline btn-sm">Anggota</a>
                                @if($canManage)<button class="btn btn-outline btn-sm" data-toggle="#div-{{ $child->id }}">Ubah</button>@endif
                            </div>
                            @if($canManage)@include('divisions._form', ['d' => $child, 'id' => 'div-'.$child->id])@endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </div>
    @if($canManage)
    <div class="card h-fit">
        <div class="card-header"><span class="card-title">Tambah Departemen / Divisi</span></div>
        @include('divisions._form', ['d' => new \App\Models\Division(['type' => 'division']), 'id' => 'div-new', 'show' => true])
    </div>
    @endif
</div>
@endif
@endsection
