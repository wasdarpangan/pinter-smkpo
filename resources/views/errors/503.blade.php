@extends('errors.layout')

@section('title', 'Under Maintenance')

@section('content')
<div class="cmtk_dt">
    <h1 class="title_404">503</h1>
    <h4 class="thnk_title1">{{ config('app.name') }} is Under Maintenance. Please check back in sometime.</h4>
</div>
@endsection