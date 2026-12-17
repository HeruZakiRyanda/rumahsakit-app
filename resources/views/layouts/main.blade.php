<!DOCTYPE html>
<html lang="en" data-bs-theme="auto">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    <style>
        :root {
            --bs-body-color: #596579;
            --bs-secondary-color: #7b8798;
            --bs-border-color: #e7ebf1;
            --bs-body-bg: #f7f8fa;
        }

        body {
            min-height: 100vh;
            min-height: -webkit-fill-available;
            color: var(--bs-body-color);
            background-color: var(--bs-body-bg);
        }

        html {
            height: -webkit-fill-available;
        }

        h1,
        h2,
        h3,
        h4,
        h5,
        h6 {
            color: #465267;
        }

        main {
            min-height: 100vh;
            overflow-x: hidden;
            overflow-y: auto;
        }

        .sidebar {
            background-color: #fff;
            border-color: var(--bs-border-color) !important;
        }

        .sidebar .nav-link.dash {
            padding: .7rem .85rem;
            border-radius: .75rem;
            color: #758196;
            transition: background-color .18s ease, color .18s ease;
        }

        .sidebar .nav-link.dash:hover {
            color: #596b86;
            background-color: #f4f6f9;
        }

        .sidebar .nav-link.dash.active {
            color: #5674a8;
            background-color: #edf2fb;
        }

        .app-content {
            flex: 1 0 auto;
        }

        .dropdown-toggle:not(:focus) {
            outline: 0;
        }

        .btn-toggle {
            padding: .25rem .5rem;
            font-weight: 600;
            color: var(--bs-emphasis-color);
            background-color: transparent;
        }

        .btn-toggle:hover,
        .btn-toggle:focus {
            color: rgba(var(--bs-emphasis-color-rgb), .85);
            background-color: var(--bs-tertiary-bg);
        }

        .btn-toggle::before {
            width: 1.25em;
            line-height: 0;
            content: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='rgba%280,0,0,.5%29' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M5 14l6-6-6-6'/%3e%3c/svg%3e");
            transition: transform .35s ease;
            transform-origin: .5em 50%;
        }

        [data-bs-theme="dark"] .btn-toggle::before {
            content: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='rgba%28255,255,255,.5%29' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M5 14l6-6-6-6'/%3e%3c/svg%3e");
        }

        .btn-toggle[aria-expanded="true"] {
            color: rgba(var(--bs-emphasis-color-rgb), .85);
        }

        .btn-toggle[aria-expanded="true"]::before {
            transform: rotate(90deg);
        }

        .btn-toggle-nav a {
            padding: .1875rem .5rem;
            margin-top: .125rem;
            margin-left: 1.25rem;
        }

        .btn-toggle-nav a:hover,
        .btn-toggle-nav a:focus {
            background-color: var(--bs-tertiary-bg);
        }

        .scrollarea {
            overflow-y: auto;
        }

        .bd-placeholder-img {
            font-size: 1.125rem;
            text-anchor: middle;
            -webkit-user-select: none;
            -moz-user-select: none;
            user-select: none
        }

        @media(min-width:768px) {
            .bd-placeholder-img-lg {
                font-size: 3.5rem
            }
        }

        .b-example-divider {
            width: 100%;
            height: 3rem;
            background-color: #0000001a;
            border: solid rgba(0, 0, 0, .15);
            border-width: 1px 0;
            box-shadow: inset 0 .5em 1.5em #0000001a, inset 0 .125em .5em #00000026
        }

        .b-example-vr {
            flex-shrink: 0;
            width: 1.5rem;
            height: 100vh
        }

        .bi {
            vertical-align: -.125em;
            fill: currentColor
        }

        .nav-scroller {
            position: relative;
            z-index: 2;
            height: 2.75rem;
            overflow-y: hidden
        }

        .nav-scroller .nav {
            display: flex;
            flex-wrap: nowrap;
            padding-bottom: 1rem;
            margin-top: -1px;
            overflow-x: auto;
            text-align: center;
            white-space: nowrap;
            -webkit-overflow-scrolling: touch
        }

        .btn-bd-primary {
            --bd-violet-bg: #712cf9;
            --bd-violet-rgb: 112.520718, 44.062154, 249.437846;
            --bs-btn-font-weight: 600;
            --bs-btn-color: var(--bs-white);
            --bs-btn-bg: var(--bd-violet-bg);
            --bs-btn-border-color: var(--bd-violet-bg);
            --bs-btn-hover-color: var(--bs-white);
            --bs-btn-hover-bg: #6528e0;
            --bs-btn-hover-border-color: #6528e0;
            --bs-btn-focus-shadow-rgb: var(--bd-violet-rgb);
            --bs-btn-active-color: var(--bs-btn-hover-color);
            --bs-btn-active-bg: #5a23c8;
            --bs-btn-active-border-color: #5a23c8
        }

        .bd-mode-toggle {
            z-index: 1500
        }

        .bd-mode-toggle .bi {
            width: 1em;
            height: 1em
        }

        .bd-mode-toggle .dropdown-menu .active .bi {
            display: block !important
        }
    </style>
