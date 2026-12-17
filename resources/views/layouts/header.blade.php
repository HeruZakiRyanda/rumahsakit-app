@extends('layouts.main')
@section('title', 'Dashboard')

@section('container')
    <div class="container-fluid px-0">
        <section class="rounded-4 border bg-white p-4 p-lg-5 mb-4">
            <div class="row align-items-center g-4">
                <div class="col-12 col-xl-8">
                    <span class="badge rounded-pill bg-primary-subtle text-primary fw-medium mb-3">
                        LAYANAN DOKTER
                    </span>
                    <h1 class="display-6 fw-semibold mb-3">Temukan dokter yang Anda butuhkan</h1>
                    <p class="text-body-secondary mb-4">
                        Cari dokter berdasarkan nama, lalu lihat jadwal praktik dan informasi kontaknya.
                    </p>

                    <form action="{{ route('rumahsakit.index') }}" method="GET" role="search">
                        <label for="doctor-search" class="visually-hidden">Nama dokter</label>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text bg-white text-secondary border-end-0">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="1.8" />
                                    <path d="m16 16 4 4" stroke="currentColor" stroke-width="1.8"
                                        stroke-linecap="round" />
                                </svg>
                            </span>
                            <input id="doctor-search" type="search" name="q"
                                class="form-control border-start-0 ps-0"
                                placeholder="Contoh: nama dokter..." autocomplete="off">
                            <button class="btn btn-primary px-4" type="submit">Cari dokter</button>
                        </div>
                    </form>

                    <a href="{{ route('rumahsakit.index') }}" class="small link-secondary text-decoration-none d-inline-block mt-3">
                        Lihat semua dokter
                    </a>
                </div>

                <div class="col-12 col-xl-4">
                    <div class="rounded-4 bg-body-tertiary p-4">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <span class="rounded-3 bg-primary-subtle text-primary p-3">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <path d="M12 3v18M3 12h18" stroke="currentColor" stroke-width="2"
                                        stroke-linecap="round" />
                                </svg>
                            </span>
                            <div>
                                <h2 class="h6 fw-semibold mb-1">Informasi lebih mudah</h2>
                                <p class="small text-body-secondary mb-0">Semua detail dokter dalam satu tempat.</p>
                            </div>
                        </div>
                        <p class="small text-body-secondary mb-0">
                            Periksa hari dan jam praktik sebelum menghubungi dokter atau datang ke rumah sakit.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <div class="d-flex flex-wrap align-items-end justify-content-between gap-2 mb-3">
            <div>
                <h2 class="h5 fw-semibold mb-1">Informasi yang tersedia</h2>
                <p class="small text-body-secondary mb-0">Cari dokter untuk melihat informasi berikut.</p>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-12 col-md-4">
                <article class="card h-100 border-0 shadow-sm rounded-4">
                    <div class="card-body p-4">
                        <span class="badge rounded-pill bg-primary-subtle text-primary mb-3">01</span>
                        <h3 class="h6 fw-semibold">Profil dokter</h3>
                        <p class="small text-body-secondary mb-0">Nama dan posisi dokter yang terdaftar.</p>
                    </div>
                </article>
            </div>
            <div class="col-12 col-md-4">
                <article class="card h-100 border-0 shadow-sm rounded-4">
                    <div class="card-body p-4">
                        <span class="badge rounded-pill bg-success-subtle text-success mb-3">02</span>
                        <h3 class="h6 fw-semibold">Jadwal praktik</h3>
                        <p class="small text-body-secondary mb-0">Hari dan jam praktik yang tersedia.</p>
                    </div>
                </article>
            </div>
            <div class="col-12 col-md-4">
                <article class="card h-100 border-0 shadow-sm rounded-4">
                    <div class="card-body p-4">
                        <span class="badge rounded-pill bg-secondary-subtle text-secondary mb-3">03</span>
                        <h3 class="h6 fw-semibold">Informasi kontak</h3>
                        <p class="small text-body-secondary mb-0">Email dan nomor telepon dokter.</p>
                    </div>
                </article>
            </div>
        </div>
    </div>
@endsection