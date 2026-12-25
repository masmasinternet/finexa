<form method="GET" class="flex flex-wrap items-end gap-2">
    @foreach($extra ?? [] as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
    <div><label class="label">Dari</label><input type="date" name="from" value="{{ $from->toDateString() }}" class="input py-1.5! text-sm"></div>
    <div><label class="label">Sampai</label><input type="date" name="to" value="{{ $to->toDateString() }}" class="input py-1.5! text-sm"></div>
    <button class="btn btn-navy btn-sm mb-0.5">Tampilkan</button>
    <div class="seg mb-0.5">
        @foreach(['Bulan ini' => [now()->startOfMonth(), now()], 'Bulan lalu' => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()], 'Tahun ini' => [now()->startOfYear(), now()]] as $lbl => [$f, $t])
            <a href="{{ request()->fullUrlWithQuery(['from' => $f->toDateString(), 'to' => $t->toDateString()]) }}" class="{{ $from->toDateString() === $f->toDateString() && $to->toDateString() === $t->toDateString() ? 'active' : '' }}">{{ $lbl }}</a>
        @endforeach
    </div>
</form>
