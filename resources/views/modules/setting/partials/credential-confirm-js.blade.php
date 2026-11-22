{{--
    Parameter: $watchFields (kolom teks kredensial, berubah = beda dari nilai awal),
    $secretFields (kolom password, diisi = berubah). Server tetap memutuskan; bila
    deteksi di sini terlewat, server meminta password dan dialog terbuka kembali.
--}}
<script type="text/javascript">
    $(function () {
        // Moved to <body> so the dialog is not stacked under the backdrop by the page containers.
        var $modal = $('#credential-confirm-modal').appendTo('body');
        var $form = $('#my-form');
        var $password = $('#credential-confirm-password');
        var watchFields = @json($watchFields);
        var secretFields = @json($secretFields);
        var initial = {};
        var $submitButton = $('#btn-submit');
        var submitButtonHtml = $submitButton.html();
        var mode = 'save';

        $.each(watchFields, function (i, name) {
            initial[name] = $.trim($form.find('[name="' + name + '"]').val() || '');
        });

        function credentialsChanged() {
            var changed = false;
            $.each(watchFields, function (i, name) {
                if ($.trim($form.find('[name="' + name + '"]').val() || '') !== initial[name]) {
                    changed = true;
                }
            });
            $.each(secretFields, function (i, name) {
                if (($form.find('[name="' + name + '"]').val() || '') !== '') {
                    changed = true;
                }
            });
            return changed;
        }

        function openDialog(newMode) {
            mode = newMode;
            $modal.find('[data-mode-text]').addClass('d-none');
            $modal.find('[data-mode-text="' + mode + '"]').removeClass('d-none');
            // Through Bootstrap's data API: $.fn.modal belongs to Semantic UI on this layout.
            $('#credential-confirm-open').trigger('click');
        }

        $modal.on('shown.bs.modal', function () {
            $password.trigger('focus');
        });
        $modal.on('hidden.bs.modal', function () {
            $password.val('');
        });

        $form.on('submit', function (e) {
            if (credentialsChanged()) {
                e.preventDefault();
                // public/js/app.js already switched the button to "Loading..." for this submit.
                $submitButton.prop('disabled', false).html(submitButtonHtml);
                openDialog('save');
            }
        });

        $('#btn-clear-credentials').on('click', function () {
            var set = $modal.data('set');
            swal({
                title: 'Hapus isian kredensial ' + set + '?',
                text: 'Semua isian kredensial ' + set + ' di halaman ini dihapus, lalu aplikasi memakai kredensial ' + set + ' dari environment (bila tersedia). Langkah berikutnya: konfirmasi password.',
                type: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                confirmButtonText: 'Ya, hapus isian',
                cancelButtonText: 'Batal',
                closeOnConfirm: true
            }, function (isConfirm) {
                if (isConfirm) {
                    // Beri waktu SweetAlert menutup sebelum dialog Bootstrap dibuka.
                    setTimeout(function () { openDialog('clear'); }, 200);
                }
            });
        });

        function submitConfirmed() {
            var $target = mode === 'clear' ? $('#clear-credentials-form') : $form;
            if (!$target.length) {
                return;
            }
            $target.find('input[name="current_password"]').val($password.val());
            $('#credential-confirm-submit').prop('disabled', true);
            $target.get(0).submit();
        }

        $('#credential-confirm-submit').on('click', submitConfirmed);
        $password.on('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                submitConfirmed();
            }
        });

        if ($modal.data('open')) {
            openDialog($modal.data('open'));
        }
    });
</script>
