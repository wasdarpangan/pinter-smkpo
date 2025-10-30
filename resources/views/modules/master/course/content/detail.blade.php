<div class="modal-dialog modal-lg">
    <div class="modal-content">
        <div class="modal-header">
            <h4 class="modal-title" id="exampleModalLabel">Detail Sub Pembelajaran</h4>
            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
        <div class="modal-body">
            <div class="new-section-block">
                <div class="row">
                    <div class="col-md-12">
                        <span class="font-weight-bold">Judul Pembelajaran Utama</span>
                        <p>{{ $course->title }}</p>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <span class="font-weight-bold">Urutan</span>
                        <p>{{ $data->order }}</p>
                    </div>
                    <div class="col-md-6">
                        <span class="font-weight-bold">Judul Sub Pembelajaran</span>
                        <p>{{ $data->title }}</p>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-12">
                        <span class="font-weight-bold">Deskripsi</span>
                        <p><?php echo nl2br($data->description) ?></p>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <span class="font-weight-bold">Image</span>
                        <p><img src="{{ url('storage/'.$data->image) }}" alt="Thumbnail" height="100"></p>
                    </div>
                    <div class="col-md-6">
                        <span class="font-weight-bold">Kategori</span>
                        <p>{{ $data->category->label }}</p>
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
