<div class="modal-dialog modal-lg">
    <div class="modal-content">
        <div class="modal-header">
            <h4 class="modal-title" id="exampleModalLabel">Detail Pengguna</h4>
            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
        {{ html()->form('POST', url('management/user/verification'))->attributes(['id' => 'my-form'])->open() }}
        {{ html()->hidden('id', $user->id) }}
        <div class="modal-body">
            <div class="new-section-block">
                <div class="row">
                    <div class="col-md-4">
                        <span class="font-weight-bold">Email</span>
                        <p>{{ $user->email }}</p>
                    </div>
                    <div class="col-md-4">
                        <span class="font-weight-bold">Nama Pengguna</span>
                        <p>{{ $user->name }}</p>
                    </div>
                    <div class="col-md-4">
                        <span class="font-weight-bold">NIK</span>
                        <p>{{ $user->nik }}</p>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4">
                        <span class="font-weight-bold">No WA</span>
                        <p>{{ $user->phone_number }}</p>
                    </div>
                    <div class="col-md-4">
                        <span class="font-weight-bold">Alamat</span>
                        <p>{{ $user->address }}</p>
                    </div>
                    <div class="col-md-4">
                        <span class="font-weight-bold">Perusahaan</span>
                        <p>{{ $user->company_name }}</p>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4">
                        <span class="font-weight-bold">Peran</span>
                        <p>{{ $user->role }}</p>
                    </div>
                    <div class="col-md-4">
                        <span class="font-weight-bold">Status</span>
                        <p>{{ $user->status }}</p>
                    </div>
                    <div class="col-md-4">
                        <span class="font-weight-bold">Waktu Registrasi</span>
                        <p>{{ $user->created_at ? IndonesianDateTime($user->created_at).' WIB' : '-' }}</p>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4">
                        <span class="font-weight-bold">Dokumen Surat Penugasan</span>
                        <p>
                            @if ($user->file_letter_assignment)
                                <a href="{{ url('storage/'.$user->file_letter_assignment) }}" class="btn btn-sm btn-success mt-2" target="_blank">Lihat File</a>
                            @else
                                <span class="badge badge-danger mt-2">Tidak ada dokumen</span>
                            @endif
                        </p>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label font-weight-bold">Hasil Verifikasi <span class="text-danger">*</span></label>
                        {{ html()->select('status', ['Ditolak' => 'Ditolak', 'Diterima' => 'Diterima'], null)->attributes(['class' => 'form-control', 'required'])->placeholder('Choose please..') }}
                    </div>
                </div>
                <div class="row mt-4">
                    <div class="col-md-12">
                        <button class="btn btn-danger" type="submit" id="btn-submit">Kirim</button>
                    </div>
                </div>
            </div>
        </div>
        {{ html()->closeModelForm() }}
        <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Tutup</button>
        </div>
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
