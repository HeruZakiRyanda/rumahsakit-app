@extends('layouts.main')

@section('title', 'Verifikasi Pendaftaran')

@section('container')
    <div class="container-fluid px-0">
        <div class="mb-4">
            <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis mb-2">AREA PETUGAS</span>
            <h1 class="h3 fw-semibold mb-1">Verifikasi pendaftaran</h1>
            <p class="text-body-secondary mb-0">Periksa data dan jadwal sebelum menyetujui pendaftaran.</p>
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
                            <th>Nomor antrean</th>
                            <th>Dokter</th>
                            <th>Jadwal kunjungan</th>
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
                                <td class="fw-semibold">
                                    {{ $pendaftaran->nomor_antrean
                                        ? str_pad((string) $pendaftaran->nomor_antrean, 3, '0', STR_PAD_LEFT)
                                        : '-' }}
                                </td>
                                <td>{{ $pendaftaran->staff->nama }}</td>
                                <td>
                                    <div>{{ $pendaftaran->tanggal_kunjungan->format('d/m/Y') }}</div>
                                    <div class="small text-body-secondary">
                                        {{ $pendaftaran->jam }} - praktik {{ $pendaftaran->staff->hari }}
                                    </div>
                                </td>
                                <td class="pe-4">
                                    <div class="d-flex flex-column flex-xl-row gap-2">
                                        <form method="POST"
                                            action="{{ route('petugas.pendaftaran.approve', $pendaftaran) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-success">Setujui</button>
                                        </form>

                                        <form method="POST"
                                            action="{{ route('petugas.pendaftaran.reject', $pendaftaran) }}"
                                            class="d-flex flex-column flex-sm-row gap-2">
                                            @csrf
                                            <input type="text" name="alasan_penolakan"
                                                class="form-control form-control-sm"
                                                placeholder="Alasan penolakan" maxlength="1000" required>
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Tolak</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-body-secondary py-5">
                                    Tidak ada pendaftaran yang menunggu verifikasi.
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
