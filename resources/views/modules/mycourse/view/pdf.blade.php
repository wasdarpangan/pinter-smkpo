@php
    // Materi bersifat private: file dibaca lewat route ber-auth, bukan /storage.
    $materialUrl = url('mycourse/file?cuc_id='.$item->id);
@endphp
<div class="d-flex justify-content-between align-items-center mb-3">
    <h6 class="mb-0">Dokumen</h6>
    <a href="{{ url('/pdf') }}?url={{ urlencode($materialUrl) }}" target="_blank" rel="noopener" class="btn btn-primary">Buka di Tab Baru</a>
</div>
<div class="embed-responsive" style="height: 80vh;">
    <iframe src="{{ url('/pdf') }}?url={{ urlencode($materialUrl) }}" style="width:100%;height:100%;border:0;" allowfullscreen></iframe>
</div>

@section('js')
@endsection
