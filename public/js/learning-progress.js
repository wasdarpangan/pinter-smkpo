/*
 * Marks the open learning content as done (mycourse/content_done) and enables
 * the next step once the server accepted it:
 * - video: when playback reaches the required share of the duration (seeking is allowed);
 * - iframe: after the duration set by the admin (countdown, checked again by the server).
 * Documents are confirmed with the "Tandai selesai & lanjut" form, no script needed.
 */
(function () {
    'use strict';

    var box = document.getElementById('learn-completion');
    if (!box || box.getAttribute('data-done') === '1') {
        return;
    }

    var url = box.getAttribute('data-url');
    var cucId = box.getAttribute('data-cuc-id');
    var type = box.getAttribute('data-type');
    var ratio = parseFloat(box.getAttribute('data-video-ratio')) || 0.9;
    var tokenMeta = document.querySelector('meta[name="csrf-token"]');
    var token = tokenMeta ? tokenMeta.getAttribute('content') : '';
    var sending = false;
    var done = false;

    function show(id, visible) {
        var el = document.getElementById(id);
        if (el) {
            el.classList.toggle('d-none', !visible);
        }
    }

    function enableNext() {
        done = true;
        show('learn-done-note', true);
        show('learn-todo-note', false);
        show('learn-video-error', false);
        var buttons = document.querySelectorAll('.js-next-step');
        for (var i = 0; i < buttons.length; i++) {
            var button = buttons[i];
            if (button.tagName === 'A') {
                var href = button.getAttribute('data-href');
                if (href && !button.closest('.js-next-step-form')) {
                    button.setAttribute('href', href);
                }
                button.classList.remove('disabled');
            } else {
                button.disabled = false;
            }
            button.removeAttribute('aria-disabled');
        }
        var hints = document.querySelectorAll('.js-next-step-hint');
        for (var h = 0; h < hints.length; h++) {
            hints[h].parentNode.removeChild(hints[h]);
        }
    }

    function markDone(onRetry) {
        if (sending || done) {
            return;
        }
        sending = true;
        var body = new FormData();
        body.append('cuc_id', cucId);
        fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: body
        }).then(function (response) {
            return response.json().then(function (data) {
                return { ok: response.ok, data: data };
            }, function () {
                return { ok: false, data: {} };
            });
        }).then(function (result) {
            sending = false;
            if (result.ok && result.data.done) {
                // Every content before this one is done (the server checked it), so the
                // next step (next content or the last step) can be enabled without a reload.
                enableNext();
            } else if (onRetry && result.data && result.data.remaining > 0) {
                onRetry(result.data.remaining);
            }
        }).catch(function () {
            sending = false;
        });
    }

    function formatSeconds(seconds) {
        var minutes = Math.floor(seconds / 60);
        var rest = seconds % 60;
        return minutes > 0 ? minutes + ' menit ' + rest + ' detik' : rest + ' detik';
    }

    if (type === 'video') {
        var video = document.querySelector('.statement_content video');
        if (!video) {
            return;
        }
        // Two conditions: playback reached the required share (seeking allowed) and
        // the page has been open long enough (the server checks the time again).
        var reached = false;
        var left = parseInt(box.getAttribute('data-remaining'), 10) || 0;
        var videoCounter = document.getElementById('learn-countdown');
        var tryDone = function () {
            if (reached && left <= 0) {
                markDone(function (wait) { left = wait; });
            }
        };
        var countdown = function () {
            if (left > 0) {
                left -= 1;
                if (videoCounter) {
                    videoCounter.textContent = formatSeconds(left);
                }
            }
            tryDone();
            if (!done) {
                window.setTimeout(countdown, 1000);
            }
        };
        var check = function () {
            if (video.duration && isFinite(video.duration) && video.currentTime / video.duration >= ratio) {
                reached = true;
                tryDone();
            }
        };
        video.addEventListener('timeupdate', check);
        video.addEventListener('ended', function () { reached = true; tryDone(); });
        video.addEventListener('error', function () { show('learn-video-error', true); });
        var source = video.querySelector('source');
        if (source) {
            source.addEventListener('error', function () { show('learn-video-error', true); });
        }
        window.setTimeout(countdown, 1000);
    } else if (type === 'iframe') {
        var counter = document.getElementById('learn-countdown');
        var remaining = parseInt(box.getAttribute('data-remaining'), 10) || 0;
        var tick = function () {
            if (remaining <= 0) {
                markDone(function (left) {
                    remaining = left;
                    window.setTimeout(tick, 1000);
                });
                return;
            }
            if (counter) {
                counter.textContent = formatSeconds(remaining);
            }
            remaining -= 1;
            window.setTimeout(tick, 1000);
        };
        tick();
    }
})();
