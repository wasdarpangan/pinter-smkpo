<form class="inf-toolbar" method="get" action="{{ $action }}" role="search" data-inf-filter>
    <div class="inf-search">
        <i class="uil uil-search" aria-hidden="true"></i>
        <label class="sr-only" for="inf-q">Cari dokumen atau folder</label>
        <input type="search" id="inf-q" name="q" value="{{ $filters['q'] }}" maxlength="100" placeholder="Cari dokumen atau folder…" autocomplete="off">
    </div>
    <label class="inf-select">
        <span class="inf-select__label">Urutkan</span>
        <select name="sort" data-inf-autosubmit data-inf-default="newest">
            @foreach (\App\Services\Sharing\InformationLibrary::SORTS as $value => $label)
                <option value="{{ $value }}" @selected($filters['sort'] === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </label>
    <label class="inf-select">
        <span class="inf-select__label">Jenis</span>
        <select name="type" data-inf-autosubmit data-inf-default="all">
            <option value="all" @selected($filters['type'] === 'all')>Semua</option>
            @foreach (\App\Services\Sharing\InformationLibrary::TYPES as $value => $label)
                <option value="{{ $value }}" @selected($filters['type'] === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </label>
    <button type="submit" class="dsb-btn dsb-btn--primary inf-submit">Cari</button>
    <div class="inf-viewtoggle" role="group" aria-label="Tampilan dokumen" data-inf-viewtoggle hidden>
        <button type="button" class="inf-viewtoggle__btn" data-inf-view="grid" aria-pressed="true" title="Tampilan grid"><i class="uil uil-apps" aria-hidden="true"></i><span class="sr-only">Grid</span></button>
        <button type="button" class="inf-viewtoggle__btn" data-inf-view="list" aria-pressed="false" title="Tampilan daftar"><i class="uil uil-list-ul" aria-hidden="true"></i><span class="sr-only">Daftar</span></button>
    </div>
</form>
