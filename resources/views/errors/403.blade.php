@extends('layouts.main')

@section('title', 'Akses Ditolak')

@section('container')
    <div class="container py-5">
        <div class="mx-auto text-center" style="max-width: 34rem;">
            <p class="display-1 fw-semibold text-primary mb-2">403</p>
            <h1 class="h3 mb-3">Akses Ditolak</h1>
            <p class="text-secondary mb-4">Anda tidak memiliki izin untuk mengakses halaman ini.</p>
            <a class="btn btn-primary" href="{{ route('rumahsakit.index') }}">Kembali</a>
        </div>
    </div>
@endsection
