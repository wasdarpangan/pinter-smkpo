{{-- Fallback for 5xx codes without their own view (e.g. 502), so every error page
     uses the application layout (lang="id", noindex) instead of the plain Symfony page. --}}
@extends('errors.layout')

@section('code', method_exists($exception, 'getStatusCode') ? $exception->getStatusCode() : '500')
@section('title', 'Terjadi kesalahan pada server')
@section('icon', 'uil-server-network')
@section('message', 'Maaf, sistem sedang mengalami kendala. Silakan coba lagi beberapa saat lagi. Bila masalah berlanjut, hubungi admin.')
