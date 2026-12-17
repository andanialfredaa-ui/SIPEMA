@if ($paginator->hasPages())
<div class="pager">
  @if ($paginator->onFirstPage())<span class="dis">‹ Sebelumnya</span>@else<a href="{{ $paginator->previousPageUrl() }}">‹ Sebelumnya</a>@endif
  @foreach ($elements as $element)
    @if (is_string($element))<span class="dis">{{ $element }}</span>@endif
    @if (is_array($element))
      @foreach ($element as $page => $url)
        @if ($page == $paginator->currentPage())<span class="cur">{{ $page }}</span>@else<a href="{{ $url }}">{{ $page }}</a>@endif
      @endforeach
    @endif
  @endforeach
  @if ($paginator->hasMorePages())<a href="{{ $paginator->nextPageUrl() }}">Berikutnya ›</a>@else<span class="dis">Berikutnya ›</span>@endif
</div>
@endif
