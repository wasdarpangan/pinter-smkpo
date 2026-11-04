/*
 * Upload limit check in the browser for every <input type="file"> rendered with
 * the attributes of UploadPolicy::attributes() (data-upload-max-kb,
 * data-upload-extensions, data-upload-hint). The server validates again; this only
 * gives an explicit message before a large file is sent, because a request above
 * the web server limit (Nginx/Apache) is rejected before it reaches the application.
 */
(function () {
    'use strict';

    function formatKb(kb) {
        if (kb >= 1024) {
            var mb = kb / 1024;
            return (Math.round(mb * 10) / 10).toString().replace('.', ',') + ' MB';
        }
        return kb + ' KB';
    }

    function formatBytes(bytes) {
        if (bytes >= 1024 * 1024) {
            return (Math.round(bytes / 1048576 * 10) / 10).toString().replace('.', ',') + ' MB';
        }
        return Math.max(1, Math.ceil(bytes / 1024)) + ' KB';
    }

    function notify(message) {
        if (window.swal) {
            window.swal({ title: 'Upload ditolak', text: message, type: 'warning' });
        } else {
            window.alert(message);
        }
    }

    function hintFor(input) {
        var next = input.nextElementSibling;
        if (next && next.classList && next.classList.contains('upload-limit-error')) {
            return next;
        }
        var hint = document.createElement('div');
        hint.className = 'upload-limit-error invalid-feedback';
        hint.style.display = 'block';
        input.parentNode.insertBefore(hint, input.nextSibling);
        return hint;
    }

    function check(input) {
        var maxKb = parseInt(input.getAttribute('data-upload-max-kb'), 10);
        var extensions = (input.getAttribute('data-upload-extensions') || '').split(',').filter(Boolean);
        var files = input.files || [];
        for (var i = 0; i < files.length; i++) {
            var file = files[i];
            var name = file.name || '';
            var extension = name.indexOf('.') >= 0 ? name.split('.').pop().toLowerCase() : '';
            var message = null;
            if (extensions.length && extensions.indexOf(extension) < 0) {
                // Same wording as the server (App\Rules\AllowedUpload).
                message = 'Format file ' + (extension ? '.' + extension : 'tanpa ekstensi') + ' tidak didukung. Format yang diizinkan: ' + extensions.join(', ') + '.';
            } else if (maxKb > 0 && file.size > maxKb * 1024) {
                message = 'Ukuran file ' + formatBytes(file.size) + ' melebihi batas ' + formatKb(maxKb) + '. Silakan perkecil file.';
            }
            if (message) {
                input.value = '';
                input.classList.add('is-invalid');
                hintFor(input).textContent = message;
                notify(message);
                return false;
            }
        }
        input.classList.remove('is-invalid');
        var next = input.nextElementSibling;
        if (next && next.classList && next.classList.contains('upload-limit-error')) {
            next.textContent = '';
        }
        return true;
    }

    document.addEventListener('change', function (event) {
        var input = event.target;
        if (input && input.matches && input.matches('input[type=file][data-upload-max-kb]')) {
            check(input);
        }
    }, true);

    document.addEventListener('submit', function (event) {
        var inputs = event.target.querySelectorAll ? event.target.querySelectorAll('input[type=file][data-upload-max-kb]') : [];
        for (var i = 0; i < inputs.length; i++) {
            if (!check(inputs[i])) {
                event.preventDefault();
                return;
            }
        }
    }, true);

    window.UploadLimit = { formatKb: formatKb, check: check, notify: notify };
})();
