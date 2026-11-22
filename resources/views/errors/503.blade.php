@extends('errors.layout')

@section('code', '503')
@section('title', 'Sedang dalam pemeliharaan')
@section('icon', 'uil-wrench')
@section('message', config('app.name').' sedang dalam pemeliharaan. Silakan kembali beberapa saat lagi.')
