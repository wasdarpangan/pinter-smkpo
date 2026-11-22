<div class="modal-dialog modal-lg">
    <div class="modal-content">
        <div class="modal-header">
            <h4 class="modal-title" id="exampleModalLabel">Detail Kuis</h4>
            <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
        <div class="modal-body text-left">
            <dl class="thm-kv">
                <dt>Judul Pembelajaran</dt>
                <dd>{{ $course->title }}</dd>
                <dt>Judul Kuis</dt>
                <dd>{{ $data->title }}</dd>
                <dt>Kategori</dt>
                <dd>{{ $data->category }}</dd>
                <dt>Durasi</dt>
                <dd>{{ $data->duration }} Detik</dd>
                <dt>Skor Minimal</dt>
                <dd>{{ $data->score_min }}</dd>
                <dt>Total Soal</dt>
                <dd>{{ $data->total_soal }}</dd>
                <dt>Dibuat oleh</dt>
                <dd>{{ $data->userCreated?->name ?? '-' }}<small class="d-block text-muted">{{ IndonesianDateTime($data->created_at) }}</small></dd>
                @if ($data->updated_by)
                    <dt>Diperbarui oleh</dt>
                    <dd>{{ $data->userUpdated?->name ?? '-' }}<small class="d-block text-muted">{{ IndonesianDateTime($data->updated_at) }}</small></dd>
                @endif
            </dl>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
        </div>
    </div>
</div>
