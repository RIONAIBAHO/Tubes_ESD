@props(['paginator'])
@if ($paginator->total() > 0)
    <div class="tbl-foot">
        <span>Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} data</span>
        @if ($paginator->lastPage() > 1)
            <nav class="pager" aria-label="Halaman">
                @if ($paginator->onFirstPage())
                    <span class="off"><x-icon name="chevron-left" :size="12" /></span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" aria-label="Sebelumnya"><x-icon name="chevron-left" :size="12" /></a>
                @endif
                @for ($i = 1; $i <= $paginator->lastPage(); $i++)
                    @if ($i === $paginator->currentPage())
                        <span class="on" aria-current="page">{{ $i }}</span>
                    @else
                        <a href="{{ $paginator->url($i) }}">{{ $i }}</a>
                    @endif
                @endfor
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" aria-label="Berikutnya"><x-icon name="chevron-right" :size="12" /></a>
                @else
                    <span class="off"><x-icon name="chevron-right" :size="12" /></span>
                @endif
            </nav>
        @endif
    </div>
@endif
