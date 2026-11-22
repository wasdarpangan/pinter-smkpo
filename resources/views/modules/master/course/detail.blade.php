<div class="modal-dialog modal-lg">
    <div class="modal-content">
        <div class="modal-header">
            <h4 class="modal-title" id="exampleModalLabel">Detail Pembelajaran</h4>
            <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
        <div class="modal-body">
            <div class="thm-detail-grid">
                <dl class="thm-kv">
                    <dt>Judul Pembelajaran</dt>
                    <dd>{{ $data->title }}</dd>
                    <dt>Urutan</dt>
                    <dd>{{ $data->order }}</dd>
                    <dt>Jenis Pembelajaran</dt>
                    <dd>{{ $data->type_label }}</dd>
                    <dt>Kategori</dt>
                    <dd>{{ $data->category?->label ?? '-' }}</dd>
                    <dt>Deskripsi</dt>
                    <dd>{!! nl2br(e($data->description)) !!}</dd>
                </dl>
                <dl class="thm-kv">
                    <dt>Gambar</dt>
                    <dd><img src="{{ url('storage/'.$data->image) }}" alt="Gambar sampul {{ $data->title }}" class="rounded" style="max-width: 100%; height: 100px; object-fit: cover;"></dd>
                    <dt>Dibuat Oleh</dt>
                    <dd>{{ $data->userCreated?->name ?? '-' }}<small class="d-block text-muted">{{ IndonesianDateTime($data->created_at) }}</small></dd>
                    @if ($data->updated_by)
                        <dt>Diperbarui Oleh</dt>
                        <dd>{{ $data->userUpdated?->name ?? '-' }}<small class="d-block text-muted">{{ IndonesianDateTime($data->updated_at) }}</small></dd>
                    @endif
                </dl>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Tutup</button>
        </div>
    </div>
</div>
