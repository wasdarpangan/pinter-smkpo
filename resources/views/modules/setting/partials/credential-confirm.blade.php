{{--
    Konfirmasi password sebelum kredensial SMTP/WatZap/SIASN disimpan atau dihapus.
    Parameter: $set ('SMTP' / 'WatZap' / 'SIASN'), $clearUrl, $hasStoredCredentials.
    Password diketik di dialog (input tanpa name), lalu disalin ke input tersembunyi
    current_password pada form yang dikirim. Server tetap memeriksa ulang.
--}}
@if ($hasStoredCredentials)
<form method="POST" action="{{ $clearUrl }}" id="clear-credentials-form" class="d-none">
    @csrf
    <input type="hidden" name="current_password" value="">
</form>
@endif

<button type="button" class="d-none" id="credential-confirm-open" data-toggle="modal" data-target="#credential-confirm-modal" aria-hidden="true" tabindex="-1"></button>
<div class="modal fade" id="credential-confirm-modal" tabindex="-1" role="dialog" aria-labelledby="credential-confirm-title" aria-hidden="true"
     data-set="{{ $set }}" data-open="{{ $errors->has('current_password') ? (session('credential_dialog') === 'clear' ? 'clear' : 'save') : '' }}">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="credential-confirm-title">Konfirmasi password</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p class="mb-3" data-mode-text="save">Anda akan mengubah kredensial {{ $set }}. Masukkan password akun Anda untuk melanjutkan.</p>
                <p class="mb-3 d-none" data-mode-text="clear">Anda akan menghapus isian kredensial {{ $set }} di halaman ini, sehingga aplikasi memakai environment. Masukkan password akun Anda untuk melanjutkan.</p>
                <label for="credential-confirm-password" class="thm-field__label">Password akun Anda</label>
                <input type="password" id="credential-confirm-password" class="form-control {{ $errors->has('current_password') ? 'is-invalid' : '' }}" autocomplete="current-password">
                @error('current_password')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
                <small class="form-text text-muted">Semua Super Admin akan menerima email pemberitahuan tentang perubahan ini.</small>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" id="credential-confirm-submit"><span data-mode-text="save">Konfirmasi</span><span data-mode-text="clear" class="d-none">Hapus isian kredensial</span></button>
            </div>
        </div>
    </div>
</div>
