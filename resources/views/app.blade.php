<!DOCTYPE html>
<html lang="ar" dir="rtl" data-nav-layout="vertical" data-theme-mode="light" data-header-styles="light" data-menu-styles="light" data-vertical-style="overlay">
<head>
    @include('partials.theme-init')
    <script>
        // Mobile starts with the off-canvas menu closed (as defaultmenu.min.js did).
        if (innerWidth < 992) document.documentElement.setAttribute('data-toggled', 'close');
    </script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' fill='%234f46e5' rx='10'/><text x='50' y='70' font-family='Arial' font-size='50' font-weight='bold' fill='white' text-anchor='middle'>LD</text></svg>" type="image/svg+xml">

    {{-- Same stylesheets, same order as the Blade admin layout. --}}
    <link id="style" rel="stylesheet" href="{{ asset('assets/libs/bootstrap/css/bootstrap.rtl.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/styles.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/icons.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/custom.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/admin-ui.css') }}">

    {{-- Restores the saved theme-switcher options onto <html> before paint. --}}
    <script src="{{ asset('assets/js/main.js') }}"></script>
    <script src="{{ asset('assets/libs/bootstrap/js/bootstrap.bundle.min.js') }}" defer></script>

    @routes
    @viteReactRefresh
    @vite(['resources/js/app.tsx', "resources/js/Pages/{$page['component']}.tsx"])
    @inertiaHead
</head>
<body class="admin-ui">
    @auth
        @include('partials.switcher')
    @endauth

    <div id="loader">
        <img src="{{ asset('assets/images/media/loader.svg') }}" alt="">
    </div>
    <script>addEventListener('load', function () { document.getElementById('loader').classList.add('d-none'); });</script>

    @inertia

    @auth
        @include('partials.offcanvas-sidebar')
    @endauth
</body>
</html>
