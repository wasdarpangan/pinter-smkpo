{{-- Materi bersifat private dan tidak disediakan untuk diunduh (deterrent: tanpa tombol download dan menu klik kanan). --}}
<video data-ckin="compact" poster="https://images.pexels.com/photos/247819/pexels-photo-247819.jpeg?auto=compress&cs=tinysrgb&w=800" src="{{ url('mycourse/file?cuc_id='.$item->id) }}" data-ckin="default" data-overlay="1" controlsList="nodownload noremoteplayback" disablePictureInPicture disableRemotePlayback oncontextmenu="return false;" preload="metadata"></video>

@section('css')
    @parent
    <link href="{{ asset('asse/vendor/Ckin-Video-Player/css/ckin.css') }}" rel="stylesheet">
@endsection

@section('js')
    <script src="{{ asset('asse/vendor/Ckin-Video-Player/js/ckin.js') }}"></script>
    <script>
        // Menu klik kanan juga dimatikan pada player (bukan hanya elemen video).
        document.addEventListener('contextmenu', function (event) {
            if (event.target.closest && event.target.closest('.statement_content video, .statement_content .ckin__player')) {
                event.preventDefault();
            }
        });
    </script>
@endsection
