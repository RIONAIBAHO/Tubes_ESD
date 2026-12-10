{{-- Filter periode + cabang (GET, otomatis submit). Admin Cabang: cabang terkunci. --}}
@props(['periode' => null, 'cabangList', 'idCabang' => null, 'extra' => []])
<form method="GET" class="controls" data-auto>
    @foreach ($extra as $k => $v)
        <input type="hidden" name="{{ $k }}" value="{{ $v }}">
    @endforeach
    @if ($periode)
        <label class="select"><x-icon name="calendar" :size="15" />
            <select name="periode" aria-label="Periode">
                @foreach (\App\Support\Periode::PILIHAN as $k => $l)
                    <option value="{{ $k }}" @selected($periode->kunci === $k)>{{ $l }}</option>
                @endforeach
            </select><x-icon name="chevron-down" :size="14" class="chev" /></label>
    @endif
    <label class="select"><x-icon name="store" :size="15" />
        <select name="cabang" aria-label="Cabang" @disabled(! auth()->user()->isOwner())>
            @if (auth()->user()->isOwner())
                <option value="">Semua cabang</option>
            @endif
            @foreach ($cabangList as $c)
                <option value="{{ $c->id_cabang }}" @selected((int) $idCabang === $c->id_cabang)>{{ $c->nama_cabang }}</option>
            @endforeach
        </select><x-icon name="chevron-down" :size="14" class="chev" /></label>
    {{ $slot }}
</form>
