@extends('layouts.main')

@section('title', 'Riwayat Pasien')

@section('container')
    <div class="container-fluid px-0">
        <div class="mb-4">
            <h1 class="h3 fw-semibold mb-1">Riwayat pasien</h1>
            <p class="text-body-secondary mb-0">Cari pasien berdasarkan nama atau NIK.</p>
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

        <section class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body p-4">
                <form method="POST"
                    action="{{ auth()->user()->role === 'petugas' ? route('petugas.pasien.search') : route('dokter.pasien.search') }}"
                    class="row g-3 align-items-end">
                    @csrf
                    <div class="col-12 col-md-9">
                        <label for="q" class="form-label">Nama atau NIK</label>
                        <input type="search" class="form-control" id="q" name="q" value="{{ $searchTerm }}"
                            maxlength="255" autocomplete="off" placeholder="Masukkan nama atau NIK">
                    </div>
                    <div class="col-12 col-md-3 d-grid">
                        <button class="btn btn-primary" type="submit">Cari pasien</button>
                    </div>
                </form>
            </div>
        </section>

        <section class="card border-0 shadow-sm rounded-4 overflow-hidden">
            @if ($searchTerm === '')
                <div class="card-body text-center text-body-secondary py-5">
                    Masukkan nama atau NIK untuk mencari pasien.
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">Pasien</th>
                                <th>NIK</th>
                                <th>Jumlah kunjungan</th>
                                <th class="pe-4">Riwayat</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($pasiens as $pasien)
                                <tr>
                                    <td class="ps-4">{{ $pasien->nama }}</td>
                                    <td>
                                        @if ($pasien->no_identitas)
                                            **** **** **** {{ substr($pasien->no_identitas, -4) }}
                                        @else
                                            Belum tercatat
                                        @endif
                                    </td>
                                    <td>{{ $pasien->pendaftarans_count }}</td>
                                    <td class="pe-4">
                                        <a class="btn btn-sm btn-outline-primary"
                                            href="{{ auth()->user()->role === 'petugas' ? route('petugas.pasien.show', $pasien) : route('dokter.pasien.show', $pasien) }}">
                                            Lihat riwayat
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-body-secondary py-5">
                                        Pasien tidak ditemukan.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($pasiens->hasPages())
                    <div class="card-footer bg-white border-0 px-4">{{ $pasiens->links() }}</div>
                @endif
            @endif
        </section>
    </div>
@endsection
