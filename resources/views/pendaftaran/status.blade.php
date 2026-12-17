@extends('layouts.main')

@section('title', 'Antrean Saya')

@section('container')
    <div class="container-fluid px-0">
        <div class="mb-4">
            <span class="badge rounded-pill bg-primary-subtle text-primary mb-2">ANTREAN PASIEN</span>
            <h1 class="h3 fw-semibold mb-1">Status pendaftaran</h1>
            <p class="text-body-secondary mb-0">
                Simpan tautan halaman ini untuk memeriksa status pendaftaran Anda.
            </p>
        </div>

        @if (session('success'))
            <div class="alert alert-success" role="status">{{ session('success') }}</div>
        @endif

        <div class="row justify-content-center">
            <div class="col-12 col-lg-8 col-xl-6">
                <section class="card border-0 shadow-sm rounded-4">
                    <div class="card-body p-4 p-md-5">
                        <div class="d-flex flex-column flex-sm-row align-items-sm-start justify-content-between gap-3 mb-4">
                            <div>
                                <div class="small text-body-secondary mb-1">Nomor antrean</div>
                                <div class="display-4 fw-semibold text-primary">
                                    {{ str_pad((string) $pendaftaran->nomor_antrean, 3, '0', STR_PAD_LEFT) }}
                                </div>
                            </div>
                            @if ($pendaftaran->status === \App\Models\Pendaftaran::STATUS_MENUNGGU_VERIFIKASI)
                                <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis fs-6">
                                    Menunggu verifikasi
                                </span>
                            @elseif ($pendaftaran->status === \App\Models\Pendaftaran::STATUS_DISETUJUI)
                                <span class="badge rounded-pill bg-success-subtle text-success fs-6">
                                    Masuk antrean pemeriksaan
                                </span>
                            @elseif ($pendaftaran->status === \App\Models\Pendaftaran::STATUS_DILAYANI)
                                <span class="badge rounded-pill bg-primary-subtle text-primary fs-6">
                                    Sedang dilayani
                                </span>
                            @elseif ($pendaftaran->status === \App\Models\Pendaftaran::STATUS_SELESAI)
                                <span class="badge rounded-pill bg-success-subtle text-success fs-6">
                                    Pemeriksaan selesai
                                </span>
                            @else
                                <span class="badge rounded-pill bg-danger-subtle text-danger fs-6">
                                    Pendaftaran ditolak
                                </span>
                            @endif
                        </div>

                        <div class="border-top pt-4">
                            <h2 class="h5 fw-semibold">{{ $pendaftaran->pasien->nama }}</h2>
                            <dl class="row mb-0">
                                <dt class="col-sm-4 text-body-secondary fw-normal">Dokter</dt>
                                <dd class="col-sm-8">{{ $pendaftaran->staff->nama }}</dd>

                                <dt class="col-sm-4 text-body-secondary fw-normal">Tanggal kunjungan</dt>
                                <dd class="col-sm-8">{{ $pendaftaran->tanggal_kunjungan->format('d/m/Y') }}</dd>

                                <dt class="col-sm-4 text-body-secondary fw-normal">Jam praktik</dt>
                                <dd class="col-sm-8">{{ substr($pendaftaran->jam, 0, 5) }}</dd>
                            </dl>
                        </div>

                        @if ($pendaftaran->status === \App\Models\Pendaftaran::STATUS_MENUNGGU_VERIFIKASI)
                            <div class="alert alert-warning mb-0 mt-4" role="status">
                                Nomor antrean sudah disiapkan. Anda akan masuk ke antrean pemeriksaan setelah petugas
                                memverifikasi pendaftaran ini.
                            </div>
                        @elseif ($pendaftaran->status === \App\Models\Pendaftaran::STATUS_DITOLAK)
                            <div class="alert alert-danger mb-0 mt-4" role="alert">
                                <div class="fw-semibold">Alasan penolakan</div>
                                <div>{{ $pendaftaran->alasan_penolakan }}</div>
                            </div>
                        @endif
                    </div>
                </section>
            </div>
        </div>

        <section class="card border-0 shadow-sm rounded-4 mt-4" aria-labelledby="doctor-queue-title">
            <div class="card-header bg-white border-0 p-4">
                <h2 class="h5 fw-semibold mb-1" id="doctor-queue-title">Antrean pemeriksaan dokter</h2>
                <p class="small text-body-secondary mb-0">
                    {{ $pendaftaran->staff->nama }} · {{ $pendaftaran->tanggal_kunjungan->format('d/m/Y') }}
                </p>
                @if ($pendaftaran->status === \App\Models\Pendaftaran::STATUS_MENUNGGU_VERIFIKASI)
                    <p class="small text-body-secondary mt-2 mb-0">
                        Nomor Anda belum masuk daftar ini. Pasien baru ditampilkan setelah diverifikasi.
                    </p>
                @endif
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Nomor antrean</th>
                            <th>Status</th>
                            <th class="pe-4">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($antreanDokter as $antrian)
                            <tr @class(['table-primary' => $antrian->is($pendaftaran)])>
                                <td class="ps-4 fw-semibold">
                                    {{ str_pad((string) $antrian->nomor_antrean, 3, '0', STR_PAD_LEFT) }}
                                </td>
                                <td>
                                    @if ($antrian->status === \App\Models\Pendaftaran::STATUS_DISETUJUI)
                                        <span class="badge bg-warning-subtle text-warning-emphasis">Menunggu giliran</span>
                                    @elseif ($antrian->status === \App\Models\Pendaftaran::STATUS_DILAYANI)
                                        <span class="badge bg-primary-subtle text-primary">Sedang dilayani</span>
                                    @else
                                        <span class="badge bg-success-subtle text-success">Selesai</span>
                                    @endif
                                </td>
                                <td class="pe-4">
                                    @if ($antrian->is($pendaftaran))
                                        <span class="badge bg-primary">Antrean Anda</span>
                                    @else
                                        <span class="text-body-secondary">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center text-body-secondary py-5">
                                    Belum ada pasien yang masuk antrean untuk dokter dan tanggal ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($antreanDokter->hasPages())
                <div class="card-footer bg-white border-0 px-4">{{ $antreanDokter->links() }}</div>
            @endif
        </section>
    </div>
@endsection
