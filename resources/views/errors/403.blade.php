@extends('errors.layout')

@section('title', '403 - Forbidden')

@section('content')
<div class="cmtk_dt">
    <h1 class="title_404">403</h1>
    <h4 class="thnk_title1">Forbidden</h4>
    <a href="{{ url('dashboard') }}" class="bk_btn">Kembali ke Dashboard</a>
</div>
@endsection
