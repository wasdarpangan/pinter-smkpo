<div class="modal-dialog modal-lg">
    <div class="modal-content">
        <div class="modal-header">
            <h4 class="modal-title" id="exampleModalLabel">Detail Sub Pembelajaran</h4>
            <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
        <div class="modal-body text-left">
            <dl class="thm-kv">
                <dt>Pembelajaran Utama</dt>
                <dd>{{ $course->title }}</dd>
                <dt>Urutan</dt>
                <dd>{{ $data->order }}</dd>
                <dt>Judul Sub Pembelajaran</dt>
                <dd>{{ $data->title }}</dd>
                <dt>Deskripsi</dt>
                <dd>{!! nl2br(e($data->description)) !!}</dd>
                <dt>Gambar</dt>
                <dd>@if ($data->image)<img src="{{ url('storage/'.$data->image) }}" alt="Gambar sub pembelajaran" height="100" class="rounded">@else - @endif</dd>
                <dt>Kategori</dt>
                <dd>{{ $data->category?->label ?? '-' }}</dd>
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
