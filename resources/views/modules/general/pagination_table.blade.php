{{--
    Footer of an admin table card: "Menampilkan X–Y dari N {noun}", optional page size select, page links.
    Usage: @include('modules.general.pagination_table', ['paginator' => $items, 'noun' => 'pengguna', 'limits' => $list['limit'], 'limit' => $param['limit']])
    The page size select keeps id="limit"; the page's own updateFilter() reads it. Pass 'limitOnchange' => false
    when the page binds its own change handler to #limit.
--}}
@php($noun = $noun ?? 'data')
<div class="thm-pager">
    <div class="thm-pager__meta">
        <p class="thm-pager__info">
            @if ($paginator->total() > 0)
                Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} {{ $noun }}
            @else
                0 {{ $noun }}
            @endif
        </p>
        @isset($limits)
            <label class="thm-pager__limit" for="limit">
                Tampilkan
                <select class="custom-select custom-select-sm" id="limit"@if ($limitOnchange ?? true) onchange="updateFilter()"@endif>
                    @foreach ($limits as $limit_val)
                        <option value="{{ $limit_val }}" {{ ($limit_val == $limit) ? 'selected' : '' }}>{{ $limit_val }}</option>
                    @endforeach
                </select>
            </label>
        @endisset
    </div>
    @if ($paginator->hasPages())
        {{ $paginator->appends(request()->query())->links('modules.general.pagination_links') }}
    @endif
</div>
