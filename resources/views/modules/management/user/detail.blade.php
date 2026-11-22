@php($tone = ['Aktif' => 'success', 'Pengajuan' => 'warning', 'Ditolak' => 'danger'][$user->status] ?? 'neutral')
<div class="modal-dialog modal-lg">
    <div class="modal-content">
        <div class="modal-header">
            <h4 class="modal-title" id="exampleModalLabel">Detail Pengguna</h4>
            <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
        <div class="modal-body">
            <div class="thm-detail-grid">
                <div>
                    <h5 class="thm-card__title">Akun</h5>
                    <dl class="thm-kv">
                        <dt>Email</dt>
                        <dd>{{ $user->email }}</dd>
                        <dt>No WA</dt>
                        <dd>{{ $user->phone_number }}</dd>
                        <dt>Peran</dt>
                        <dd>{{ $user->role }}</dd>
                        <dt>Status</dt>
                        <dd>@if ($user->status)<span class="thm-badge thm-badge--{{ $tone }}">{{ $user->status }}</span>@else - @endif</dd>
                        <dt>No WA Terverifikasi</dt>
                        <dd><span class="thm-badge thm-badge--{{ $user->phone_number_verified_at ? 'success' : 'neutral' }}">{{ $user->phone_number_verified_at ? 'Valid' : 'Belum' }}</span></dd>
                        <dt>Email Terverifikasi</dt>
                        <dd><span class="thm-badge thm-badge--{{ $user->email_verified_at ? 'success' : 'neutral' }}">{{ $user->email_verified_at ? 'Valid' : 'Belum' }}</span></dd>
                        <dt>Login Terakhir</dt>
                        <dd>{{ $user->last_login_at ? IndonesianDateTime($user->last_login_at).' WIB' : '-' }}</dd>
                    </dl>
                </div>
                <div>
                    <h5 class="thm-card__title">Data diri dan instansi</h5>
                    <dl class="thm-kv">
                        <dt>Nama Pengguna</dt>
                        <dd>{{ $user->name }}</dd>
                        <dt>NIK</dt>
                        <dd>{{ $user->nik }}</dd>
                        <dt>Alamat</dt>
                        <dd>{{ $user->address }}</dd>
                        <dt>Tipe</dt>
                        <dd>{{ $user->type }}</dd>
                        @if ($user->type == 'Pengawas')
                            <dt>NIP Pengawas</dt>
                            <dd>{{ $user->nip }}</dd>
                        @else
                            <dt>Tipe Pelaku Usaha</dt>
                            <dd>{{ $user->type_detail }}</dd>
                        @endif
                        <dt>Perusahaan</dt>
                        <dd>{{ $user->company_name }}</dd>
                        <dt>Jabatan</dt>
                        <dd>{{ $user->position }}</dd>
                        <dt>Surat Penugasan</dt>
                        <dd>
                            @if ($user->file_letter_assignment)
                                <a target="_blank" rel="noopener" href="{{ route('file.letter', ['user' => $user->id]) }}"><i class="uil uil-file-download" aria-hidden="true"></i> File</a>
                            @else
                                -
                            @endif
                        </dd>
                    </dl>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Tutup</button>
        </div>
    </div>
</div>
