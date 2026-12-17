@extends('layouts.main')

@section('title', 'Resep Pemeriksaan')

@section('container')
    <div class="container-fluid px-0">
        <div class="mb-4">
            <span class="badge rounded-pill bg-primary-subtle text-primary mb-2">AREA DOKTER</span>
            <h1 class="h3 fw-semibold mb-1">Resep pemeriksaan</h1>
            <p class="text-body-secondary mb-0">
                Daftar ini hanya menampilkan pemeriksaan selesai dari pasien yang berkonsultasi dengan Anda.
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

        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Pasien</th>
                            <th>Tanggal pemeriksaan</th>
                            <th>Nomor antrean</th>
                            <th class="pe-4">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pendaftarans as $pendaftaran)
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-semibold">{{ $pendaftaran->pasien->nama }}</div>
                                    <div class="small text-body-secondary">{{ $pendaftaran->pasien->no_hp }}</div>
                                </td>
                                <td>{{ $pendaftaran->tanggal_kunjungan->format('d/m/Y') }}</td>
                                <td>{{ str_pad((string) $pendaftaran->nomor_antrean, 3, '0', STR_PAD_LEFT) }}</td>
                                <td class="pe-4">
                                    <a class="btn btn-sm btn-primary"
                                        href="{{ route('dokter.resep.create', $pendaftaran) }}">Buat resep</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-body-secondary py-5">
                                    Tidak ada pemeriksaan selesai yang menunggu resep.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($pendaftarans->hasPages())
                <div class="card-footer bg-white border-0 px-4">{{ $pendaftarans->links() }}</div>
            @endif
        </div>
    </div>
@endsection
