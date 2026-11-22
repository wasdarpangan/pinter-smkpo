@extends('layouts.app')
{{-- Redesigned page: keep it out of the global theme layer (public/css/theme.css). --}}
@section('redesigned', 'true')

@section('title', 'Pusat Informasi PINTeR SMKPO')

@section('css')
    <link href="{{ asset('css/information.css') }}" rel="stylesheet">
@endsection

@section('content')
<div class="row">
    @include('layouts.notification')
    <div class="col-12 dsb inf" id="inf" lang="id">
        @include('partials.information.view_mode')

        <section class="inf-hero" aria-labelledby="inf-title">
            <div class="inf-hero__text">
                <h2 class="inf-hero__title" id="inf-title">Pusat Informasi PINTeR SMKPO</h2>
                <p class="inf-hero__sub">Kumpulan dokumen, materi, dan informasi untuk Pelaku Usaha dan Pengawas.</p>
            </div>
            <ul class="inf-hero__stats" aria-label="Ringkasan">
                <li class="inf-hero__stat"><strong>{{ number_format($stats['folders'], 0, ',', '.') }}</strong><span>Folder</span></li>
                <li class="inf-hero__stat"><strong>{{ number_format($stats['documents'], 0, ',', '.') }}</strong><span>Dokumen</span></li>
                <li class="inf-hero__stat"><strong>{{ number_format($stats['new'], 0, ',', '.') }}</strong><span>Baru 7 hari terakhir</span></li>
            </ul>
        </section>

        @include('partials.information.toolbar', ['action' => route('indexSmkpo')])

        @if ($searching)
            @include('partials.information.results', ['scope' => 'semua folder', 'resetUrl' => route('indexSmkpo')])
        @elseif (empty($listing['folders']) && empty($listing['files']))
            @include('partials.information.empty', [
                'icon' => 'uil-folder',
                'title' => 'Belum ada dokumen',
                'text' => 'Dokumen yang dibagikan admin akan tampil di sini.',
            ])
        @else
            @if (!empty($listing['folders']))
                <section class="inf-section" aria-labelledby="inf-folders-title">
                    <h3 class="inf-section__title" id="inf-folders-title">Folder</h3>
                    <div class="inf-folders">
                        @foreach ($listing['folders'] as $item)
                            @include('partials.information.folder_card', ['item' => $item, 'showOrigin' => false])
                        @endforeach
                    </div>
                </section>
            @endif

            @if (!empty($listing['files']))
                <section class="inf-section" aria-labelledby="inf-root-files-title">
                    <h3 class="inf-section__title" id="inf-root-files-title">Dokumen</h3>
                    @include('partials.information.documents', ['files' => $listing['files'], 'showOrigin' => false])
                </section>
            @endif

            @if (!empty($latest))
                <section class="inf-section" aria-labelledby="inf-latest-title">
                    <h3 class="inf-section__title" id="inf-latest-title">Dokumen terbaru</h3>
                    <p class="inf-section__sub">{{ count($latest) }} dokumen terbaru dari semua folder</p>
                    @include('partials.information.documents', ['files' => $latest, 'showOrigin' => true])
                </section>
            @endif
        @endif
    </div>
</div>
@endsection

@section('js')
    <script src="{{ asset('js/information.js') }}"></script>
@endsection
