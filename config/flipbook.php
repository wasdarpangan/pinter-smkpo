<?php

/*
| Configuration of the PDF viewer package wai/flipbook (/pdf?url=...), used by
| the training material pages. The viewer is only for logged-in users and only
| for files of this application; the package route /pdf/remote, which fetches
| any URL from the server, is closed in routes/web.php.
*/

return [
    'prefix' => 'pdf',
    'middleware' => ['web', 'auth', 'auth-session', \App\Http\Middleware\FlipbookSameHost::class],
    'cache' => false,
];
