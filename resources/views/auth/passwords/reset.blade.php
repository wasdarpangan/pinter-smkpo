@extends('layouts.auth')

@section('title', 'Forgot Password')

@section('content')
<div class="my-auto">
    <div>
        <h5 class="text-primary"> Atur Ulang Kata Sandi</h5>
        <p class="text-muted">Atur Ulang Kata Sandi dengan {{ config('app.name') }}.</p>
    </div>
    @if (session()->has('status'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <h5 class="alert-heading font-weight-bold"><i class="mdi mdi-close-thick me-1 mb-0"></i> Sukses!</h5>
            {!! session('status') !!}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    <div class="mt-4">
        {{ html()->form('POST', url('password/reset'))->attributes(['autocomplete' => 'off', 'id' => 'my-form'])->open() }}
        {{ html()->hidden('token', $token) }}
            <div class="mb-3">
                <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                <input type="email" class="form-control @error('email') is-invalid @enderror" name="email" id="email" placeholder="Masukkan email" value="{{ $email ?? old('email') }}">
                {!! $errors->first('email', '<div class="invalid-feedback">:message</div>') !!}
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Kata Sandi Baru <span class="text-danger">*</span></label>
                <div class="input-group auth-pass-inputgroup">
                    <input type="password" class="form-control @error('password') is-invalid @enderror" name="password" placeholder="Masukkan kata sandi baru Anda" aria-label="Password" aria-describedby="password-addon" id="password">
                    <button class="btn btn-light" type="button" id="password-addon"><i class="mdi mdi-eye-outline"></i></button>
                    {!! $errors->first('password', '<div class="invalid-feedback">:message</div>') !!}
                </div>
            </div>
            <div class="mb-3">
                <label for="password-confirm" class="form-label">Konfirmasi Kata Sandi Baru <span class="text-danger">*</span></label>
                <div class="input-group auth-pass-inputgroup">
                    <input type="password" class="form-control @error('password_confirmation') is-invalid @enderror" name="password_confirmation" placeholder="Masukkan konfirmasi kata sandi baru Anda" aria-label="PasswordConfirm" aria-describedby="password-addon-confirm" id="password-confirm">
                    <button class="btn btn-light" type="button" id="password-addon-confirm"><i class="mdi mdi-eye-outline"></i></button>
                    {!! $errors->first('password_confirmation', '<div class="invalid-feedback">:message</div>') !!}
                </div>
            </div>
            <div class="text-end">
                <button class="btn btn-primary w-md waves-effect waves-light" type="submit" id="btn-submit">Atur Ulang Kata Sandi</button>
            </div>
        {{ html()->closeModelForm() }}
    </div>
</div>
@endsection

@section('js')
<script type="text/javascript">
    const togglePassword = document.querySelector("#password-addon-confirm");
    const password = document.querySelector("#password-confirm");

    togglePassword.addEventListener("click", function () {
        // toggle the type attribute
        const type = password.getAttribute("type") === "password" ? "text" : "password";
        password.setAttribute("type", type);
        // toggle the eye icon
        if (type == "text") {
            $("#password-addon-confirm").html('<i class="mdi mdi-eye-off-outline"></i>');
        } else {
            $("#password-addon-confirm").html('<i class="mdi mdi-eye-outline"></i>');
        }
    });
</script>
@endsection