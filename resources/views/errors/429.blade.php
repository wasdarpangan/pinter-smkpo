@php
    $retryAfter = method_exists($exception, 'getHeaders') ? (int) ($exception->getHeaders()['Retry-After'] ?? 0) : 0;
@endphp
@extends('errors.layout')

@section('code', '429')
@section('title', 'Terlalu banyak percobaan')
@section('icon', 'uil-stopwatch')
@section('primary', 'back')
@section('message', 'Anda mengirim terlalu banyak permintaan dalam waktu singkat. '.($retryAfter > 0 ? 'Tunggu sekitar '.$retryAfter.' detik, lalu coba lagi.' : 'Tunggu sebentar, lalu coba lagi.'))
