@extends('layouts.auth')

@section('title', 'Login')

@section('content')
<div class="col-lg-6 col-md-8">
    <div class="sign_form" style="text-align: left;">
        <h2>Welcome Back</h2>
        <p>Log In to Your {{ config('app.name') }} Account!</p>
        
        @if (session()->has('success'))
            <div class="alert alert-success alert-dismissible fade show text-left" role="alert">
                <h3 class="alert-heading mb-1">Success!</h3>
                {!! session('success') !!}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif
        @if (session()->has('failed'))
            <div class="alert alert-danger alert-dismissible fade show text-left" role="alert">
                <h3 class="alert-heading mb-1">Failed!</h3>
                {!! session('failed') !!}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif

        {!! Form::open(['url' => 'login', 'method' => 'post', 'autocomplete' => 'off', 'id' => 'my-form']) !!}
            <div class="ui search focus mt-15">
                <div class="ui left icon input swdh95">
                    <input class="prompt srch_explore @error('username') is-invalid @enderror" type="text" required name="username" placeholder="Enter your email or number whatsapp" value="{{ old('username') }}">															
                    <i class="uil uil-envelope icon icon2"></i>                    
                </div>
                {!! $errors->first('username', '<div class="invalid-feedback">:message</div>') !!}
            </div>
            <div class="ui search focus mt-15">
                <div class="ui left icon input swdh95">
                    <input class="prompt srch_explore @error('password') is-invalid @enderror" type="password" required name="password" placeholder="Enter your password" id="myPassword">
                    <i class="uil uil-key-skeleton-alt icon icon2"></i>
                </div>
                {!! $errors->first('password', '<div class="invalid-feedback">:message</div>') !!}
            </div>
            <div class="ui form mt-10 checkbox_sign">
                <div class="inline field">
                    <div class="ui checkbox mncheck">
                        <input type="checkbox" tabindex="0" class="hidden" id="showPassword" onchange="eyePassword()">
                        <label class="text-muted">Show Password</label>
                    </div>
                </div>
            </div>
            <div class="ui search focus mt-15">
                {!! Captcha::display() !!}
                @error('g-recaptcha-response')
                    <small class="text-danger" role="alert">{{ $message }}</small>
                @enderror
            </div>
            <div class="mb-3">
                <button class="btn btn-block login-btn text-white" style="background: #004282 !important" type="submit" id="btn-submit">Login</button>
            </div>
        {!! Form::close() !!}
        <p class="mt-30">Or <a href="{{ url('password/reset') }}">Forgot Password</a></p>
        <p class="mb-0 mt-30">Don't have an account? <a href="{{ url('register') }}">Sign Up</a></p>
        <p class="mb-0 mt-6"><a href="{{ url('file-sharing-pinter-smpko') }}">File Sharing PiNTER SMKPO</a></p>
    </div>
    <div class="sign_footer"><img src="{{ asset('asse/images/logo.png') }}" height="20" alt="">@include('layouts.copyright')</div>
</div>
@endsection

@section('js')
<script type="text/javascript">
    function eyePassword() {
        var show = $('#showPassword').prop('checked');
        if (show) {
            document.getElementById('myPassword').type = "text";
        } else {
            document.getElementById('myPassword').type = "password";
        }
    }
</script>
@endsection