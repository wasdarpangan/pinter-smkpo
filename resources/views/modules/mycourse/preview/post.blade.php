@extends('layouts.course')

@section('title', 'Materi Pembelajaran')

@section('content')
<div class="_215b15">
    <div class="container">
        <div class="row">
            <div class="col-lg-12">	
                <div class="title125">						
                    <div class="titleleft">					
                        <div class="ttl121">
                            <i class="uil uil-database-alt"></i> {{$cu->course->title}}
                        </div>
                    </div>
                </div>											
                <div class="title126">	
                    <h2>Preview Pre</h2>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="faq1256">
    <div class="container">
        <div class="row">
            @include('layouts.notification')
            <div class="col-lg-4 col-md-6">
                <div class="certi_form rght1528">
                    <div class="test_timer_bg">
                        <ul class="test_timer_left">
                            <li>
                                <div class="timer_time">
                                    <h4>{{count($questions)}}</h4>
                                    <p>Soal</p>
                                </div>
                            </li>
                            <li>
                                <div class="timer_time">
                                    <h4 id="timer"></h4>
                                    <p>Sisa Waktu</p>
                                </div>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="col-lg-7 col-md-6" style="min-height: 50vh;">
                <div class="certi_form">
                    <div class="all_ques_lest">
                        @foreach ( $questions as $key=>$item )
                            <div class="ques_item">
                                <div class="ques_title">
                                    <span>Soal {{$item->order}} :-</span>
                                    {{$item->question_label}}
                                </div>
                                @foreach (json_decode($item->answers, true) as $keys => $answer)
                                    <div class="col-md-6">
                                        <div class="i-checks mb-3"><label> <input type="radio" name="option{{$item->order}}" value="{{ $answer['order'] }}" {{ ($answer['order'] == $item->user_answer) ? 'checked' : '' }}><i></i>&nbsp;&nbsp; {{ getAlphabetFromNumber($answer['order']) }}. {{ $answer['label'] }} </label></div>
                                    </div>
                                @endforeach                                
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('css')
    <link href="{{ asset('asse/vendor/iCheck/custom.css') }}" rel="stylesheet">
@endsection

@section('js')
    <script src="{{ asset('asse/vendor/iCheck/icheck.min.js') }}"></script>
    <script type="text/javascript">
       $(document).ready(function() {
            $('body').bind('cut copy', function(e) {
              e.preventDefault();
            });
            $("body").on("contextmenu", function(e) {
                return false;
            });
            $('.i-checks').iCheck({
                checkboxClass: 'icheckbox_square-green',
                radioClass: 'iradio_square-green',
            });
            var timer = {{ isset($cu->time_post) ? $cu->time_post : 0 }};
            minutes = parseInt(timer / 60, 10)
            seconds = parseInt(timer % 60, 10);
            minutes = minutes < 10 ? '0' + minutes : minutes;
            seconds = seconds < 10 ? '0' + seconds : seconds;
            $('#timer').html(minutes + ':' + seconds);
        });
    </script>
@endsection
