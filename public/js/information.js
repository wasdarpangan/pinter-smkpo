/*
 * Pusat Informasi PINTeR SMKPO (file_sharing / view_sharing).
 * - Grid/list toggle, remembered per browser in localStorage ("pinterInfoView").
 *   The saved choice is applied before paint by partials/information/view_mode.
 * - Sort and type selects submit the filter form right away; default values are
 *   left out of the URL so plain page visits stay clean.
 */
(function () {
    'use strict';

    var root = document.getElementById('inf');
    if (!root) {
        return;
    }
    var KEY = 'pinterInfoView';

    function save(mode) {
        try { window.localStorage.setItem(KEY, mode); } catch (e) {}
    }

    function apply(mode) {
        var list = mode === 'list';
        root.classList.toggle('inf--list', list);
        var buttons = root.querySelectorAll('[data-inf-view]');
        for (var i = 0; i < buttons.length; i++) {
            buttons[i].setAttribute('aria-pressed', buttons[i].getAttribute('data-inf-view') === mode ? 'true' : 'false');
        }
    }

    var toggles = root.querySelectorAll('[data-inf-viewtoggle]');
    for (var t = 0; t < toggles.length; t++) {
        toggles[t].hidden = false;
        toggles[t].addEventListener('click', function (event) {
            var button = event.target.closest('[data-inf-view]');
            if (!button) {
                return;
            }
            var mode = button.getAttribute('data-inf-view') === 'list' ? 'list' : 'grid';
            apply(mode);
            save(mode);
        });
    }
    apply(root.classList.contains('inf--list') ? 'list' : 'grid');

    var forms = root.querySelectorAll('form[data-inf-filter]');
    for (var f = 0; f < forms.length; f++) {
        (function (form) {
            form.addEventListener('submit', function () {
                var q = form.elements.q;
                if (q && q.value.trim() === '') {
                    q.disabled = true;
                }
                var selects = form.querySelectorAll('select[data-inf-default]');
                for (var s = 0; s < selects.length; s++) {
                    if (selects[s].value === selects[s].getAttribute('data-inf-default')) {
                        selects[s].disabled = true;
                    }
                }
            });
            var auto = form.querySelectorAll('[data-inf-autosubmit]');
            for (var a = 0; a < auto.length; a++) {
                auto[a].addEventListener('change', function () {
                    if (typeof form.requestSubmit === 'function') {
                        form.requestSubmit();
                    } else {
                        form.dispatchEvent(new Event('submit'));
                        form.submit();
                    }
                });
            }
        })(forms[f]);
    }

    // Back/forward cache: fields disabled on submit must be usable again.
    window.addEventListener('pageshow', function () {
        var disabled = root.querySelectorAll('form[data-inf-filter] [disabled]');
        for (var d = 0; d < disabled.length; d++) {
            disabled[d].disabled = false;
        }
    });
})();
