@extends('layouts.app')

@section('content')
<div class="thm-page-header">
    <div>
        <h2 class="thm-page-header__title"><i class="uil uil-envelope-check" aria-hidden="true"></i> {{ __('Verify Your Email Address') }}</h2>
    </div>
</div>
<div class="thm-card" style="max-width: 720px;">
    @if (session('resent'))
        <div class="alert alert-success" role="alert">
            {{ __('A fresh verification link has been sent to your email address.') }}
        </div>
    @endif

    <p class="mb-2">{{ __('Before proceeding, please check your email for a verification link.') }}</p>
    <div>
        {{ __('If you did not receive the email') }},
        <form class="d-inline" method="POST" action="{{ route('verification.resend') }}">
            @csrf
            <button type="submit" class="btn btn-link p-0 m-0 align-baseline">{{ __('click here to request another') }}</button>.
        </form>
    </div>
</div>
@endsection
