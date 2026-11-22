@extends('layouts.app')
{{-- Redesigned page: keep it out of the global theme layer (public/css/theme.css). --}}
@section('redesigned', 'true')

@section('title', 'Kalender Acara')

@section('content')
<div class="row">
    @include('layouts.notification')
    <div class="col-12 dsb evc" id="evc" lang="id">
        <div class="evc-head">
            <div class="evc-head__text">
                <h2 class="evc-head__title"><i class="uil uil-calendar-alt" aria-hidden="true"></i> Kalender Acara</h2>
                <p class="evc-head__sub">Jadwal pelatihan, webinar, dan kegiatan {{ config('app.name') }}.</p>
                <p class="evc-head__today"><i class="uil uil-clock" aria-hidden="true"></i><span>Hari ini: {{ $todayLabel }} &middot; {{ $timezoneLabel }}</span></p>
            </div>
            <div class="evc-tabs" role="tablist" aria-label="Pilih tampilan">
                <button type="button" class="evc-tab is-active" role="tab" id="evc-tab-calendar" aria-controls="evc-panel-calendar" aria-selected="true" data-tab="calendar">Kalender</button>
                <button type="button" class="evc-tab" role="tab" id="evc-tab-agenda" aria-controls="evc-panel-agenda" aria-selected="false" tabindex="-1" data-tab="agenda">Agenda</button>
            </div>
        </div>

        @if (count($categories))
            <div class="evc-filter" role="group" aria-labelledby="evc-filter-label">
                <span class="evc-filter__label" id="evc-filter-label">Kategori:</span>
                <button type="button" class="evc-chip is-active" data-category="*" aria-pressed="true">Semua</button>
                @foreach ($categories as $category)
                    <button type="button" class="evc-chip" data-category="{{ $category['key'] }}" aria-pressed="false">
                        <span class="evc-dot evc-tone--{{ $category['tone'] }}" aria-hidden="true"></span>{{ $category['label'] }}
                    </button>
                @endforeach
            </div>
        @endif

        <noscript><p class="evc-empty">Aktifkan JavaScript untuk melihat kalender acara.</p></noscript>

        <div class="evc-panel" id="evc-panel-calendar" role="tabpanel" aria-labelledby="evc-tab-calendar" tabindex="-1">
            <div class="evc-layout">
                <section class="dsb-card evc-cal" aria-labelledby="evc-month">
                    <div class="evc-cal__head">
                        <h3 class="evc-cal__title" id="evc-month" aria-live="polite"></h3>
                        <div class="evc-cal__nav">
                            <button type="button" class="evc-btn evc-btn--soft" data-cal="today">Hari ini</button>
                            <button type="button" class="evc-btn evc-btn--icon" data-cal="prev" aria-label="Bulan sebelumnya"><i class="uil uil-angle-left" aria-hidden="true"></i></button>
                            <button type="button" class="evc-btn evc-btn--icon" data-cal="next" aria-label="Bulan berikutnya"><i class="uil uil-angle-right" aria-hidden="true"></i></button>
                        </div>
                    </div>
                    <div id="calendar"></div>
                    <p class="evc-note">Acara yang sudah lewat ditampilkan pudar. Pilih acara untuk melihat detailnya.<span class="evc-note__phone"> Ketuk tanggal untuk melihat acaranya.</span></p>
                </section>

                <aside class="dsb-card evc-upcoming" aria-labelledby="evc-upcoming-title">
                    <h3 class="evc-section-title" id="evc-upcoming-title">Acara mendatang</h3>
                    <p class="evc-section-sub">Mulai hari ini, urut tanggal terdekat</p>
                    <ul class="evc-list" id="evc-upcoming-list"></ul>
                    <a href="#agenda" class="evc-more" data-tab-target="agenda">Lihat semua di Agenda <span aria-hidden="true">&rarr;</span></a>
                </aside>
            </div>
        </div>

        <div class="evc-panel" id="evc-panel-agenda" role="tabpanel" aria-labelledby="evc-tab-agenda" tabindex="-1" hidden>
            <section class="dsb-card evc-agenda" aria-labelledby="evc-agenda-title">
                <div class="evc-agenda__head">
                    <div>
                        <h3 class="evc-section-title" id="evc-agenda-title">Agenda</h3>
                        <p class="evc-section-sub" id="evc-agenda-sub">Acara mulai hari ini, lintas bulan.</p>
                    </div>
                    <label class="evc-switch" for="evc-show-past">
                        <input type="checkbox" id="evc-show-past" class="evc-switch__input">
                        <span class="evc-switch__track" aria-hidden="true"></span>
                        <span class="evc-switch__text">Tampilkan acara yang sudah lewat</span>
                    </label>
                </div>
                <div id="evc-agenda-list"></div>
            </section>
        </div>

        <dialog class="evc-dialog" id="evc-dialog" aria-labelledby="evc-dialog-title">
            <div class="evc-dialog__box">
                <div class="evc-dialog__head">
                    <span class="evc-dialog__cat" id="evc-dialog-cat"></span>
                    <h3 class="evc-dialog__title" id="evc-dialog-title"></h3>
                    <button type="button" class="evc-dialog__x" data-close aria-label="Tutup"><i class="uil uil-times" aria-hidden="true"></i></button>
                </div>
                <dl class="evc-dialog__body">
                    <div class="evc-dialog__row">
                        <dt><span class="evc-dialog__icon" aria-hidden="true"><i class="uil uil-calendar-alt"></i></span>Tanggal</dt>
                        <dd id="evc-dialog-date"></dd>
                    </div>
                    <div class="evc-dialog__row">
                        <dt><span class="evc-dialog__icon" aria-hidden="true"><i class="uil uil-clock"></i></span>Status</dt>
                        <dd id="evc-dialog-status"></dd>
                    </div>
                    <div class="evc-dialog__row">
                        <dt><span class="evc-dialog__icon" aria-hidden="true"><i class="uil uil-info-circle"></i></span>Deskripsi</dt>
                        <dd class="evc-dialog__desc" id="evc-dialog-desc"></dd>
                    </div>
                </dl>
                <div class="evc-dialog__foot">
                    <button type="button" class="dsb-btn dsb-btn--primary evc-dialog__close" data-close>Tutup</button>
                </div>
            </div>
        </dialog>

        <dialog class="evc-dialog" id="evc-day-dialog" aria-labelledby="evc-day-title">
            <div class="evc-dialog__box">
                <div class="evc-dialog__head">
                    <h3 class="evc-dialog__title" id="evc-day-title"></h3>
                    <button type="button" class="evc-dialog__x" data-close aria-label="Tutup"><i class="uil uil-times" aria-hidden="true"></i></button>
                </div>
                <div class="evc-day__body">
                    <ul class="evc-list" id="evc-day-list"></ul>
                </div>
                <div class="evc-dialog__foot">
                    <button type="button" class="dsb-btn dsb-btn--primary evc-dialog__close" data-close>Tutup</button>
                </div>
            </div>
        </dialog>
    </div>
