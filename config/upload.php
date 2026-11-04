<?php

/*
|--------------------------------------------------------------------------
| Upload limits
|--------------------------------------------------------------------------
|
| The global limit (allowed file types + maximum size) is edited by the
| Super Admin in Pengaturan -> Batas Upload and stored in the apps table.
| Every upload in the application keeps its own function-specific file
| types and size; the effective rule is the intersection of both, capped
| by the PHP limit of the server. See App\Services\Upload\UploadPolicy.
|
*/

return [

    /*
     * Fixed list of file types the Super Admin can choose from. Types that can
     * carry code (php, html, svg, js, exe, ...) are deliberately not listed and
     * therefore can never be allowed through the settings page.
     *
     * key => [label, extensions accepted for that type]
     */
    'types' => [
        'jpg' => ['label' => 'JPG / JPEG', 'extensions' => ['jpg', 'jpeg'], 'group' => 'Gambar'],
        'png' => ['label' => 'PNG', 'extensions' => ['png'], 'group' => 'Gambar'],
        'gif' => ['label' => 'GIF', 'extensions' => ['gif'], 'group' => 'Gambar'],
        'webp' => ['label' => 'WEBP', 'extensions' => ['webp'], 'group' => 'Gambar'],
        'pdf' => ['label' => 'PDF', 'extensions' => ['pdf'], 'group' => 'Dokumen'],
        'doc' => ['label' => 'DOC', 'extensions' => ['doc'], 'group' => 'Dokumen'],
        'docx' => ['label' => 'DOCX', 'extensions' => ['docx'], 'group' => 'Dokumen'],
        'xls' => ['label' => 'XLS', 'extensions' => ['xls'], 'group' => 'Dokumen'],
        'xlsx' => ['label' => 'XLSX', 'extensions' => ['xlsx'], 'group' => 'Dokumen'],
        'ppt' => ['label' => 'PPT', 'extensions' => ['ppt'], 'group' => 'Dokumen'],
        'pptx' => ['label' => 'PPTX', 'extensions' => ['pptx'], 'group' => 'Dokumen'],
        'mp4' => ['label' => 'MP4', 'extensions' => ['mp4'], 'group' => 'Video'],
        'mkv' => ['label' => 'MKV', 'extensions' => ['mkv'], 'group' => 'Video'],
        'avi' => ['label' => 'AVI', 'extensions' => ['avi'], 'group' => 'Video'],
        'mov' => ['label' => 'MOV', 'extensions' => ['mov'], 'group' => 'Video'],
        'webm' => ['label' => 'WEBM', 'extensions' => ['webm'], 'group' => 'Video'],
        'ogg' => ['label' => 'OGG', 'extensions' => ['ogg', 'ogv'], 'group' => 'Video'],
    ],

    // Global default before the Super Admin saves the settings for the first time.
    'default_max_mb' => 50,

    /*
     * PHP limit of the server in MB (min of upload_max_filesize and post_max_size).
     * Null = read from the running PHP configuration.
     */
    'server_limit_mb' => env('UPLOAD_SERVER_LIMIT_MB'),

    /*
     * Every upload of the application with its own function-specific types and
     * maximum size in KB (null = no own limit, only the global one applies).
     */
    'points' => [
        'sharing' => ['label' => 'Informasi SMKPO', 'types' => ['jpg', 'png', 'gif', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'mp4', 'webm', 'ogg', 'mov', 'avi'], 'max_kb' => null],
        'content_video' => ['label' => 'Materi pelatihan (video)', 'types' => ['mp4', 'mkv', 'avi'], 'max_kb' => 50000],
        'content_pdf' => ['label' => 'Materi pelatihan (PDF)', 'types' => ['pdf'], 'max_kb' => 50000],
        'content_ppt' => ['label' => 'Materi pelatihan (PPT)', 'types' => ['ppt', 'pptx'], 'max_kb' => 50000],
        'content_word' => ['label' => 'Materi pelatihan (Word)', 'types' => ['doc', 'docx'], 'max_kb' => 50000],
        'course_image' => ['label' => 'Gambar pelatihan', 'types' => ['jpg', 'png'], 'max_kb' => 300],
        'sub_image' => ['label' => 'Gambar submateri', 'types' => ['jpg', 'png'], 'max_kb' => 300],
        'certificate_bg' => ['label' => 'Background sertifikat', 'types' => ['jpg', 'png'], 'max_kb' => 5120],
        'certificate_sign' => ['label' => 'Tanda tangan sertifikat', 'types' => ['jpg', 'png'], 'max_kb' => 512],
        'question_excel' => ['label' => 'Upload bank soal', 'types' => ['xlsx'], 'max_kb' => null],
        'app_logo' => ['label' => 'Logo aplikasi', 'types' => ['png', 'jpg'], 'max_kb' => 500],
        'manual_book' => ['label' => 'Buku manual', 'types' => ['pdf'], 'max_kb' => 2048],
        'ticket' => ['label' => 'Lampiran tiket laporan', 'types' => ['jpg', 'png', 'pdf'], 'max_kb' => 5120],
        'register_letter' => ['label' => 'Surat tugas registrasi', 'types' => ['pdf'], 'max_kb' => 2048],
        'profile_photo' => ['label' => 'Foto profil', 'types' => ['jpg', 'png'], 'max_kb' => 300],
    ],

];
