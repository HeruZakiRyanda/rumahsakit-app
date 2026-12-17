@extends('layouts.main')

@section('title', 'Catatan Pemeriksaan')

@section('container')
    <div class="container-fluid px-0">
        <div class="mb-4">
            <h1 class="h3 fw-semibold mb-1">
                {{ $pendaftaran->pemeriksaan ? 'Ubah catatan pemeriksaan' : 'Catat pemeriksaan' }}
            </h1>
            <p class="text-body-secondary mb-0">
                {{ $pendaftaran->pasien->nama }} · {{ $pendaftaran->tanggal_kunjungan->format('d/m/Y') }}
            </p>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('dokter.pemeriksaan.update', $pendaftaran) }}">
            @csrf
            @method('PUT')

            <section class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4">
                    <div class="mb-3">
                        <label for="keluhan" class="form-label">Keluhan</label>
                        <textarea class="form-control" id="keluhan" name="keluhan" rows="5"
                            maxlength="10000" required>{{ old('keluhan', $pendaftaran->pemeriksaan?->keluhan) }}</textarea>
                    </div>
                    <div>
                        <label for="diagnosis" class="form-label">Diagnosis</label>
                        <textarea class="form-control" id="diagnosis" name="diagnosis" rows="5"
                            maxlength="10000" required>{{ old('diagnosis', $pendaftaran->pemeriksaan?->diagnosis) }}</textarea>
                    </div>
                </div>
                <div class="card-footer bg-white border-0 p-4 d-flex justify-content-end gap-2">
                    <a class="btn btn-outline-secondary"
                        href="{{ route('dokter.pasien.show', $pendaftaran->pasien_id) }}">Batal</a>
                    <button class="btn btn-primary" type="submit">Simpan catatan</button>
                </div>
            </section>
        </form>
    </div>
@endsection
