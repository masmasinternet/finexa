@extends('layouts.app')
@section('title', 'Pengaturan Pembukuan')
@php use App\Support\Settings; use App\Support\Finance; @endphp
@section('subtitle'){{ $holding ? 'Diatur di MSA dan berlaku untuk seluruh PT. Nilai "default grup" boleh disesuaikan PT kecuali Anda menguncinya.' : 'Pengaturan untuk '.$company->name.'. Nilai yang dikunci grup diatur oleh MSA.' }}@endsection
@section('content')
@php
    $tierBadge = function ($key) use ($company, $holding) {
        $src = $holding ? (Settings::tier($key) === 'group' ? 'Dikunci grup' : (Settings::isLocked($key) ? 'Dikunci grup' : 'Default grup')) : Settings::source($key, $company->id);
        $cls = ['Dikunci grup' => 'fx-tier-group', 'Default grup' => 'fx-tier-default', 'Diubah PT' => 'fx-tier-override', 'Per perusahaan' => 'fx-tier-company'][$src] ?? 'fx-tier-default';

        return '<span class="fx-tier '.$cls.'">'.e($src).'</span>';
    };
    $input = function ($key, $def, $value, $disabled) use ($accounts) {
        $name = 'values['.$key.']';
        $dis = $disabled ? 'disabled' : '';
        [$tier, , , , $type] = $def;
        if (str_starts_with($type, 'account')) {
            $opts = $accounts->filter(fn ($a) => $type === 'account:cash' ? $a->is_cash : ($type === 'account:equity' ? $a->type === 'equity' : true));
            $h = '<select name="'.$name.'" class="input" '.$dis.'>';
            foreach ($opts as $a) {
                $h .= '<option value="'.e($a->code).'" '.($a->code === $value ? 'selected' : '').'>'.e($a->code.' · '.$a->name).'</option>';
            }

            return $h.'</select>';
        }
        if ($type === 'bool') {
            return '<input type="hidden" name="'.$name.'" value="0" '.$dis.'><label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" name="'.$name.'" value="1" '.($value === '1' ? 'checked' : '').' '.$dis.'> Ya</label>';
        }
        if ($type === 'month') {
            $h = '<select name="'.$name.'" class="input" '.$dis.'>';
            foreach (range(1, 12) as $m) {
                $h .= '<option value="'.$m.'" '.((int) $value === $m ? 'selected' : '').'>'.\Illuminate\Support\Carbon::create(2000, $m, 1)->translatedFormat('F').'</option>';
            }

            return $h.'</select>';
        }

        return '<input name="'.$name.'" value="'.e($value).'" class="input" '.($type === 'number' ? 'type="number" min="0"' : '').' '.$dis.'>';
    };
    $byTier = collect($defs)->groupBy(fn ($d) => $d[0], true);
@endphp

<div class="grid md:grid-cols-3 gap-4">
    @foreach(Settings::TIERS as $k => [$label, $desc])
        <div class="kpi" style="--edge:{{ ['group' => '#1e293b', 'default' => '#0284c7', 'company' => '#7c3aed'][$k] }}">
            <span class="fx-tier {{ ['group' => 'fx-tier-group', 'default' => 'fx-tier-default', 'company' => 'fx-tier-company'][$k] }}">{{ $label }}</span>
            <p class="text-sm text-slate-600 mt-2">{{ $desc }}</p>
        </div>
    @endforeach
</div>

