<div class="modal-dialog modal-lg">
    <div class="modal-content">
        <div class="modal-header">
            <h4 class="modal-title" id="exampleModalLabel">Verifikasi Pengguna</h4>
            <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
        {{ html()->form('POST', url('management/user/verification'))->attributes(['id' => 'my-form'])->open() }}
        {{ html()->hidden('id', $user->id) }}
        <div class="modal-body">
            <div class="thm-detail-grid mb-3">
                <dl class="thm-kv">
                    <dt>Email</dt>
                    <dd>{{ $user->email }}</dd>
                    <dt>Nama Pengguna</dt>
                    <dd>{{ $user->name }}</dd>
                    <dt>NIK</dt>
                    <dd>{{ $user->nik }}</dd>
                    <dt>No WA</dt>
                    <dd>{{ $user->phone_number }}</dd>
                    <dt>Alamat</dt>
                    <dd>{{ $user->address }}</dd>
                </dl>
                <dl class="thm-kv">
                    <dt>Perusahaan</dt>
                    <dd>{{ $user->company_name }}</dd>
                    <dt>Peran</dt>
                    <dd>{{ $user->role }}</dd>
                    <dt>Status</dt>
                    <dd>{{ $user->status }}</dd>
                    <dt>Waktu Registrasi</dt>
                    <dd>{{ $user->created_at ? IndonesianDateTime($user->created_at).' WIB' : '-' }}</dd>
                    <dt>Surat Penugasan</dt>
                    <dd>
                        @if ($user->file_letter_assignment)
                            <a href="{{ route('file.letter', ['user' => $user->id]) }}" class="btn btn-sm btn-info" target="_blank" rel="noopener">Lihat File</a>
                        @else
                            <span class="thm-badge thm-badge--danger">Tidak ada dokumen</span>
                        @endif
                    </dd>
                </dl>
            </div>
            <div class="thm-field mb-0">
                <label class="thm-field__label" for="verification-status">Hasil Verifikasi <span class="thm-field__req">*</span></label>
                {{ html()->select('status', ['Ditolak' => 'Ditolak', 'Diterima' => 'Diterima'], null)->attributes(['class' => 'custom-select', 'id' => 'verification-status', 'required'])->placeholder('Pilih hasil verifikasi') }}
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
            <button class="btn btn-primary" type="submit" id="btn-submit">Simpan</button>
        </div>
        {{ html()->closeModelForm() }}
    </div>
</div>

<script type="text/javascript">
    $(function() {
        $("#my-form").submit(function (e) {
            $("#btn-submit").attr('disabled', true);
            $('#btn-submit').html('<span class="spinner-border spinner-border-sm mr-2" role="status" aria-hidden="true"></span> Loading...');
            return true;
        });
    });
</script>
