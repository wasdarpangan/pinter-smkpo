@extends('layouts.app')
{{-- Redesigned page: keep it out of the global theme layer (public/css/theme.css). --}}
@section('redesigned', 'true')

@section('title', $folder->title.' - Pusat Informasi')

@section('css')
    <link href="{{ asset('css/information.css') }}" rel="stylesheet">
@endsection

@section('content')
@php
    $parentFolder = end($breadcrumb) ?: null;
    $backUrl = $parentFolder ? route('viewSmkpo', $parentFolder->id) : route('indexSmkpo');
    $backLabel = $parentFolder ? $parentFolder->title : 'Pusat Informasi';
@endphp
<div class="row">
    <div class="col-12 dsb inf" id="inf" lang="id">
        @include('partials.information.view_mode')

        <nav class="inf-crumbs" aria-label="Breadcrumb">
            <a href="{{ $backUrl }}" class="inf-back" aria-label="Kembali ke {{ $backLabel }}" title="Kembali ke {{ $backLabel }}"><i class="uil uil-arrow-left" aria-hidden="true"></i></a>
            <ol class="inf-crumbs__list">
                <li><a href="{{ route('indexSmkpo') }}">Pusat Informasi</a></li>
                @foreach ($breadcrumb as $crumb)
                    <li><a href="{{ route('viewSmkpo', $crumb->id) }}">{{ $crumb->title }}</a></li>
                @endforeach
                <li aria-current="page">{{ $folder->title }}</li>
            </ol>
        </nav>

        <div class="inf-folder-head">
            <h2 class="inf-folder-head__title"><i class="uil uil-folder" aria-hidden="true"></i><span>{{ $folder->title }}</span></h2>
            <p class="inf-folder-head__meta">
                {{ number_format($folder->documentCount, 0, ',', '.') }} dokumen
                @if ($folder->dateLabel() !== '')
                    &middot; diperbarui <time datetime="{{ $folder->lastUpdate->toIso8601String() }}" title="{{ $folder->fullDateLabel() }}">{{ $folder->dateLabel() }}</time>
                @endif
            </p>
        </div>

        @include('partials.information.toolbar', ['action' => route('viewSmkpo', $folder->id)])

        @if ($searching)
            @include('partials.information.results', ['scope' => 'folder ini', 'resetUrl' => route('viewSmkpo', $folder->id)])
        @elseif (empty($listing['folders']) && empty($listing['files']))
            @include('partials.information.empty', [
                'icon' => 'uil-folder',
                'title' => 'Folder ini masih kosong',
                'text' => 'Belum ada dokumen di folder ini.',
                'link' => $backUrl,
                'linkText' => 'Kembali ke '.$backLabel,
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
                <section class="inf-section" aria-labelledby="inf-files-title">
                    <h3 class="inf-section__title" id="inf-files-title">Dokumen</h3>
                    @include('partials.information.documents', ['files' => $listing['files'], 'showOrigin' => false])
                </section>
            @endif
        @endif
    </div>
</div>
@endsection

@section('js')
    <script src="{{ asset('js/information.js') }}"></script>
@endsection
