@props(['id', 'judul', 'lead' => null, 'ukuran' => ''])
<div class="backdrop" id="{{ $id }}" role="dialog" aria-modal="true" aria-labelledby="{{ $id }}-judul">
    <div class="modal {{ $ukuran }}">
        <h2 id="{{ $id }}-judul">{{ $judul }}</h2>
        @if ($lead)
            <p class="lead">{{ $lead }}</p>
        @endif
        {{ $slot }}
    </div>
</div>
