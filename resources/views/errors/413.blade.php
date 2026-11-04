@extends('errors.minimal')

@section('title', 'File Terlalu Besar')
@section('code', '413')
@section('message', $exception->getMessage() ?: uploadPolicy()->tooLargeMessage())
