<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') — LaundryDesk</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="laundry-app">
    <header class="laundry-header">
        <div class="laundry-header-inner">
            <a class="brand" href="{{ route(auth()->user()->isOwner() ? 'owner.dashboard' : 'staff.dashboard') }}">
                <span class="brand-mark" aria-hidden="true"><img src="{{ asset('images/londry-logo.jpeg') }}" alt=""></span>
                <span class="brand-copy"><strong>LaundryDesk</strong><small>UNTUK FIRMAN LAUNDRY</small></span>
            </a>
            <nav class="laundry-nav" aria-label="Navigasi aplikasi">
                @if(auth()->user()->isOwner())
                    <a href="{{ route('owner.dashboard') }}">Operasional</a>
                    <a href="{{ route('owner.reports') }}">Laporan</a>
                    <span class="role-badge">Pemilik</span>
                @else
                    <a href="{{ route('staff.dashboard') }}">Operasional</a>
                    <span class="role-badge">Staf</span>
                @endif
                <span class="laundry-user">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="button button-small button-outline" type="submit">Keluar</button>
                </form>
            </nav>
        </div>
    </header>
    <main class="laundry-main">
        <section class="brand-hero" aria-label="Firman Laundry Self Service">
            <img class="brand-hero-image" src="{{ asset('images/firman-laundry.jpeg') }}" alt="Outlet Firman Laundry Self Service" fetchpriority="high">
            <div class="brand-hero-content">
                <span class="brand-hero-label">FIRMAN LAUNDRY · SELF SERVICE</span>
                <h1>Operasional outlet,<br><span>lebih tertata.</span></h1>
                <p>Kelola sesi cuci, kartu member, dan kebutuhan outlet dalam satu tempat.</p>
            </div>
            <span class="brand-hero-chip">LAUNDRY<br>SELF SERVICE</span>
        </section>
        @if(session('success'))
            <div class="notice notice-success" role="status">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="notice notice-error" role="alert">
                <strong>Periksa kembali data yang dimasukkan.</strong>
                <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        @yield('content')
    </main>
</body>
</html>
