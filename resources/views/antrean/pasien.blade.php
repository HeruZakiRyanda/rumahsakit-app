@extends('layouts.main')

@section('title', 'Antrean Pemeriksaan')

@section('container')
    <div class="container-fluid px-0">
        <div class="mb-4">
            <span class="badge rounded-pill bg-primary-subtle text-primary mb-2">LAYANAN HARI INI</span>
            <h1 class="h3 fw-semibold mb-1">Antrean Pemeriksaan</h1>
            <p class="text-body-secondary mb-0">Antrean hanya berisi pendaftaran yang sudah disetujui petugas.</p>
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

        <div class="row g-3 mb-4">
            <div class="col-12 col-md-4">
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-body">
                        <p class="small text-body-secondary mb-1">Menunggu</p>
                        <h2 class="h3 mb-0" data-summary-waiting>{{ $jumlahMenunggu }}</h2>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-body">
                        <p class="small text-body-secondary mb-1">Sedang dilayani</p>
                        <h2 class="h3 mb-0" data-summary-serving>{{ $jumlahDilayani }}</h2>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-body">
                        <p class="small text-body-secondary mb-1">Selesai diperiksa</p>
                        <h2 class="h3 mb-0" data-summary-completed>{{ $jumlahSelesai }}</h2>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="card-header bg-white border-0 p-4">
                <h2 class="h5 mb-1">Daftar antrean hari ini</h2>
                <p class="small text-body-secondary mb-0">{{ today()->format('d/m/Y') }}</p>
            </div>

            <div data-queue-table-wrapper>
                <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Nomor</th>
                            <th>Pasien</th>
                            <th>Dokter</th>
                            <th>Jam</th>
                            <th>Status</th>
                            <th class="pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pendaftarans as $pendaftaran)
                            <tr>
                                <td class="ps-4 fw-semibold">
                                    {{ str_pad((string) $pendaftaran->nomor_antrean, 3, '0', STR_PAD_LEFT) }}
                                </td>
                                <td>
                                    {{ $pendaftaran->pasien->nama }}
                                    <div class="small text-body-secondary">{{ $pendaftaran->pasien->no_hp }}</div>
                                </td>
                                <td>{{ $pendaftaran->staff->nama }}</td>
                                <td>{{ substr($pendaftaran->jam, 0, 5) }}</td>
                                <td>
                                    @if ($pendaftaran->status === \App\Models\Pendaftaran::STATUS_DISETUJUI)
                                        <span class="badge bg-warning-subtle text-warning-emphasis">Menunggu</span>
                                    @elseif ($pendaftaran->status === \App\Models\Pendaftaran::STATUS_DILAYANI)
                                        <span class="badge bg-primary-subtle text-primary">Sedang dilayani</span>
                                    @else
                                        <span class="badge bg-success-subtle text-success">Selesai</span>
                                    @endif
                                </td>
                                <td class="pe-4">
                                    @if ($pendaftaran->status === \App\Models\Pendaftaran::STATUS_DISETUJUI)
                                        <span class="small text-body-secondary">Menunggu panggilan berikutnya</span>
                                    @elseif ($pendaftaran->status === \App\Models\Pendaftaran::STATUS_DILAYANI)
                                        <form method="POST"
                                            action="{{ route('petugas.antrean.update-status', $pendaftaran) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status"
                                                value="{{ \App\Models\Pendaftaran::STATUS_SELESAI }}">
                                            <button type="submit" class="btn btn-sm btn-outline-success">
                                                Selesaikan
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-body-secondary">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-body-secondary py-5">
                                    Belum ada antrean yang disetujui untuk hari ini.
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
    </div>

    <script>
        (() => {
            const board = document.querySelector('[data-queue-board]');
            const tableWrapper = document.querySelector('[data-queue-table-wrapper]');
            const waitingCount = document.querySelector('[data-summary-waiting]');
            const servingCount = document.querySelector('[data-summary-serving]');
            const completedCount = document.querySelector('[data-summary-completed]');

            if (!board) {
                return;
            }

            let isSyncingTable = false;

            board.addEventListener('queue:updated', async (event) => {
                const summary = event.detail?.summary;

                if (summary) {
                    if (waitingCount) {
                        waitingCount.textContent = String(summary.waiting ?? 0);
                    }

                    if (servingCount) {
                        servingCount.textContent = String(summary.serving ?? 0);
                    }

                    if (completedCount) {
                        completedCount.textContent = String(summary.completed ?? 0);
                    }
                }

                if (!event.detail?.changed || !tableWrapper || isSyncingTable) {
                    return;
                }

                isSyncingTable = true;

                try {
                    const response = await fetch(window.location.href, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        cache: 'no-store',
                    });

                    if (!response.ok) {
                        return;
                    }

                    const html = await response.text();
                    const parsed = new DOMParser().parseFromString(html, 'text/html');
                    const nextWrapper = parsed.querySelector('[data-queue-table-wrapper]');

                    if (nextWrapper) {
                        tableWrapper.replaceChildren(...nextWrapper.childNodes);
                    }
                } catch (error) {
                    console.error('Gagal menyinkronkan tabel antrean:', error);
                } finally {
                    isSyncingTable = false;
                }
            });
        })();
    </script>
@endsection
