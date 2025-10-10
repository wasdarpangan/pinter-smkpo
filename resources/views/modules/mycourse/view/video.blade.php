<video data-ckin="compact" poster="https://images.pexels.com/photos/247819/pexels-photo-247819.jpeg?auto=compress&cs=tinysrgb&w=800" src="{{ url('storage/') }}/{{ $item->file }}" data-ckin="default" data-overlay="1"></video>

@section('css')
    <link href="{{ asset('asse/vendor/Ckin-Video-Player/css/ckin.css') }}" rel="stylesheet">
@endsection

@section('js')
    <script src="{{ asset('asse/vendor/Ckin-Video-Player/js/ckin.js') }}"></script>
@endsection