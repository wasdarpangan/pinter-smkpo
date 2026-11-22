@extends('errors.layout')

@section('code', '413')
@section('title', 'File terlalu besar')
@section('icon', 'uil-file-upload')
@section('primary', 'back')
@section('message', $exception->getMessage() ?: uploadPolicy()->tooLargeMessage())
