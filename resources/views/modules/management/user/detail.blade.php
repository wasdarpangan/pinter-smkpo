<div class="modal-dialog modal-lg">
    <div class="modal-content">
        <div class="modal-header">
            <h4 class="modal-title" id="exampleModalLabel">Detail Pengguna</h4>
            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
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
                        <span class="font-weight-bold">Tipe</span>
                        <p>{{ $user->type }}</p>
                    </div>
                    @if ($user->type == 'Pengawas')
                        <div class="col-md-4">
                            <span class="font-weight-bold">NIP Pengawas</span>
                            <p>{{ $user->nip }}</p>
                        </div>
                    @else
                        <div class="col-md-4">
                            <span class="font-weight-bold">Tipe Pelaku Usaha</span>
                            <p>{{ $user->type_detail }}</p>
                        </div>
                    @endif
                    <div class="col-md-4">
                        <span class="font-weight-bold">Perusahaan</span>
                        <p>{{ $user->company_name }}</p>
                    </div>
                    <div class="col-md-4">
                        <span class="font-weight-bold">Jabatan</span>
                        <p>{{ $user->position }}</p>
                    </div>
                    <div class="col-md-4">
                        <span class="font-weight-bold">Surat Penugasan</span>
                        <p>{!! $user->file_letter_assignment ? '<a target="_blank" href="'.url('storage/'.$user->file_letter_assignment).'">File</a>' : '' !!}</p>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4">
                        <span class="font-weight-bold">Peran</span>
                        <p>{{ $user->role }}</p>
                    </div>
                    <div class="col-md-4">
                        <span class="font-weight-bold">No WA Terverifikasi</span>
                        <p>{{ $user->phone_number_verified_at ? 'Valid' : 'Belum' }}</p>
                    </div>
                    <div class="col-md-4">
                        <span class="font-weight-bold">Email Terverifikasi</span>
                        <p>{{ $user->email_verified_at ? 'Valid' : 'Belum' }}</p>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4">
                        <span class="font-weight-bold">Login Terakhir</span>
                        <p>{{ $user->last_login_at ? IndonesianDateTime($user->last_login_at).' WIB' : '-' }}</p>
                    </div>
                    <div class="col-md-4">
                        <span class="font-weight-bold">Status</span>
                        <p>{{ $user->status }}</p>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Tutup</button>
        </div>
    </div>
</div>
