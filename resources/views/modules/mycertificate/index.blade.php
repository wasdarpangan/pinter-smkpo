@extends('layouts.app')

@section('title', 'My Certificate')

@section('content')
<div class="thm-page-header">
    <div>
        <h2 class="thm-page-header__title"><i class="uil uil-award" aria-hidden="true"></i> Sertifikat Saya</h2>
        <p class="thm-page-header__subtitle">Daftar sertifikat {{ config('app.name') }} yang sudah Anda peroleh.</p>
    </div>
</div>
<div class="row">@include('layouts.notification')</div>
<div class="thm-card p-0 thm-table-card">
    @include('modules.mycertificate._table', ['certificates' => $items])
</div>
@endsection
