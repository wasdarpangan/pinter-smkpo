<div class="inf-docs">
    <ul class="inf-files" aria-label="Dokumen (grid)">
        @foreach ($files as $item)
            <li class="inf-file inf-kind--{{ $item->kind }}">
                <div class="inf-file__thumb" aria-hidden="true">
                    @if ($item->hasThumbnail())
                        <img src="{{ route('file.preview', $item->id) }}" alt="" loading="lazy" decoding="async">
                    @else
                        <i class="uil {{ $item->icon() }}"></i>
                    @endif
                </div>
                <div class="inf-file__body">
                    <h4 class="inf-file__title"><span class="inf-badge">{{ $item->badge() }}</span> <span title="{{ $item->title }}">{{ $item->title }}</span></h4>
                    <p class="inf-meta">
                        @if ($item->humanSize() !== '')
                            {{ $item->humanSize() }} &middot;
                        @endif
                        <time datetime="{{ $item->lastUpdate?->toIso8601String() }}" title="{{ $item->fullDateLabel() }}">{{ $item->dateLabel() }}</time>
                    </p>
                    @if ($showOrigin)
                        <p class="inf-meta">@include('partials.information.origin')</p>
                    @endif
                </div>
                @include('partials.information.file_actions')
            </li>
        @endforeach
    </ul>

    <div class="inf-table-wrap">
        <table class="inf-table">
            <caption class="sr-only">Daftar dokumen</caption>
            <thead>
                <tr>
                    <th scope="col">Nama</th>
                    <th scope="col" class="inf-col-type">Jenis</th>
                    <th scope="col" class="inf-col-size">Ukuran</th>
                    <th scope="col" class="inf-col-date">Diunggah</th>
                    <th scope="col" class="inf-col-actions"><span class="sr-only">Aksi</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($files as $item)
                    <tr class="inf-kind--{{ $item->kind }}">
                        <td class="inf-col-name"><div class="inf-name">
                            <span class="inf-row-icon" aria-hidden="true"><i class="uil {{ $item->icon() }}"></i></span>
                            <span class="inf-row-text">
                                <span class="inf-row-title" title="{{ $item->title }}">{{ $item->title }}</span>
                                <span class="inf-row-sub">
                                    <span class="inf-badge">{{ $item->badge() }}</span>
                                    @if ($item->humanSize() !== '') {{ $item->humanSize() }} &middot; @endif
                                    {{ $item->dateLabel() }}
                                </span>
                                @if ($showOrigin)
                                    @include('partials.information.origin')
                                @endif
                            </span>
                        </div></td>
                        <td class="inf-col-type"><span class="inf-badge">{{ $item->badge() }}</span></td>
                        <td class="inf-col-size">{{ $item->humanSize() !== '' ? $item->humanSize() : '–' }}</td>
                        <td class="inf-col-date"><time datetime="{{ $item->lastUpdate?->toIso8601String() }}" title="{{ $item->fullDateLabel() }}">{{ $item->dateLabel() }}</time></td>
                        <td class="inf-col-actions">@include('partials.information.file_actions', ['compact' => true])</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