@if($holding)
    <form method="POST" action="{{ route('settings.update') }}" class="card overflow-hidden">@csrf @method('PUT')
        <input type="hidden" name="scope" value="group">
        <div class="card-header"><span class="card-title">Pengaturan grup (MSA)</span>@unless($canGroup)<span class="text-xs text-slate-500">Hanya baca</span>@endunless</div>
        <div class="divide-y divide-slate-100">
            @foreach($defs as $key => $def)
                @continue($def[0] === 'company')
                <div class="grid md:grid-cols-[1fr_minmax(0,22rem)_9rem] gap-3 px-5 py-4 items-center">
                    <div><div class="flex items-center gap-2 font-semibold text-slate-800">{{ $def[2] }} {!! $tierBadge($key) !!}</div><p class="text-xs text-slate-500 mt-0.5">{{ $def[3] }}</p></div>
                    <div>{!! $input($key, $def, Settings::groupValue($key), ! $canGroup) !!}</div>
                    <div>@if($def[0] === 'default')<label class="inline-flex items-center gap-2 text-xs text-slate-600"><input type="checkbox" name="locks[{{ $key }}]" value="1" @checked(Settings::isLocked($key)) @disabled(! $canGroup)> Kunci untuk semua PT</label>@endif</div>
                </div>
            @endforeach
        </div>
        @if($canGroup)<div class="px-5 py-4 border-t border-slate-100 flex justify-end"><button class="btn btn-primary">Simpan pengaturan grup</button></div>@endif
    </form>

    <div class="card overflow-hidden">
        <div class="card-header"><span class="card-title">Nilai yang dipakai tiap PT</span></div>
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>Pengaturan</th>@foreach($subsidiaries as $c)<th>{{ $c->shortName() }}</th>@endforeach</tr></thead>
                <tbody>
                    @foreach($defs as $key => $def)
                        @continue($def[0] !== 'default')
                        <tr>
                            <td class="font-medium">{{ $def[2] }}</td>
                            @foreach($subsidiaries as $c)
                                @php $own = Settings::companyValue($key, $c->id); @endphp
                                <td class="whitespace-nowrap">{{ Settings::get($key, $c->id) }} @if($own !== null && ! Settings::isLocked($key))<span class="fx-tier fx-tier-override ml-1">Diubah PT</span>@endif</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@else
    <form method="POST" action="{{ route('settings.update') }}" class="card overflow-hidden">@csrf @method('PUT')
        <input type="hidden" name="scope" value="company">
        <div class="card-header"><span class="card-title">{{ $company->name }}</span>@unless($canCompany)<span class="text-xs text-slate-500">Hanya baca</span>@endunless</div>
        <div class="divide-y divide-slate-100">
            @foreach(['group', 'default', 'company'] as $tier)
                @foreach($byTier[$tier] ?? [] as $key => $def)
                    @php $locked = $tier === 'group' || Settings::isLocked($key); $src = Settings::source($key, $company->id); @endphp
                    <div class="grid md:grid-cols-[1fr_minmax(0,22rem)_9rem] gap-3 px-5 py-4 items-center {{ $locked ? 'bg-slate-50/60' : '' }}">
                        <div><div class="flex items-center gap-2 font-semibold text-slate-800">{{ $def[2] }} {!! $tierBadge($key) !!}</div><p class="text-xs text-slate-500 mt-0.5">{{ $def[3] }}@if($tier === 'default' && $src === 'Diubah PT') Default grup: <b>{{ Settings::groupValue($key) }}</b>.@endif</p></div>
                        <div>{!! $input($key, $def, Settings::get($key, $company->id), $locked || ! $canCompany) !!}</div>
                        <div>@if($tier === 'default' && $src === 'Diubah PT' && $canCompany)<button name="reset" value="{{ $key }}" class="btn btn-outline btn-sm">Kembalikan default</button>@elseif($locked)<span class="inline-flex items-center gap-1 text-xs text-slate-500"><x-icon name="lock" class="w-3.5 h-3.5" /> Diatur MSA</span>@endif</div>
                    </div>
                @endforeach
            @endforeach
        </div>
        @if($canCompany)<div class="px-5 py-4 border-t border-slate-100 flex justify-end"><button class="btn btn-primary">Simpan</button></div>@endif
    </form>
    <div class="card card-body text-sm text-slate-600 flex flex-wrap items-center gap-3">
        <span>Status pajak:</span><span class="{{ $company->is_pkp ? 'fx-pkp' : 'fx-nonpkp' }}">{{ $company->is_pkp ? 'PKP' : 'Non-PKP' }}</span>
        <span>· NPWP {{ $company->npwp ?: 'belum diisi' }}</span>
        @if(auth()->user()->isSuperAdmin())<a href="{{ route('companies.index') }}" class="text-brand-600 font-semibold hover:underline ml-auto">Ubah di Perusahaan →</a>@endif
    </div>
@endif
@endsection
