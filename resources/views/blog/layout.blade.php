<!doctype html>
<html lang="{{ \App\Cms\BlogSchema::language($country->slug) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @yield('seo')
    <meta name="theme-color" content="#1b1638">
    <link rel="alternate" type="application/rss+xml" title="{{ config('app.name') }} blog" href="{{ route('blog.rss', $country->slug) }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    @include('cms.partials.styles')
    <style>
        body { margin: 0; font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; color: #0f172a; background: #fbf8f3; min-height: 100vh; }
        *, *::before, *::after { box-sizing: border-box; }
    </style>
    @include('blog.partials.styles')
</head>
<body>
    <a class="bl-skip" href="#main">Skip to content</a>
    @include('cms.partials.tz-boot', ['country' => $country])
    @include('cms.partials.header', ['country' => $country])
    <main id="main" class="blog">@yield('content')</main>
    @include('cms.partials.footer', ['country' => $country])
    @stack('scripts')
</body>
</html>
