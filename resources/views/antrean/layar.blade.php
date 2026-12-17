@extends('layouts.main')

@section('title', 'Layar Antrean')

@section('container')
    <div class="container-fluid px-0">
        <div class="d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3 mb-4">
            <div>
                <span class="badge rounded-pill bg-primary-subtle text-primary mb-2">LAYAR ANTREAN</span>
                <h1 class="h2 fw-semibold mb-1">Antrean Klinik Hari Ini</h1>
                <p class="text-body-secondary mb-0">
                    Nomor yang sedang dipanggil dan maksimal 5 nomor berikutnya per dokter diperbarui otomatis.
                </p>
            </div>
            <div class="text-md-end">
                <div class="small text-body-secondary">Tanggal layanan</div>
                <div class="fw-semibold">{{ today()->format('d/m/Y') }}</div>
            </div>
        </div>

        @include('antrean.board', [
            'snapshotUrl' => $snapshotUrl,
            'displayMode' => true,
        ])
    </div>
@endsection
