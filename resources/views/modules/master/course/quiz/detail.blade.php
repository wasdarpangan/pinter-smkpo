<div class="modal-dialog modal-lg">
    <div class="modal-content">
        <div class="modal-header">
            <h4 class="modal-title" id="exampleModalLabel">Detail Kuis</h4>
            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
        <div class="modal-body">
            <div class="new-section-block">
                <div class="row">
                    <div class="col-md-6">
                        <span class="font-weight-bold">Judul Pembelajaran</span>
                        <p>{{ $course->title }}</p>
                    </div>
                    <div class="col-md-6">
                        <span class="font-weight-bold">Judul Kuis</span>
                        <p>{{ $data->title }}</p>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <span class="font-weight-bold">Kategori</span>
                        <p>{{ $data->category }}</p>
                    </div>
                    <div class="col-md-6">
                        <span class="font-weight-bold">Durasi</span>
                        <p>{{ $data->duration }} Detik</p>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <span class="font-weight-bold">Skor Minimal</span>
                        <p>{{ $data->score_min }}</p>
                    </div>
                    <div class="col-md-6">
                        <span class="font-weight-bold">Total Soal</span>
                        <p>{{ $data->total_soal }}</p>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <span class="font-weight-bold">Dibuat Oleh</span>
                        <p>
                            {{ $data->userCreated->name }}<br>
                            <small>{{ IndonesianDateTime($data->created_at) }}</small>
                        </p>
                    </div>
                    @if ($data->updated_by)
                        <div class="col-md-6">
                            <span class="font-weight-bold">Diperbarui Oleh</span>
                            <p>
                                {{ $data->userUpdated->name }}<br>
                                <small>{{ IndonesianDateTime($data->updated_at) }}</small>
                            </p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Tutup</button>
        </div>
    </div>
</div>
