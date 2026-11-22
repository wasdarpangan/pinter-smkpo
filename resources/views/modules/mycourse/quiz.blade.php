@extends('layouts.app')

@section('title', 'Kuis')

@section('content')
@php($answered = $questions->filter(fn ($q) => (bool) $q->user_answer)->count())
<div class="dsb mc mc-exam">
    <div class="mc-head">
        <div>
            <h2 class="thm-page-header__title"><i class="uil uil-file-check-alt" aria-hidden="true"></i> Kuis</h2>
            <p class="thm-page-header__subtitle">{{ optional($lecture->course)->title }}</p>
        </div>
    </div>

    <div class="row">@include('layouts.notification')</div>

    <div class="mc-exam__grid">
        <aside class="mc-exam__side">
            <div class="dsb-card mc-exam__timer" id="widget-timer">
                <span class="mc-exam__timer-label"><i class="uil uil-clock" aria-hidden="true"></i> Waktu tersisa</span>
                <span class="mc-exam__time" id="time" role="timer" aria-live="off"></span>
            </div>
            <div class="dsb-card">
                <div class="mc-exam__nav-head">
                    <h3 class="dsb-section__title">Soal</h3>
                    <span class="dsb-course__meta">{{ $answered }} dari {{ count($questions) }} dijawab</span>
                </div>
                <nav class="mc-exam__nav" aria-label="Daftar soal">
                    @foreach ($questions as $item)
                        @php($isAnswered = (bool) $item->user_answer)
                        <a href="{{ url('mycourse/quiz?id='.$lecture->id.'&order='.$item->order) }}" class="mc-exam__num {{ $isAnswered ? 'is-answered' : '' }} {{ $item->id == $question->id ? 'is-current' : '' }}" @if ($item->id == $question->id) aria-current="step" @endif aria-label="Soal {{ $item->order }}{{ $isAnswered ? ', sudah dijawab' : ', belum dijawab' }}">{{ $item->order }}</a>
                    @endforeach
                </nav>
                <ul class="mc-exam__legend">
                    <li><span class="mc-exam__swatch is-answered" aria-hidden="true"></span> Sudah dijawab</li>
                    <li><span class="mc-exam__swatch" aria-hidden="true"></span> Belum dijawab</li>
                    <li><span class="mc-exam__swatch is-current" aria-hidden="true"></span> Soal ini</li>
                </ul>
            </div>
        </aside>

        <div class="dsb-card mc-exam__card">
            {{ html()->form('POST', url('mycourse/answer_save'))->attributes(['id' => 'my-form'])->open() }}
            {{ html()->hidden('cu_id', $lecture->id) }}
            {{ html()->hidden('cuq_id', $question->id) }}
            {{ html()->hidden('category', $quiz->category) }}
            {{ html()->hidden('quiz_time', null)->attributes(['id' => 'quiz_time']) }}
            <p class="mc-exam__counter">Soal {{ $question->order }} dari {{ count($questions) }}</p>
            <fieldset class="mc-exam__question">
                <legend class="mc-exam__label">{{ $question->question_label }} ?</legend>
                <div class="mc-exam__options">
                    @foreach (json_decode($question->answers, true) as $answer)
                        <label class="mc-exam__option">
                            <input type="radio" name="option" value="{{ $answer['order'] }}" {{ ($answer['order'] == $question->user_answer) ? 'checked' : '' }}>
                            <span class="mc-exam__letter">{{ getAlphabetFromNumber($answer['order']) }}</span>
                            <span class="mc-exam__text">{{ $answer['label'] }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
            @error('option')
                <p class="text-danger mb-0" role="alert">{{ $message }}</p>
            @enderror
            <div class="mc-exam__actions">
                <a class="btn btn-secondary" href="javascript:void(0)" onclick="history.back();return false;"><i class="uil uil-arrow-left" aria-hidden="true"></i> Kembali</a>
                @if ($question->order == count($questions))
                    <button type="submit" class="btn btn-primary" id="btn-submit"><i class="uil uil-check" aria-hidden="true"></i> Submit Jawaban</button>
                @else
                    <button type="submit" class="btn btn-primary" id="btn-submit">Simpan dan Selanjutnya <i class="uil uil-arrow-right" aria-hidden="true"></i></button>
                @endif
            </div>
            {{ html()->closeModelForm() }}
        </div>
    </div>
</div>
@endsection

@section('css')
    <link href="{{ asset('css/mycourse.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.19/dist/sweetalert2.min.css">
@endsection

@section('js')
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
                            // The server keeps the exam time; never count beyond what it reports.
                            if (data && typeof data.remaining === 'number' && data.remaining < timer) {
                                timer = data.remaining;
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