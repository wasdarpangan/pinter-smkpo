@php
    $folderCount = count($listing['folders']);
    $fileCount = count($listing['files']);
    $typeLabel = $filters['type'] !== 'all' ? \App\Services\Sharing\InformationLibrary::TYPES[$filters['type']] : null;
@endphp
<section class="inf-section" aria-labelledby="inf-results-title">
    <div class="inf-results-head">
        <div>
            <h3 class="inf-section__title" id="inf-results-title">Hasil pencarian</h3>
            <p class="inf-section__sub" role="status">
                @if ($folderCount)
                    {{ $folderCount }} folder dan
                @endif
                {{ $fileCount }} dokumen
                @if ($filters['q'] !== '')
                    untuk &ldquo;<strong>{{ $filters['q'] }}</strong>&rdquo;
                @endif
                @if ($typeLabel)
                    &middot; jenis {{ $typeLabel }}
                @endif
                &middot; di {{ $scope }}
            </p>
        </div>
        <a href="{{ $resetUrl }}" class="inf-reset"><i class="uil uil-times" aria-hidden="true"></i> Hapus pencarian</a>
    </div>

    @if (!$folderCount && !$fileCount)
        @include('partials.information.empty', [
            'icon' => 'uil-search',
            'title' => 'Tidak ada hasil',
            'text' => 'Coba kata kunci lain atau pilih jenis "Semua".',
            'link' => $resetUrl,
            'linkText' => 'Hapus pencarian',
        ])
    @else
        @if ($folderCount)
            <div class="inf-folders inf-folders--results">
                @foreach ($listing['folders'] as $item)
                    @include('partials.information.folder_card', ['item' => $item, 'showOrigin' => true])
                @endforeach
            </div>
        @endif
        @if ($fileCount)
            @include('partials.information.documents', ['files' => $listing['files'], 'showOrigin' => true])
        @endif
    @endif
</section>
