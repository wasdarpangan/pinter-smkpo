<?php

/*
|--------------------------------------------------------------------------
| Learning materials
|--------------------------------------------------------------------------
|
| iframe_allowed_hosts: hosts an "iframe" material may point to, comma
| separated in .env (e.g. "www.youtube.com,www.youtube-nocookie.com").
| A host also allows its subdomains when written with a leading dot
| (".youtube.com"). Empty: any host, as long as the link is https.
| Checked when an admin saves the material and again when it is shown.
|
*/

return [
    'iframe_allowed_hosts' => array_values(array_filter(array_map(
        fn ($host) => strtolower(trim($host)),
        explode(',', (string) env('CONTENT_IFRAME_ALLOWED_HOSTS', ''))
    ))),
];
