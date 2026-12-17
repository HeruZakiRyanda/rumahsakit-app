@extends('layouts.main')
@section('title', 'Dashboard')

@section('container')
    <div class="container-fluid px-0">
        <section class="rounded-4 border bg-white p-4 p-lg-5 mb-4">
            <div class="row justify-content-center">
                <div class="col-12 col-xl-8">
                    <h1 class="display-6 fw-semibold mb-4">Temukan dokter</h1>

                    <form action="{{ route('rumahsakit.index') }}" method="GET" role="search">
                        <label for="doctor-search" class="visually-hidden">Nama dokter</label>
                        <div class="input-group input-group-lg">
                            <input id="doctor-search" type="search" name="q" class="form-control"
                                placeholder="Nama dokter" autocomplete="off">
                            <button class="btn btn-primary px-4" type="submit">Cari</button>
                        </div>
                    </form>

                    <a href="{{ route('rumahsakit.index') }}"
                        class="small link-secondary text-decoration-none d-inline-block mt-3">
                        Lihat semua dokter
                    </a>
                </div>
            </div>
        </section>
    </div>
@endsection