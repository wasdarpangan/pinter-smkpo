<div class="modal-dialog modal-lg">
    <div class="modal-content">
        <div class="modal-header">
            <h4 class="modal-title" id="exampleModalLabel">Detail Kegiatan</h4>
            <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
        <div class="modal-body">
            <dl class="thm-kv">
                <dt>Judul Kegiatan</dt>
                <dd>{{ $data->title }}</dd>
                <dt>Tanggal Kegiatan</dt>
                <dd>{{ IndonesianDate($data->start_date) }} s.d {{ IndonesianDate($data->end_date) }}</dd>
                <dt>Kategori</dt>
                <dd>{{ $data->category }}</dd>
                <dt>Deskripsi</dt>
                <dd>{!! nl2br(e($data->description)) !!}</dd>
                <dt>Dibuat Oleh</dt>
                <dd>
                    {{ $data->userCreated->name ?? '-' }}
                    <small class="d-block text-muted">{{ IndonesianDateTime($data->created_at) }}</small>
                </dd>
                @if ($data->updated_by)
                    <dt>Diperbarui Oleh</dt>
                    <dd>
                        {{ $data->userUpdated->name ?? '-' }}
                        <small class="d-block text-muted">{{ IndonesianDateTime($data->updated_at) }}</small>
                    </dd>
                @endif
            </dl>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
        </div>
    </div>
</div>
