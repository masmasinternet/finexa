@php
    $m = $members->get($d->id, collect());
    $head = $m->firstWhere('level', 'manager') ?? $m->firstWhere('level', 'lead');
    $kids = $tree->get($d->id, collect());
    $isDept = $d->type === 'department' || $depth === 0;
@endphp
<li>
    <a href="{{ route('users.index', ['division_id' => $d->id]) }}" class="org-node {{ $isDept ? 'org-dept' : 'org-div' }}" title="Lihat anggota {{ $d->name }}">
        <div class="org-bar"></div>
        <div class="px-3.5 pt-2.5 pb-3">
            <div class="flex items-center gap-1.5 justify-center text-[10px] font-semibold uppercase tracking-wider {{ $isDept ? 'text-navy-500' : 'text-accent-600' }}">{{ $d->code }}<span class="text-slate-300">·</span>{{ $isDept ? 'Departemen' : 'Divisi' }}</div>
            <div class="font-semibold text-navy-900 leading-snug text-[13px]">{{ $d->name }}</div>
            @if($head)
                <div class="mt-2 flex items-center gap-2 rounded-lg bg-navy-50/70 px-2 py-1.5 text-left">
                    <span class="avatar !w-7 !h-7">{{ $head->initials() }}</span>
                    <span class="min-w-0"><span class="block text-[11px] font-medium text-navy-900 truncate">{{ $head->name }}</span><span class="block text-[10px] text-slate-500">{{ $head->levelLabel() }}</span></span>
                </div>
            @else
                <div class="mt-2 rounded-lg border border-dashed border-slate-200 px-2 py-1.5 text-[10px] text-slate-400">Kepala belum ditentukan</div>
            @endif
            <div class="mt-2 flex items-center justify-center gap-2">
                <span class="flex -space-x-1.5">
                    @foreach($m->reject(fn ($u) => $head && $u->id === $head->id)->take(5) as $u)<span class="avatar !w-6 !h-6 !text-[9px]" title="{{ $u->name }} ({{ $u->levelLabel() }})">{{ $u->initials() }}</span>@endforeach
                </span>
                <span class="text-[10px] text-slate-500">{{ $m->count() }} orang</span>
            </div>
        </div>
    </a>
    @if($kids->isNotEmpty())
        <ul>
            @foreach($kids as $k)
                @include('divisions._chart-node', ['d' => $k, 'depth' => $depth + 1])
            @endforeach
        </ul>
    @endif
</li>
