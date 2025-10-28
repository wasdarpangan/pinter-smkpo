<!DOCTYPE html>
<html lang="en" translate="no">
    <head>
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, shrink-to-fit=9">
        <meta name="description" content="Aplikasi Pembelajaran Direktorat Pengawasan Peredaran Pangan Olahan BPOM">
        <meta name="keywords" content="Wasdar, PO, Pangan Olahan, BPOM">
        <meta name="author" content="Direktorat Pengawasan Peredaran Pangan Olahan BPOM">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? 'Sertifikat' }}</title>
        <link rel="shortcut icon" href="{{ asset('img/favicon.ico') }}">

        <style type="text/css">
            @page {
                size: A4 landscape;
                margin: 0;
                padding: 0;
            }
            @font-face {
                font-family: 'Merriweather';
                src: url({{ storage_path('fonts/Merriweather/Merriweather-Bold.ttf') }}) format('truetype');
                font-weight: normal;
                font-style: normal;
            }
            body {
                position: relative;
            }
            .stamp {
                position: absolute;
                top: 354; /* Atur posisi vertikal stempel */
                left: 320; /* Atur posisi horizontal stempel */
                width: auto; /* Atur ukuran stempel sesuai ukuran tanda tangan */
                height: 450px; /* Mempertahankan rasio aspek gambar */
                opacity: 1; /* Transparansi stempel */
                z-index: -2;
            }
            .stamp-1 {
                position: absolute;
                top: {{ $stamp1_top }}; /* Atur posisi vertikal stempel */
                left: 465; /* Atur posisi horizontal stempel */
                width: auto; /* Atur ukuran stempel sesuai ukuran tanda tangan */
                height: 450px; /* Mempertahankan rasio aspek gambar */
                opacity: 1; /* Transparansi stempel */
                z-index: -2;
            }
            .stamp-1-bc {
                position: absolute;
                width: auto; /* Atur ukuran stempel sesuai ukuran tanda tangan */
                height: 450px; /* Mempertahankan rasio aspek gambar */
                opacity: 1; /* Transparansi stempel */
                z-index: 9999;
            }

            .overlay {
                position: absolute;
                top: 0;
                left: 0;
                height: 100%;
                width: 100%;
                background-image: url(<?php echo $bg ?>);
                background-position: top top;
                background-repeat: no-repeat;
                z-index: -1;
            }
            .content {
                padding: 100px 550px 100px 550px;
            }
            .table {
                border-collapse: collapse;
                width: 100%;
            }
            .table td, .table th {
                padding: 0px;
                vertical-align: top;
            }
            .table-bordered {
                border-collapse: collapse;
                width: 100%;
                font-size: 60px;
            }
            .table-bordered th {
                border: thin solid #000000;
                vertical-align: middle;
                padding: 15px 30px;
            }
            .table-bordered td {
                border: thin solid #000000;
                vertical-align: middle;
                padding: 15px 30px;
            }
            .table-sign {
                border-collapse: collapse;
                width: 100%;
            }
            .table-sign td, .table-sign th {
                padding: 0px;
            }
            .page-break {
                page-break-after: always;
            }
            table { page-break-inside:auto }
            tr    { page-break-inside:avoid; page-break-after:auto }
            thead { display:table-header-group }
            tfoot { display:table-footer-group }
        </style>
    </head>

    <body>
        <div class="page-body">
            <div class="overlay"></div>
            <div class="content">
                <center>
                    <img src="{{ $logo ?? '' }}" width="300px" alt="" style="margin-top: 120px;">
                    <p style="font-family: 'Merriweather', serif !important; font-size: 150px; margin: 30px 0px 0px 0px;">SERTIFIKAT</p>
                    <p style="font-size: 60px; margin: 0px;">NOMOR: {{ $number ?? '-' }}</p>
                    <p style="font-size: 60px; margin: 70px 0px 0px 0px;">Sertifikat ini menerangkan bahwa:</p>
                    <p style="font-size: 100px; margin: 20px 0px 0px 0px;">{{ $name ?? 'Nama Peserta' }}</p>
                    <p align="justify" style="font-size: 60px; margin: 60px 0px;">
                        telah dinyatakan LULUS dalam pelatihan <strong>{{ $title ?? '{Nama Pelatihan}' }}</strong> melalui aplikasi Pembelajaran Terintegrasi Sistem Manajemen Keamanan Pangan Olahan (PINTeR SMKPO) yang diselenggarakan oleh Direktorat Pengawasan Peredaran Pangan Olahan, Badan POM
                    </p>
                    <p style="font-size: 60px; margin: 100px 0px 0px 0px;">Jakarta, {{ IndonesianDate($feedback_created) }}</p>
                    <p style="font-size: 60px; margin: 0px;">{{ $signer_position ?? '' }}</p>
                    <img src="{{ $stamp ?? '' }}" height="400px" alt="Stempel" class="stamp">
                    <img src="{{ $sign ?? '' }}" height="250px" alt="Tanda Tangan" class="sign">
                    <p style="font-size: 60px; margin: 0px;">{{ $signer_name ?? '' }}</p>
                </center>
            </div>
        </div>
        <div class="page-break"></div>
        <div class="page-detail">
            <div class="overlay"></div>
            <div class="content">
                <center>
                    <img src="{{ $logo ?? '' }}" width="300px" alt="" style="margin-top: 120px;">
                    <p style="font-size: 100px; margin: 60px 0px 0px 0px;">MATERI PELATIHAN PINTeR SMKPO</p>
                    <p style="font-size: 60px; margin: 10px 0px 60px 0px;">{{ $title ?? '{Nama Pelatihan}' }}</p>
                </center>
                <table class="table table-bordered" width="100%">
                    <tr style="background-color: #f0ad4e;">
                        <td><strong><center>No</center></strong></td>
                        <td><strong><center>Materi Pelatihan</center></strong></td>
                        <td><strong><center>JP</center></strong></td>
                    </tr>
                    @foreach ($contents as $key => $content)
                        <tr>
                            <td><center>{{ $content['no'] }}</center></td>
                            <td><center>{{ $content['title'] }}</center></td>
                            <td><center>{{ $content['lesson_hours'] }}</center></td>
                        </tr>
                    @endforeach
                </table>
                <table class="table-sign" style="margin-top: 60px">
                    <tr>
                        <td width="50%"></td>
                        <td width="50%">
                            <center>
                                <p style="font-size: 55px; margin: 0px;">Jakarta, {{ IndonesianDate($feedback_created) }}</p>
                                <p style="font-size: 55px; margin: 0px;">{{ $signer_position ?? '' }}</p>
                                <img src="{{ $stamp ?? '' }}" height="400px" alt="Stempel" class="stamp-1">
                                <img src="{{ $sign ?? '' }}" height="250px" alt="Tanda Tangan" class="sign-1">
                                <p style="font-size: 55px; margin: 0px;">{{ $signer_name ?? '' }}</p>
                            </center>
                        </td>
                    </tr>
                </table>
            </div>
        </div>
    </body>
</html>