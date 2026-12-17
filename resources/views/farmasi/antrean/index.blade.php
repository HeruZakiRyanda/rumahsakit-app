@extends('layouts.main')

@section('title', 'Antrean Obat & Stok')

@section('container')
    <div class="container-fluid px-0">
        <div class="mb-4">
            <span class="badge rounded-pill bg-success-subtle text-success mb-2">AREA FARMASI</span>
            <h1 class="h3 fw-semibold mb-1">Antrean obat dan stok</h1>
            <p class="text-body-secondary mb-0">
                Periksa resep dokter, serahkan obat, dan kelola stok obat.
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

        <section class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
            <div class="card-header bg-white border-0 p-4">
                <h2 class="h5 mb-1">Antrean resep aktif</h2>
                <p class="small text-body-secondary mb-0">Stok dikurangi saat penyerahan diselesaikan.</p>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Pasien / Dokter</th>
                            <th>Obat dan aturan pakai</th>
                            <th>Status</th>
                            <th>Stok</th>
                            <th class="pe-4">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($resepAktif as $itemResep)
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-semibold">{{ $itemResep->pendaftaran->pasien->nama }}</div>
                                    <div class="small text-body-secondary">
                                        {{ $itemResep->pendaftaran->pasien->no_hp }}
                                    </div>
                                    <div class="small text-body-secondary">
                                        Dokter: {{ $itemResep->pendaftaran->staff->nama }}
                                    </div>
                                </td>
                                <td>
                                    @foreach ($itemResep->items as $item)
                                        <div class="{{ $loop->last ? '' : 'mb-2' }}">
                                            <span class="fw-semibold">
                                                {{ $item->obat->nama }} — {{ $item->jumlah }} {{ $item->obat->satuan }}
                                            </span>
                                            <div class="small text-body-secondary">{{ $item->aturan_pakai }}</div>
                                        </div>
                                    @endforeach
                                </td>
                                <td><span class="badge text-bg-primary">{{ $itemResep->status_label }}</span></td>
                                <td>
                                    @foreach ($itemResep->items as $item)
                                        <div>{{ $item->obat->nama }}: {{ $item->obat->stok }} {{ $item->obat->satuan }}</div>
                                    @endforeach
                                </td>
                                <td class="pe-4">
                                    <form method="POST" action="{{ route('farmasi.resep.update-status', $itemResep) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="{{ $itemResep->nextStatus() }}">
                                        <button type="submit" class="btn btn-sm btn-success">
                                            {{ $itemResep->nextStatusLabel() }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-body-secondary py-5">
                                    Belum ada resep di antrean obat.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($resepAktif->hasPages())
                <div class="card-footer bg-white border-0 px-4">{{ $resepAktif->links() }}</div>
            @endif
        </section>

        <section class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
            <div class="card-header bg-white border-0 p-4">
                <h2 class="h5 mb-1">Katalog dan stok obat</h2>
                <p class="small text-body-secondary mb-0">Tambah obat baru atau catat stok masuk.</p>
            </div>
            <div class="card-body border-bottom p-4">
                <form method="POST" action="{{ route('farmasi.obat.store') }}"
                    class="row g-3 align-items-end">
                    @csrf
                    <div class="col-12 col-md-4">
                        <label for="nama-obat" class="form-label">Nama obat</label>
                        <input type="text" class="form-control" id="nama-obat" name="nama"
                            value="{{ old('nama') }}" maxlength="255" required>
                    </div>
                    <div class="col-12 col-md-3">
                        <label for="satuan-obat" class="form-label">Satuan</label>
                        <input type="text" class="form-control" id="satuan-obat" name="satuan"
                            value="{{ old('satuan') }}" placeholder="tablet, kapsul, botol" maxlength="40" required>
                    </div>
                    <div class="col-12 col-md-2">
                        <label for="stok-awal" class="form-label">Stok awal</label>
                        <input type="number" class="form-control" id="stok-awal" name="stok"
                            value="{{ old('stok', 0) }}" min="0" max="1000000" required>
                    </div>
                    <div class="col-12 col-md-3">
                        <button class="btn btn-primary" type="submit">Tambah ke katalog</button>
                    </div>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Obat</th>
                            <th>Stok tersedia</th>
                            <th class="pe-4">Catat stok masuk</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($obats as $obat)
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-semibold">{{ $obat->nama }}</div>
                                    <div class="small text-body-secondary">{{ $obat->satuan }}</div>
                                </td>
                                <td>{{ $obat->stok }} {{ $obat->satuan }}</td>
                                <td class="pe-4">
                                    <form method="POST" action="{{ route('farmasi.obat.add-stock', $obat) }}"
                                        class="d-flex gap-2">
                                        @csrf
                                        <input type="number" class="form-control form-control-sm"
                                            name="jumlah" min="1" max="1000000"
                                            aria-label="Jumlah stok masuk untuk {{ $obat->nama }}" required>
                                        <button class="btn btn-sm btn-outline-primary text-nowrap" type="submit">
                                            Tambah stok
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center text-body-secondary py-4">
                                    Katalog obat masih kosong.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($obats->hasPages())
                <div class="card-footer bg-white border-0 px-4">{{ $obats->appends(request()->except('obat_page'))->links() }}</div>
            @endif
        </section>

        <section class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="card-header bg-white border-0 p-4">
                <h2 class="h5 mb-1">Resep selesai</h2>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Pasien</th>
                            <th>Obat</th>
                            <th>Status</th>
                            <th>Waktu penyerahan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($resepSelesai as $resepSelesaiItem)
                            <tr>
                                <td class="ps-4">{{ $resepSelesaiItem->pendaftaran->pasien->nama }}</td>
                                <td>
                                    @foreach ($resepSelesaiItem->items as $item)
                                        <div>{{ $item->obat->nama }} — {{ $item->jumlah }} {{ $item->obat->satuan }}</div>
                                    @endforeach
                                </td>
                                <td><span class="badge text-bg-success">{{ $resepSelesaiItem->status_label }}</span></td>
                                <td>{{ $resepSelesaiItem->diserahkan_pada?->format('d/m/Y H:i') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-body-secondary py-4">
                                    Belum ada resep yang diserahkan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($resepSelesai->hasPages())
                <div class="card-footer bg-white border-0 px-4">
                    {{ $resepSelesai->appends(request()->except('diserahkan_page'))->links() }}
                </div>
            @endif
        </section>
    </div>
@endsection