</head>

<body>
    <div class="d-flex min-vh-100">
        <aside class="sidebar d-flex flex-column flex-shrink-0 p-3 border-end" style="width: 250px; min-height: 100vh;">
            <a href="/" class="fs-4 fw-semibold text-body text-decoration-none">SehatConnect</a>
            <hr class="border-secondary opacity-25">

            @auth
                @php
                    $currentUser = auth()->user();
                    $currentRoleLabel = match ($currentUser->role) {
                        'petugas' => 'Petugas',
                        'dokter' => 'Dokter',
                        'farmasi' => 'Farmasi',
                        default => 'Pengguna',
                    };
                @endphp
                <section class="rounded-3 bg-body-tertiary p-3 mb-3" aria-label="Akun yang sedang login">
                    <div class="small text-body-secondary mb-1">Akun aktif</div>
                    <div class="fw-semibold text-break">{{ $currentUser->name }}</div>
                    <div class="small text-body-secondary text-break">{{ $currentUser->email }}</div>
                    <span class="badge rounded-pill bg-primary-subtle text-primary mt-2">
                        {{ $currentRoleLabel }}
                    </span>
                    @if ($currentUser->role === 'dokter' && $currentUser->staff)
                        <div class="small text-body-secondary mt-2">
                            Data dokter: {{ $currentUser->staff->nama }}
                        </div>
                    @endif
                </section>
            @endauth

            <nav class="nav nav-pills flex-column gap-2">
                <form method="GET" action="{{ route('rumahsakit.index') }}">
                <div class="input-group">
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control"
                        placeholder="Cari nama dokter...">
                    <button class="btn btn-primary" type="submit">Cari</button>
                </div>
                </form>
                <a href="/" class="nav-link dash {{ request()->is('/') ? 'active' : '' }}">Dashboard</a>
                <a href="{{ route('rumahsakit.index') }}"
                    class="nav-link dash {{ request()->routeIs('rumahsakit.*') ? 'active' : '' }}">Jadwal Dokter</a>
                <a class="nav-link dash {{ request()->routeIs('pendaftaran.create') ? 'active' : '' }}"
                    href="{{ route('pendaftaran.create') }}">Pendaftaran Pasien</a>
                @auth
                    @if (auth()->user()->role === 'petugas')
                        <a class="nav-link dash {{ request()->routeIs('petugas.pendaftaran.*') ? 'active' : '' }}"
                            href="{{ route('petugas.pendaftaran.index') }}">Verifikasi Pendaftaran</a>
                        <a class="nav-link dash {{ request()->routeIs('petugas.antrean.*') ? 'active' : '' }}"
                            href="{{ route('petugas.antrean.pasien') }}">Antrean Pemeriksaan</a>
                    @elseif (auth()->user()->role === 'dokter')
                        <a class="nav-link dash {{ request()->routeIs('dokter.*') ? 'active' : '' }}"
                            href="{{ route('dokter.pemeriksaan.index') }}">Resep Pemeriksaan</a>
                    @elseif (auth()->user()->role === 'farmasi')
                        <a class="nav-link dash {{ request()->routeIs('farmasi.*') ? 'active' : '' }}"
                            href="{{ route('farmasi.antrean.index') }}">Antrean Obat & Stok</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="nav-link dash text-start w-100" type="submit">Keluar</button>
                    </form>
                @else
                    <a class="nav-link dash {{ request()->routeIs('login') ? 'active' : '' }}"
                        href="{{ route('login') }}">Login Staf</a>
                @endauth
            </nav>
        </aside>

        <main class="flex-grow-1 bg-body-tertiary d-flex flex-column">
            <div class="app-content p-3 p-lg-4">
                @yield('container')
            </div>
            @include('layouts.footer')
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu" crossorigin="anonymous">
    </script>
</body>

</html>
