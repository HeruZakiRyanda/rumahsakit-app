@extends('layouts.main')

@section('title', 'Antrean Dokter')

@section('container')
    <div class="container-fluid px-0">
        <div class="mb-4">
            <h1 class="h3 fw-semibold mb-1">Antrean pemeriksaan</h1>
            <p class="text-body-secondary mb-0">
                Panggil pasien berikutnya setelah pemeriksaan yang sedang berlangsung selesai.
            </p>
        </div>

        @if (session('success'))
            <div class="alert alert-success" role="status">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @include('antrean.board', ['snapshotUrl' => $snapshotUrl])
    </div>
@endsection
