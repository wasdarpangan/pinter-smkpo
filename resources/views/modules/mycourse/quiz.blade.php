@extends('layouts.app')

@section('title', 'Kuis')

@section('content')
<div class="row">
    <div class="col-lg-12 mb-30"> 
        <h2 class="st_title mb-0"><i class="uil uil-database-alt"></i> Kuis</h2>
    </div>
    @include('layouts.notification')
    <div class="col-md-3" style="min-height: 80vh;">
        <div class="top_countries">
            <div class="statement_content" id="widget-timer" style="padding: 10px;">
                <div class="timer_time mt-3">
                    <h4 id="time"></h4>
                    <p>Waktu tersisa</p>
                </div>
            </div>
        </div>
        <div class="top_countries">
            <div class="statement_content" style="padding: 10px;">
                <div class="ibox">
                    <div class="ibox-content">
                        <h4 class="text-center">Soal</h4>
                        <div class="flags text-center">
                            @foreach ($questions as $key => $item)
                                <a href="{{ url('mycourse/quiz?id='.$lecture->id.'&order='.$item->order) }}"><img src="https://ui-avatars.com/api/?background={{ ($item->user_answer) ? '28a745' : 'ed5565' }}&color=fff&size=30&name={{ $item->order }}" class="mb-1 mr-1" alt="flag"></a>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>  
    <div class="col-md-9">
        <div class="top_countries">
            {{ html()->form('POST', url('mycourse/answer_save'))->attributes(['id' => 'my-form'])->open() }}
            {{ html()->hidden('cu_id', $lecture->id) }}
            {{ html()->hidden('cuq_id', $question->id) }}
            {{ html()->hidden('category', $quiz->category) }}
            {{ html()->hidden('quiz_time', null)->attributes(['id' => 'quiz_time']) }}
            <div class="statement_content" style="padding: 20px;">
                <div class="row">
                    <div class="col-md-1">
                        <img alt="image" src="https://ui-avatars.com/api/?rounded=true&background=0275d8&color=fff&size=48&name={{ $question->order }}">
                    </div>
                    <div class="col-md-11">
                        <h2>{{ $question->question_label }} ?</h2>
                    </div>
                </div>
                <hr class="mt-4 mb-4">
                <div class="row">
                    @foreach (json_decode($question->answers, true) as $key => $answer)
                        <div class="col-md-6">
                            <div class="i-checks mb-3"><label> <input type="radio" name="option" value="{{ $answer['order'] }}" {{ ($answer['order'] == $question->user_answer) ? 'checked' : '' }}><i></i>&nbsp;&nbsp; {{ getAlphabetFromNumber($answer['order']) }}. {{ $answer['label'] }} </label></div>
                        </div>
                    @endforeach
                </div>
                <div class="row">
                    <div class="col-md-6">
                        {!! $errors->first('option', '<p class="text-danger">:message</p>') !!}
                    </div>
                </div>
                <div class="row mt-4">
                    <div class="col-md-12">
                        <span class="float-right">
                            <a class="btn btn-danger text-white" href="javascript:void(0)" onclick="history.back();return false;"><i class="fa fa-arrow-left mr-1"></i> Kembali</a>
                            @if ($question->order == count($questions))
                                <button type="submit" class="btn btn-primary" id="btn-submit"><i class="fa fa-save mr-1"></i> Submit Jawaban</button>
                            @else
                                <button type="submit" class="btn btn-primary" id="btn-submit"><i class="fa fa-arrow-right mr-1"></i> Simpan dan Selanjutnya</button>
                            @endif
                        </span>
                    </div>
                </div>
            </div>
            {{ html()->closeModelForm() }}
        </div>
    </div>            
</div>
@endsection

@section('css')
    <link href="{{ asset('asse/css/style.css') }}" rel="stylesheet">
    <link rel="stylesheet" type="text/css" href="{{ asset('asse/vendor/semantic/semantic.min.css') }}"> 
    <link href="{{ asset('asse/vendor/iCheck/custom.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.19/dist/sweetalert2.min.css">
@endsection

@section('js')
    <script src="{{ asset('asse/vendor/iCheck/icheck.min.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.19/dist/sweetalert2.all.min.js"></script>
    <script type="text/javascript">
        const swalWithBootstrapButtons = Swal.mixin({
            customClass: {
                confirmButton: 'btn btn-success mb-2',
                cancelButton: 'btn btn-outline-danger mr-2 mb-2'
            },
            allowOutsideClick: false,
            buttonsStyling: false
        });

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

            var display = document.querySelector('#time');
            var timer = {{ $remaining_time }};
            setInterval(function () {
                minutes = parseInt(timer / 60, 10)
                seconds = parseInt(timer % 60, 10);

                minutes = minutes < 10 ? '0' + minutes : minutes;
                seconds = seconds < 10 ? '0' + seconds : seconds;

                if (timer >= 0) {
                    display.textContent = minutes + ':' + seconds;
                }
                $('#quiz_time').val(timer);

                if (timer == 60) {
                    $('#widget-timer').addClass('pulse');
                }

                if (timer >= 0 && timer % 10 == 1) { // update waktu tiap 10 detik
                    $.ajax({
                        type: 'POST',
                        url: '{{ url('mycourse/remaining_time_update') }}',
                        data: {
                            id: '{{ $lecture->id }}',
                            category: '{{ $quiz->category }}',
                            time: $('#quiz_time').val()
                        },
                        success: function(data) {
                        },
                        error: function(exception) {
                            swalWithBootstrapButtons.fire({
                                title: 'Gagal',
                                text: 'Error, '+exception.statusText,
                                icon: 'error',
                            });
                        }
                    });
                }

                if (timer == 0) {
                    $.ajax({
                        type: 'POST',
                        url: '{{ url('mycourse/auto_submit') }}',
                        data: { 
                            id: '{{ $lecture->id }}',
                            quiz_id: '{{ $quiz->id }}',
                            time: 0
                        },
                        success: function(data){
                            if (data.status == true) {
                                swalWithBootstrapButtons.fire({
                                    title: 'Selamat!',
                                    text: 'Nilai Quiz Anda : '+data.score,
                                    icon: 'success',
                                    allowOutsideClick: false,
                                }).then(function (result) {
                                    if (result.value) {
                                        location.href = data.link;
                                    }
                                });
                            } else {
                                window.close();
                            }
                        },
                        error: function(exception) {
                            swalWithBootstrapButtons.fire({
                                title: 'Gagal',
                                text: 'Error, '+exception.statusText,
                                icon: 'error',
                            });
                        }
                    });
                }
                
                timer--;
            }, 1000); // 1 detik
        });
    </script>
@endsection