{{-- Canonical URL from APP_URL (App\Support\Seo), without query string or index.php. Usage: @include('partials.seo_canonical', ['path' => 'syarat-ketentuan']) --}}
<link rel="canonical" href="{{ \App\Support\Seo::url($path ?? '') }}">
