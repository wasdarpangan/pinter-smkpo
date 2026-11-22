{{-- Fallback for 4xx codes without their own view (e.g. 405), so every error page
     uses the application layout (lang="id", noindex) instead of the plain Symfony page. --}}
@extends('errors.layout')

@section('code', method_exists($exception, 'getStatusCode') ? $exception->getStatusCode() : '400')
@section('title', 'Permintaan tidak dapat diproses')
@section('icon', 'uil-exclamation-circle')
@section('message', 'Permintaan Anda tidak dapat diproses oleh sistem. Kembali ke halaman sebelumnya, lalu coba lagi.')
