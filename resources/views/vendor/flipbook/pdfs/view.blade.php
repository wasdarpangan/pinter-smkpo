{{-- Override view paket wai/flipbook: tombol download dan print dimatikan karena materi pelatihan tidak disediakan untuk diunduh. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @include('partials.seo_noindex')
    <title>Flipbook</title>

    @include('flipbook::pdfs.imports')

    <script type="text/javascript">
        window.addEventListener('load', function () {
            $(document).ready(() => {
                $('#flipbook').flipBook({
                    pdfUrl: @json($url),
                    btnDownloadPdf: { enabled: false },
                    btnDownloadPages: { enabled: false },
                    btnPrint: { enabled: false },
                });
            });
        });
        document.addEventListener('contextmenu', function (event) { event.preventDefault(); });
    </script>
</head>
<body style="overflow: hidden !important;">
<div id="flipbook"></div>
</body>
</html>
