<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SanFin Hub')</title>
    <link rel="stylesheet" href="{{ asset('admin/css/bootstrap.css') }}">
    <link rel="stylesheet" href="{{ asset('admin/css/sanfin.css') }}">
    @stack('styles')
</head>
<body>
    @include('partials.sidebar')
    <div class="sf-mobile-backdrop" data-sidebar-close></div>
    <div class="sf-main">
        @include('partials.header')
        <main class="sf-page">
            @include('partials.flash')
            @yield('content')
        </main>
    </div>
    <script src="{{ asset('admin/js/bootstrap.bundle.js') }}"></script>
    <script src="{{ asset('admin/js/sanfin.js') }}"></script>
    @stack('scripts')
</body>
</html>
