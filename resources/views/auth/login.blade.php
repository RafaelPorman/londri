@extends('layouts.auth')

@section('title', 'Masuk')

@section('content')
<div class="login-shell">
    <section class="login-showcase" aria-label="Tampilan outlet laundry">
        <img src="{{ asset('images/firman-laundry.jpeg') }}" alt="Bagian dalam outlet laundry" fetchpriority="high">
        <div class="login-showcase-copy">
            <h1>Operasional outlet<br>lebih tertata.</h1>
            <p>Satu dashboard praktis untuk operasional harian Firman Laundry.</p>
        </div>
        <div class="login-showcase-footer"><span><img src="{{ asset('images/londry-logo.jpeg') }}" alt=""></span> MELAYANI DENGAN LEBIH PRAKTIS</div>
    </section>

    <section class="login-form-panel">
        <div class="login-form-content">
            <div class="login-heading">
                <span class="login-eyebrow">PORTAL OPERASIONAL</span>
                <h2>Masuk ke LaundryDesk</h2>
                <p>Silakan login untuk melanjutkan.</p>
            </div>

            @if(session('success'))
                <div class="notice notice-success" role="status">{{ session('success') }}</div>
            @endif

            <form class="login-form" method="POST" action="{{ route('login') }}">
                @csrf
                <label for="email">Email</label>
                <input class="login-input" id="email" type="email" name="email" value="{{ old('email') }}" placeholder="nama@londry.com" autocomplete="email" required autofocus>
                @error('email')
                    <p class="login-error">{{ $message }}</p>
                @enderror

                <label for="password">Password</label>
                <input class="login-input" id="password" type="password" name="password" placeholder="Masukkan password" autocomplete="current-password" required>
                @error('password')
                    <p class="login-error">{{ $message }}</p>
                @enderror

                <label class="remember-option" for="remember">
                    <input type="checkbox" name="remember" id="remember">
                    <span>Ingat saya</span>
                </label>

                <button class="button login-submit" type="submit">Masuk ke dashboard <span aria-hidden="true">→</span></button>
            </form>
        </div>
    </section>
</div>
@endsection
