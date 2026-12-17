@extends('layouts.main')

@section('title', 'Riwayat Kunjungan')

@section('container')
    <div class="container-fluid px-0">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-start gap-3 mb-4">
            <div>
                <h1 class="h3 fw-semibold mb-1">Riwayat kunjungan</h1>
                <div class="text-body-secondary">{{ $pasien->nama }}</div>
                <div class="small text-body-secondary">
                    NIK:
                    @if ($pasien->no_identitas)
                        **** **** **** {{ substr($pasien->no_identitas, -4) }}
                    @else
                        Belum tercatat
                    @endif
                </div>
            </div>
            <a class="btn btn-outline-secondary"
                href="{{ auth()->user()->role === 'petugas' ? route('petugas.pasien.index') : route('dokter.pasien.index') }}">
                Kembali ke pencarian
            </a>
        </div>

        @if (session('success'))
            <div class="alert alert-success" role="status">{{ session('success') }}</div>
        @endif

        <div class="d-flex flex-column gap-3">
            @forelse ($pendaftarans as $pendaftaran)
                <section class="card border-0 shadow-sm rounded-4">
                    <div class="card-header bg-white border-0 p-4">
                        <div class="d-flex flex-column flex-md-row justify-content-between gap-2">
                            <div>
                                <h2 class="h5 mb-1">
                                    {{ $pendaftaran->tanggal_kunjungan->format('d/m/Y') }}
                                    · {{ $pendaftaran->staff->nama }}
                                </h2>
                                <span class="badge text-bg-light">{{ $pendaftaran->status_label }}</span>
                            </div>
                            @if (
                                auth()->user()->role === 'dokter'
                                && in_array($pendaftaran->status, [
                                    \App\Models\Pendaftaran::STATUS_DILAYANI,
                                    \App\Models\Pendaftaran::STATUS_SELESAI,
                                ], true)
                            )
                                <a class="btn btn-sm btn-outline-primary align-self-md-start"
                                    href="{{ route('dokter.pemeriksaan.edit', $pendaftaran) }}">
                                    {{ $pendaftaran->pemeriksaan ? 'Ubah catatan pemeriksaan' : 'Catat pemeriksaan' }}
                                </a>
                            @endif
                        </div>
                    </div>

                    <div class="card-body px-4 pt-0">
                        <div class="row g-4">
                            <div class="col-12 col-lg-6">
                                <h3 class="h6">Keluhan</h3>
                                <p class="mb-0">{{ $pendaftaran->pemeriksaan?->keluhan ?? 'Belum ada catatan pemeriksaan.' }}</p>
                            </div>
                            <div class="col-12 col-lg-6">
                                <h3 class="h6">Diagnosis</h3>
                                <p class="mb-0">{{ $pendaftaran->pemeriksaan?->diagnosis ?? 'Belum ada diagnosis.' }}</p>
                            </div>
                        </div>

                        <hr>

                        <h3 class="h6">Resep</h3>
                        @if ($pendaftaran->resep)
                            <div class="mb-2">
                                <span class="badge text-bg-primary">{{ $pendaftaran->resep->status_label }}</span>
                            </div>
                            <ul class="mb-0">
                                @foreach ($pendaftaran->resep->items as $item)
                                    <li>
                                        {{ $item->obat->nama }} — {{ $item->jumlah }} {{ $item->obat->satuan }}.
                                        {{ $item->aturan_pakai }}
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="text-body-secondary mb-0">Belum ada resep.</p>
                        @endif
                    </div>
                </section>
            @empty
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-body text-center text-body-secondary py-5">
                        Belum ada kunjungan yang dapat ditampilkan.
                    </div>
                </div>
            @endforelse
        </div>

        @if ($pendaftarans->hasPages())
            <div class="mt-4">{{ $pendaftarans->links() }}</div>
        @endif
    </div>
@endsection