</div>
@endsection

@section('css')
    <link rel="stylesheet" href="{{ asset('asse/vendor/fullcalendar/fullcalendar.bundle.css') }}">
    <link href="{{ asset('css/dashboard.css') }}" rel="stylesheet">
    <link href="{{ asset('css/event-calendar.css') }}" rel="stylesheet">
@endsection

@section('js')
    <script src="{{ asset('asse/vendor/fullcalendar/fullcalendar.bundle.js') }}"></script>
    <script type="text/javascript">
        (function () {
            'use strict';

            // Semua teks dari data (judul, kategori, deskripsi) dipasang lewat textContent,
            // tidak pernah sebagai HTML. Data JSON dari Blade sudah meng-escape <, >, & dan tanda kutip.
            var EVENTS = @json($data);
            var TODAY = @json($today);
            var UPCOMING_LIMIT = 5;
            var MOBILE = '(max-width: 767.98px)';
            var DAY = 86400000;

            var root = document.getElementById('evc');
            var state = { category: '*', tab: null, showPast: false };
            var calendar = null;
            var calendarRendered = false;

            // ---------- Tanggal ----------

            function dayNumber(value) {
                var p = String(value).split('-');
                return Math.round(Date.UTC(+p[0], p[1] - 1, +p[2]) / DAY);
            }

            function localDate(value) {
                var p = String(value).split('-');
                return new Date(+p[0], p[1] - 1, +p[2]);
            }

            function formatDate(value) {
                return localDate(value).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
            }

            var todayNo = dayNumber(TODAY);

            var items = EVENTS.map(function (ev, index) {
                var props = ev.extendedProps || {};
                var start = dayNumber(props.start_date);
                var end = dayNumber(props.end_date || props.start_date);
                return {
                    index: index,
                    title: ev.title || '',
                    category: (props.category || '').trim(),
                    key: props.category_key || '',
                    tone: props.tone || 'neutral',
                    description: props.description || '',
                    startDate: props.start_date,
                    endDate: props.end_date || props.start_date,
                    start: start,
                    end: end,
                    past: end < todayNo
                };
            });

            function period(item) {
                var text = formatDate(item.startDate);
                if (item.endDate !== item.startDate) {
                    text += ' – ' + formatDate(item.endDate);
                }
                return text;
            }

            function duration(item) {
                return Math.max(1, item.end - item.start + 1);
            }

            function status(item) {
                if (item.past) return { text: 'Sudah lewat', tone: 'past' };
                if (item.start <= todayNo) return { text: 'Berlangsung hari ini', tone: 'now' };
                var days = item.start - todayNo;
                if (days === 1) return { text: 'Besok', tone: 'soon' };
                return { text: days + ' hari lagi', tone: 'later' };
            }

            function matches(item) {
                return state.category === '*' || item.key === state.category;
            }

            function byStart(a, b) {
                return a.start - b.start || a.end - b.end || a.title.localeCompare(b.title, 'id');
            }

            // ---------- Elemen ----------

            function el(tag, className, text) {
                var node = document.createElement(tag);
                if (className) node.className = className;
                if (text !== undefined && text !== null) node.textContent = text;
                return node;
            }

            function categoryChip(item) {
                return el('span', 'evc-cat evc-tone--' + item.tone, item.category || 'Tanpa kategori');
            }

            function statusBadge(item) {
                var s = status(item);
                return el('span', 'evc-status evc-status--' + s.tone, s.text);
            }

            function eventRow(item) {
                var li = el('li', 'evc-item' + (item.past ? ' is-past' : ''));
                var btn = el('button', 'evc-item__btn');
                btn.type = 'button';
                btn.addEventListener('click', function () { openDetail(item, btn); });

                var date = localDate(item.startDate);
                var block = el('span', 'evc-date' + (status(item).tone === 'now' ? ' evc-date--now' : ''));
                block.setAttribute('aria-hidden', 'true');
                block.appendChild(el('span', 'evc-date__day', String(date.getDate())));
                block.appendChild(el('span', 'evc-date__month', date.toLocaleDateString('id-ID', { month: 'short' }).replace('.', '')));

                var body = el('span', 'evc-item__body');
                body.appendChild(el('span', 'evc-item__title', item.title));
                var meta = el('span', 'evc-item__meta');
                meta.appendChild(categoryChip(item));
                meta.appendChild(el('span', 'evc-item__period', period(item)));
                meta.appendChild(statusBadge(item));
                body.appendChild(meta);

                btn.appendChild(block);
                btn.appendChild(body);
                li.appendChild(btn);
                return li;
            }

            function emptyText(defaultText) {
                return state.category === '*' ? defaultText : 'Tidak ada acara untuk kategori ini.';
            }

            // ---------- Acara mendatang (panel samping) ----------

            function renderUpcoming() {
                var list = document.getElementById('evc-upcoming-list');
                list.textContent = '';
                var upcoming = items.filter(function (item) { return !item.past && matches(item); }).sort(byStart).slice(0, UPCOMING_LIMIT);
                if (!upcoming.length) {
                    list.appendChild(el('li', 'evc-empty', emptyText('Belum ada acara mendatang.')));
                    return;
                }
                upcoming.forEach(function (item) { list.appendChild(eventRow(item)); });
            }

            // ---------- Agenda ----------

            function monthLabel(dayNo) {
                var d = new Date(dayNo * DAY);
                return new Date(d.getUTCFullYear(), d.getUTCMonth(), 1).toLocaleDateString('id-ID', { month: 'long', year: 'numeric' });
            }

            function renderGroupedList(container, list, groupDay) {
                var currentLabel = null;
                var ul = null;
                list.forEach(function (item) {
                    var label = monthLabel(groupDay(item));
                    if (label !== currentLabel) {
                        currentLabel = label;
                        container.appendChild(el('h4', 'evc-month', label));
                        ul = el('ul', 'evc-list');
                        container.appendChild(ul);
                    }
                    ul.appendChild(eventRow(item));
                });
            }

            function renderAgenda() {
                var container = document.getElementById('evc-agenda-list');
                container.textContent = '';
                var visible = items.filter(matches);

                // Acara beberapa hari tampil satu kali, dikelompokkan menurut bulan mulai
                // (acara yang sedang berlangsung masuk bulan berjalan).
                var upcoming = visible.filter(function (item) { return !item.past; }).sort(byStart);
                if (upcoming.length) {
                    renderGroupedList(container, upcoming, function (item) { return Math.max(item.start, todayNo); });
                } else {
                    container.appendChild(el('p', 'evc-empty', emptyText('Belum ada acara mulai hari ini.')));
                }

                if (state.showPast) {
                    var past = visible.filter(function (item) { return item.past; }).sort(function (a, b) { return byStart(b, a); });
                    var section = el('div', 'evc-past');
                    section.appendChild(el('h4', 'evc-past__title', 'Acara yang sudah lewat'));
                    if (past.length) {
                        renderGroupedList(section, past, function (item) { return item.start; });
                    } else {
                        section.appendChild(el('p', 'evc-empty', emptyText('Belum ada acara yang sudah lewat.')));
                    }
                    container.appendChild(section);
                }
            }

            // ---------- Kalender (FullCalendar v5) ----------

            function calendarEvents() {
                return EVENTS.map(function (ev, index) {
                    var item = items[index];
                    return {
                        id: String(index),
                        title: ev.title,
                        start: ev.start,
                        end: ev.end,
                        allDay: true,
                        classNames: ['evc-ev', 'evc-tone--' + item.tone].concat(item.past ? ['evc-ev--past'] : []),
                        extendedProps: { itemIndex: index }
                    };
                });
            }

            // ---------- Sel tanggal di HP (target tap >= 44px) ----------

            var mobileQuery = window.matchMedia ? window.matchMedia(MOBILE) : null;
            var dayCells = [];

            function isMobile() {
                return !!(mobileQuery && mobileQuery.matches);
            }

            function itemsOnDay(dayNo) {
                return items.filter(function (item) {
                    return matches(item) && item.start <= dayNo && item.end >= dayNo;
                }).sort(byStart);
            }

            function mountDayCell(arg) {
                var d = arg.date;
                var frame = arg.el.querySelector('.fc-daygrid-day-frame') || arg.el;
                var cell = {
                    td: arg.el,
                    frame: frame,
                    date: new Date(d.getFullYear(), d.getMonth(), d.getDate()),
                    dayNo: Math.round(Date.UTC(d.getFullYear(), d.getMonth(), d.getDate()) / DAY),
                    active: false
                };
                dayCells.push(cell);
                frame.addEventListener('click', function () {
                    if (cell.active) openDay(cell);
                });
                frame.addEventListener('keydown', function (e) {
                    if (cell.active && (e.key === 'Enter' || e.key === ' ') && e.target === frame) {
                        e.preventDefault();
                        openDay(cell);
                    }
                });
                updateDayCell(cell);
            }

            function updateDayCell(cell) {
                var count = isMobile() ? itemsOnDay(cell.dayNo).length : 0;
                var frame = cell.frame;
                cell.active = count > 0;
                frame.classList.toggle('evc-day--tap', cell.active);
                if (cell.active) {
                    // Atribut dari tanggal hasil hitung, bukan dari data acara.
                    frame.setAttribute('role', 'button');
                    frame.setAttribute('tabindex', '0');
                    frame.setAttribute('aria-label', cell.date.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }) + ', ' + count + ' acara');
                } else {
                    frame.removeAttribute('role');
                    frame.removeAttribute('tabindex');
                    frame.removeAttribute('aria-label');
                }
            }

            function updateDayCells() {
                dayCells.forEach(updateDayCell);
                root.querySelectorAll('.fc .evc-ev').forEach(function (node) {
                    node.setAttribute('tabindex', isMobile() ? '-1' : '0');
                });
            }

            if (mobileQuery) {
                var onMediaChange = function () { updateDayCells(); };
                if (mobileQuery.addEventListener) mobileQuery.addEventListener('change', onMediaChange);
                else if (mobileQuery.addListener) mobileQuery.addListener(onMediaChange);
            }

            function openDay(cell) {
                var list = document.getElementById('evc-day-list');
                list.textContent = '';
                itemsOnDay(cell.dayNo).forEach(function (item) { list.appendChild(eventRow(item)); });
                document.getElementById('evc-day-title').textContent = 'Acara ' + cell.date.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'short', year: 'numeric' });
                var first = list.querySelector('.evc-item__btn');
                openModal(dayDialog, cell.frame, first || dayDialog.querySelector('.evc-dialog__close'));
            }

            function applyCalendarFilter() {
                if (!calendar) return;
                calendar.getEvents().forEach(function (event) {
                    var item = items[event.extendedProps.itemIndex];
                    event.setProp('display', matches(item) ? 'auto' : 'none');
                });
            }

            function updateMonthTitle() {
                document.getElementById('evc-month').textContent = calendar.view.title;
            }

            function createCalendar() {
                calendar = new FullCalendar.Calendar(document.getElementById('calendar'), {
                    locale: 'id',
                    headerToolbar: false,
                    initialView: 'dayGridMonth',
                    initialDate: TODAY,
                    now: TODAY,
                    height: 'auto',
                    fixedWeekCount: false,
                    dayMaxEvents: false,
                    editable: false,
                    navLinks: false,
                    events: calendarEvents(),
                    dayCellDidMount: function (arg) {
                        mountDayCell(arg);
                    },
                    dayCellWillUnmount: function (arg) {
                        dayCells = dayCells.filter(function (cell) { return cell.td !== arg.el; });
                    },
                    dayCellContent: function (arg) {
                        var nodes = [el('span', 'evc-daynum', arg.dayNumberText)];
                        if (arg.isToday) nodes.push(el('span', 'sr-only', ' (hari ini)'));
                        return { domNodes: nodes };
                    },
                    eventContent: function (arg) {
                        var item = items[arg.event.extendedProps.itemIndex];
                        var nodes = [el('span', 'evc-ev__title', arg.event.title)];
                        nodes.push(el('span', 'sr-only', ' (' + (item.category || 'Tanpa kategori') + ', ' + status(item).text.toLowerCase() + ')'));
                        return { domNodes: nodes };
                    },
                    eventDidMount: function (info) {
                        var item = items[info.event.extendedProps.itemIndex];
                        var node = info.el;
                        node.setAttribute('title', item.title + ' — ' + (item.category || 'Tanpa kategori') + ', ' + period(item));
                        // Di HP penanda hanya indikator; target tap/fokusnya sel tanggal.
                        node.setAttribute('tabindex', isMobile() ? '-1' : '0');
                        node.setAttribute('role', 'button');
                        node.addEventListener('keydown', function (e) {
                            if (e.key === 'Enter' || e.key === ' ') {
                                e.preventDefault();
                                openDetail(item, node);
                            }
                        });
                    },
                    eventClick: function (info) {
                        info.jsEvent.preventDefault();
                        openDetail(items[info.event.extendedProps.itemIndex], info.el);
                    },
                    datesSet: function () {
                        if (calendar) updateMonthTitle();
                    }
                });
                applyCalendarFilter();
                updateDayCells();

                root.querySelectorAll('[data-cal]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        calendar[btn.getAttribute('data-cal')]();
                    });
                });
            }

            function showCalendar() {
                if (!calendar) createCalendar();
                if (!calendarRendered) {
                    calendar.render();
                    calendarRendered = true;
                    updateMonthTitle();
                } else {
                    calendar.updateSize();
                }
            }

            // ---------- Tab Kalender | Agenda ----------

            var tabs = Array.prototype.slice.call(root.querySelectorAll('.evc-tab'));

            function selectTab(name, focusTab) {
                state.tab = name;
                tabs.forEach(function (tab) {
                    var active = tab.getAttribute('data-tab') === name;
                    tab.classList.toggle('is-active', active);
                    tab.setAttribute('aria-selected', active ? 'true' : 'false');
                    tab.setAttribute('tabindex', active ? '0' : '-1');
                    document.getElementById(tab.getAttribute('aria-controls')).hidden = !active;
                    if (active && focusTab) tab.focus();
                });
                if (name === 'calendar') showCalendar();
                // Jaga #agenda / #kalender di URL tetap sesuai tab (nilai tetap, bukan dari URL).
                var hash = window.location.hash;
                if ((hash === '#agenda' || hash === '#kalender') && window.history && history.replaceState) {
                    history.replaceState(null, '', name === 'agenda' ? '#agenda' : '#kalender');
                }
            }

            tabs.forEach(function (tab, i) {
                tab.addEventListener('click', function () { selectTab(tab.getAttribute('data-tab')); });
                tab.addEventListener('keydown', function (e) {
                    var next = null;
                    if (e.key === 'ArrowRight') next = tabs[(i + 1) % tabs.length];
                    if (e.key === 'ArrowLeft') next = tabs[(i - 1 + tabs.length) % tabs.length];
                    if (e.key === 'Home') next = tabs[0];
                    if (e.key === 'End') next = tabs[tabs.length - 1];
                    if (next) {
                        e.preventDefault();
                        selectTab(next.getAttribute('data-tab'), true);
                    }
                });
            });

            // "Lihat semua di Agenda" adalah link #agenda biasa (bisa dibuka di tab baru);
            // klik biasa cukup pindah tab tanpa memuat ulang halaman.
            root.querySelectorAll('[data-tab-target]').forEach(function (link) {
                link.addEventListener('click', function (e) {
                    if (e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || e.button !== 0) return;
                    e.preventDefault();
                    if (window.history && history.replaceState) history.replaceState(null, '', '#agenda');
                    selectTab('agenda');
                    document.getElementById('evc-panel-agenda').focus();
                });
            });

            // ---------- Filter kategori (hanya di sisi klien) ----------

            var chips = Array.prototype.slice.call(root.querySelectorAll('.evc-chip'));
            chips.forEach(function (chip) {
                chip.addEventListener('click', function () {
                    state.category = chip.getAttribute('data-category');
                    chips.forEach(function (c) {
                        var active = c === chip;
                        c.classList.toggle('is-active', active);
                        c.setAttribute('aria-pressed', active ? 'true' : 'false');
                    });
                    renderUpcoming();
                    renderAgenda();
                    applyCalendarFilter();
                    updateDayCells();
                });
            });

            document.getElementById('evc-show-past').addEventListener('change', function (e) {
                state.showPast = e.target.checked;
                document.getElementById('evc-agenda-sub').textContent = state.showPast
                    ? 'Acara mulai hari ini, lintas bulan, ditambah acara yang sudah lewat.'
                    : 'Acara mulai hari ini, lintas bulan.';
                renderAgenda();
            });

            // ---------- Dialog (detail acara dan daftar acara per tanggal) ----------

            var dialog = document.getElementById('evc-dialog');
            var dayDialog = document.getElementById('evc-day-dialog');
            var returnFocus = {};

            function openModal(dlg, trigger, focusEl) {
                returnFocus[dlg.id] = trigger || document.activeElement;
                if (typeof dlg.showModal === 'function') {
                    dlg.showModal();
                } else {
                    dlg.setAttribute('open', '');
                }
                document.documentElement.classList.add('evc-lock');
                if (focusEl) focusEl.focus();
            }

            function closeModal(dlg) {
                if (typeof dlg.close === 'function') {
                    dlg.close();
                } else {
                    dlg.removeAttribute('open');
                    onModalClosed(dlg);
                }
            }

            function onModalClosed(dlg) {
                if (!root.querySelector('.evc-dialog[open]')) document.documentElement.classList.remove('evc-lock');
                var back = returnFocus[dlg.id];
                returnFocus[dlg.id] = null;
                if (back && document.body.contains(back)) back.focus();
            }

            [dialog, dayDialog].forEach(function (dlg) {
                dlg.addEventListener('close', function () { onModalClosed(dlg); });
                dlg.querySelectorAll('[data-close]').forEach(function (btn) {
                    btn.addEventListener('click', function () { closeModal(dlg); });
                });
                // Klik di luar kotak dialog (backdrop) juga menutup.
                dlg.addEventListener('click', function (e) {
                    if (e.target === dlg) closeModal(dlg);
                });
                // Esc: <dialog> menutup sendiri; cadangan untuk browser tanpa showModal.
                dlg.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape' && typeof dlg.showModal !== 'function') closeModal(dlg);
                });
            });

            function openDetail(item, trigger) {
                document.getElementById('evc-dialog-cat').textContent = item.category || 'Tanpa kategori';
                document.getElementById('evc-dialog-title').textContent = item.title;
                document.getElementById('evc-dialog-date').textContent = period(item) + ' \u00b7 ' + duration(item) + ' hari';
                var statusEl = document.getElementById('evc-dialog-status');
                statusEl.textContent = '';
                statusEl.appendChild(statusBadge(item));
                var desc = document.getElementById('evc-dialog-desc');
                desc.textContent = item.description || 'Tidak ada deskripsi.';
                desc.classList.toggle('is-empty', !item.description);
                openModal(dialog, trigger, dialog.querySelector('.evc-dialog__close'));
            }

            // ---------- Mulai ----------

            renderUpcoming();
            renderAgenda();
            // HP: Agenda dulu. #agenda / #kalender di URL memilih tab secara langsung.
            var hash = window.location.hash;
            var initial = window.matchMedia && window.matchMedia(MOBILE).matches ? 'agenda' : 'calendar';
            if (hash === '#agenda') initial = 'agenda';
            if (hash === '#kalender') initial = 'calendar';
            selectTab(initial);
        })();
    </script>
@endsection
