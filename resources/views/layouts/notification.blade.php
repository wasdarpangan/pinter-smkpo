<div class="col-lg-12">
    @if (session()->has('success'))
        <div class="alert alert-success alert-dismissible fade show text-left mb-4" role="alert">
            <h3 class="alert-heading mb-1">Sukses!</h3>
            {!! session('success') !!}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif
    @if (session()->has('failed'))
        <div class="alert alert-danger alert-dismissible fade show text-left mb-4" role="alert">
            <h3 class="alert-heading mb-1">Gagal!</h3>
            {!! session('failed') !!}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif
    @if (session()->has('warning'))
        <div class="alert alert-warning alert-dismissible fade show text-left mb-4" role="alert">
            <h3 class="alert-heading mb-1">Peringatan!</h3>
            {!! session('warning') !!}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif
</div>
