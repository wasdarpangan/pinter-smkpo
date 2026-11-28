<?php

/*
| Configuration of the PDF viewer package wai/flipbook (/pdf?url=...), used by
| the training material pages. The viewer is only for logged-in users and only
| for files of this application; the package route /pdf/remote, which fetches
| any URL from the server, is closed by FlipbookSameHost below (route pengganti
| di routes/web.php hanya lapis tambahan -- penambal berbasis route berubah
| perilakunya tergantung route:cache, middleware tidak).
*/

return [
    'prefix' => 'pdf',
    // Urutan di daftar ini TIDAK menentukan urutan eksekusi untuk 'auth':
    // Laravel mengurutkan ulang middleware yang ada di $middlewarePriority
    // (Foundation\Http\Kernel), dan Authenticate termasuk di sana lewat
    // AuthenticatesRequests. FlipbookSameHost tidak ada di daftar itu, jadi ia
    // selalu berjalan SESUDAH 'auth'. Akibatnya pengunjung anonim dialihkan ke
    // halaman login, bukan mendapat 404 -- dan itu tidak melemahkan apa pun:
    // tanpa login tidak ada permintaan yang pernah sampai ke pengambilan URL.
    'middleware' => ['web', 'auth', 'auth-session', \App\Http\Middleware\FlipbookSameHost::class],
    'cache' => false,
];
