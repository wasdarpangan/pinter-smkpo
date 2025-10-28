@extends('errors.layout')

@section('title', '500 - Error Page')

@section('content')
<div class="cmtk_dt">
    <h1 class="title_404">500</h1>
    <h4 class="thnk_title1">Internal Server Error</h4>
    <a href="{{ url('dashboard') }}" class="bk_btn">Kembali ke Dashboard</a>
</div>
@endsection