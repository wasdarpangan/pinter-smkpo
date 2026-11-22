{{-- The link is checked again here: materials saved before the https/host rule are not loaded. --}}
@if (\App\Services\Learning\IframeLink::isAllowed($item->link))
<iframe style="width: 100%; height: 70vh;" src="{{ $item->link }}{{ str_contains((string) $item->link, '?') ? '&' : '?' }}controls=0" title="YouTube video player" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe>
@else
<div class="alert alert-warning" role="alert">Link materi ini tidak dapat ditampilkan. Silakan hubungi Admin.</div>
@endif