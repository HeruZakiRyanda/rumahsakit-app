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
                                <div class="display-4 fw-semibold text-primary" data-patient-queue-number>
                                    {{ $pendaftaran->nomor_antrean
                                        ? str_pad((string) $pendaftaran->nomor_antrean, 3, '0', STR_PAD_LEFT)
                                        : '—' }}
                                </div>
                            </div>
                            @if ($pendaftaran->status === \App\Models\Pendaftaran::STATUS_MENUNGGU_VERIFIKASI)
                                <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis fs-6"
                                    data-patient-queue-status>
                                    Menunggu verifikasi
                                </span>
                            @elseif ($pendaftaran->status === \App\Models\Pendaftaran::STATUS_DISETUJUI)
                                <span class="badge rounded-pill bg-success-subtle text-success fs-6"
                                    data-patient-queue-status>
                                    Masuk antrean pemeriksaan
                                </span>
                            @elseif ($pendaftaran->status === \App\Models\Pendaftaran::STATUS_DILAYANI)
                                <span class="badge rounded-pill bg-primary-subtle text-primary fs-6"
                                    data-patient-queue-status>
                                    Sedang dilayani
                                </span>
                            @elseif ($pendaftaran->status === \App\Models\Pendaftaran::STATUS_SELESAI)
                                <span class="badge rounded-pill bg-success-subtle text-success fs-6"
                                    data-patient-queue-status>
                                    Pemeriksaan selesai
                                </span>
                            @else
                                <span class="badge rounded-pill bg-danger-subtle text-danger fs-6"
                                    data-patient-queue-status>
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

                        <div class="mt-4" data-patient-status-messages>
                            @if ($pendaftaran->status === \App\Models\Pendaftaran::STATUS_MENUNGGU_VERIFIKASI)
                                <div class="alert alert-warning mb-0" role="status"
                                    data-pending-verification-notice>
                                    Nomor antrean sudah disiapkan. Anda akan masuk ke antrean pemeriksaan setelah petugas
                                    memverifikasi pendaftaran ini.
                                </div>
                            @elseif ($pendaftaran->status === \App\Models\Pendaftaran::STATUS_DITOLAK)
                                <div class="alert alert-danger mb-0" role="alert" data-rejection-notice>
                                    <div class="fw-semibold">Alasan penolakan</div>
                                    <div data-rejection-reason>{{ $pendaftaran->alasan_penolakan }}</div>
                                </div>
                            @endif
                        </div>
                    </div>
                </section>
            </div>
        </div>

        @include('antrean.board', ['snapshotUrl' => $snapshotUrl])
    </div>
@endsection
