<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * The PDF viewer (/pdf?url=..., package wai/flipbook) only opens files of this
 * application. A URL of another host would make the package fetch it from the
 * server side, which is not needed and could be abused to reach internal
 * addresses (SSRF).
 */
class FlipbookSameHost
{
    public function handle(Request $request, Closure $next)
    {
        // Endpoint /pdf/remote milik paket mengambil URL dari sisi server dan
        // tidak dipakai aplikasi ini, jadi ditutup di sini -- BUKAN hanya lewat
        // route pengganti di routes/web.php.
        //
        // Route saja tidak cukup karena pemenangnya berubah tergantung cache:
        // TANPA route cache Laravel menyimpan route pada kunci method+URI
        // sehingga pendaftaran TERAKHIR menang (route pengganti, hasilnya 404);
        // DENGAN route cache matcher terkompilasi memakai yang PERTAMA (route
        // paket). Penambal berbasis route karena itu diam-diam berhenti bekerja
        // justru ketika produksi dioptimalkan dengan route:cache.
        //
        // Middleware ini terpasang pada semua route paket lewat
        // config/flipbook.php, jadi menutup endpoint pada kedua keadaan. Ia
        // berjalan sesudah 'auth' (lihat catatan urutan di config), sehingga
        // pengunjung anonim dialihkan ke login lebih dulu -- yang sudah cukup,
        // karena pengambilan URL tidak pernah tercapai tanpa login.
        $remote = trim((string) config('flipbook.prefix', 'pdf'), '/').'/remote';
        if (trim($request->path(), '/') === $remote) {
            abort(404);
        }

        $url = $request->query('url');
        if ($url !== null) {
            $host = is_string($url) ? parse_url($url, PHP_URL_HOST) : null;
            $allowed = array_filter([$request->getHost(), parse_url((string) config('app.url'), PHP_URL_HOST)]);
            if (!is_string($host) || !in_array(strtolower($host), array_map('strtolower', $allowed), true)) {
                abort(404);
            }
        }

        return $next($request);
    }
}
