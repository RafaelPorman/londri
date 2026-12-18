<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'LaundryDesk') — LaundryDesk</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <header class="site-header auth-header">
        <nav class="nav container auth-nav" aria-label="Navigasi utama">
            <a class="brand" href="{{ route('home') }}" aria-label="LaundryDesk">
                <span class="brand-mark" aria-hidden="true"><img src="{{ asset('images/londry-logo.jpeg') }}" alt=""></span>
                <span>LaundryDesk<span class="brand-period">.</span></span>
            </a>
        </nav>
    </header>

    <main>
        @yield('content')
    </main>
</body>
</html>
