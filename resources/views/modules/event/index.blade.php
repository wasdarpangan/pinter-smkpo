@extends('layouts.app')

@section('title', 'Kalender Acara')

@section('content')
<div class="row">
    <div class="col-lg-12 mb-30"> 
        <h2 class="st_title mb-0"><i class="uil uil-calendar-alt"></i> Kalender Acara</h2>
    </div>
    @include('layouts.notification')
    <div class="col-lg-12" style="min-height: 80vh;">
        <div class="top_countries">
            <div class="top_countries_title">
                <h2>Kalender Acara Aplikasi {{ config('app.name') }}</h2>
            </div>
            <div class="statement_content">
                <div id="calendar-container">
                    <div id="calendar"></div>
                </div>
            </div>
        </div>
    </div>            
</div>
@endsection

@section('css')
    <link rel="stylesheet" href="{{ asset('asse/vendor/fullcalendar/fullcalendar.bundle.css') }}">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.19/dist/sweetalert2.min.css">
@endsection

@section('js')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.18.1/moment.min.js"></script>
    <script src="{{ asset('asse/vendor/fullcalendar/fullcalendar.bundle.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.19/dist/sweetalert2.all.min.js"></script>
    <script type="text/javascript">
        const swalWithBootstrapButtons = Swal.mixin({
            customClass: {
                confirmButton: 'btn btn-success mb-2',
                cancelButton: 'btn btn-outline-danger mr-2 mb-2'
            },
            buttonsStyling: false
        });

        function formatDate(value) {
            var p = String(value).split('-');
            return new Date(p[0], p[1] - 1, p[2]).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
        }

        document.addEventListener('DOMContentLoaded', function() {
            var calendarEl = document.getElementById('calendar');
            var todayDate = moment().startOf("day");
            var TODAY = todayDate.format("YYYY-MM-DD");

            var calendar = new FullCalendar.Calendar(calendarEl, {
                locale: "id",
                headerToolbar: {
                    left: "prev,next today",
                    center: "title",
                    right: "dayGridMonth,timeGridWeek,timeGridDay,listMonth"
                },

                height: 800,
                contentHeight: 780,
                aspectRatio: 3,  // see: https://fullcalendar.io/docs/aspectRatio

                nowIndicator: true,

                views: {
                    dayGridMonth: { buttonText: "Bulan" },
                    timeGridWeek: { buttonText: "Minggu" },
                    timeGridDay: { buttonText: "Hari" },
                    listMonth: { buttonText: "Daftar" }
                },

                initialView: "dayGridMonth",
                initialDate: TODAY,

                editable: false,
                dayMaxEvents: true, // allow "more" link when too many events
                navLinks: true,
                events: @json($data),

                eventClick: function(info) {
                    var props = info.event.extendedProps;
                    var period = formatDate(props.start_date);
                    if (props.end_date && props.end_date !== props.start_date) {
                        period += ' s.d. ' + formatDate(props.end_date);
                    }
                    // Judul dan deskripsi ditampilkan sebagai teks, bukan HTML.
                    var content = document.createElement('div');
                    content.style.whiteSpace = 'pre-line';
                    content.textContent = (props.description || '') + '\n\n' + period;
                    swalWithBootstrapButtons.fire({
                        titleText: info.event.title,
                        html: content,
                        icon: "info",
                    });
                }
            });

            calendar.render();
        });
    </script>
@endsection
