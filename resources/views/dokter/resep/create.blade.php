@extends('layouts.main')

@section('title', 'Buat Resep')

@section('container')
    <div class="container-fluid px-0">
        <div class="mb-4">
            <span class="badge rounded-pill bg-primary-subtle text-primary mb-2">RESEP DOKTER</span>
            <h1 class="h3 fw-semibold mb-1">Buat resep</h1>
            <p class="text-body-secondary mb-0">
                Pasien: {{ $pendaftaran->pasien->nama }} |
                Kunjungan {{ $pendaftaran->tanggal_kunjungan->format('d/m/Y') }}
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

        @if ($obats->isEmpty())
            <div class="alert alert-warning" role="alert">
                Belum ada obat aktif. Hubungi petugas farmasi agar obat dimasukkan ke katalog.
            </div>
        @else
            <form method="POST" action="{{ route('dokter.resep.store', $pendaftaran) }}">
                @csrf
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-header bg-white border-0 p-4">
                        <h2 class="h5 mb-1">Daftar obat</h2>
                        <p class="small text-body-secondary mb-0">
                            Pilih obat, jumlah, dan aturan pakai. Stok diperiksa saat farmasi menyerahkan obat.
                        </p>
                    </div>
                    <div class="card-body p-4">
                        <div id="resep-items" class="d-flex flex-column gap-3">
                            @foreach (old('items', [['obat_id' => '', 'jumlah' => 1, 'aturan_pakai' => '']]) as $index => $item)
                                <div class="row g-2 align-items-end resep-item">
                                    <div class="col-12 col-lg-5">
                                        <label class="form-label" for="obat-{{ $index }}">Obat</label>
                                        <select class="form-select" id="obat-{{ $index }}"
                                            name="items[{{ $index }}][obat_id]" required>
                                            <option value="" disabled @selected(empty($item['obat_id']))>Pilih obat</option>
                                            @foreach ($obats as $obat)
                                                <option value="{{ $obat->id }}"
                                                    @selected(($item['obat_id'] ?? '') == $obat->id)>
                                                    {{ $obat->nama }} ({{ $obat->satuan }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-12 col-sm-3 col-lg-2">
                                        <label class="form-label" for="jumlah-{{ $index }}">Jumlah</label>
                                        <input type="number" class="form-control" id="jumlah-{{ $index }}"
                                            name="items[{{ $index }}][jumlah]"
                                            value="{{ $item['jumlah'] ?? 1 }}" min="1" max="100000" required>
                                    </div>
                                    <div class="col-12 col-sm-7 col-lg-4">
                                        <label class="form-label" for="aturan-{{ $index }}">Aturan pakai</label>
                                        <input type="text" class="form-control" id="aturan-{{ $index }}"
                                            name="items[{{ $index }}][aturan_pakai]"
                                            value="{{ $item['aturan_pakai'] ?? '' }}"
                                            placeholder="Contoh: 3 kali sehari sesudah makan" maxlength="500" required>
                                    </div>
                                    <div class="col-12 col-lg-1">
                                        <button type="button" class="btn btn-outline-danger w-100 hapus-obat"
                                            @disabled($index === 0)>Hapus</button>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <button type="button" class="btn btn-outline-primary mt-3" id="tambah-obat">
                            Tambah obat
                        </button>
                    </div>
                    <div class="card-footer bg-white border-0 p-4 d-flex justify-content-end gap-2">
                        <a href="{{ route('dokter.pemeriksaan.index') }}" class="btn btn-outline-secondary">Batal</a>
                        <button type="submit" class="btn btn-primary">Kirim ke antrean obat</button>
                    </div>
                </div>
            </form>

            <template id="resep-item-template">
                <div class="row g-2 align-items-end resep-item">
                    <div class="col-12 col-lg-5">
                        <label class="form-label" data-label="obat">Obat</label>
                        <select class="form-select" data-name="obat_id" required>
                            <option value="" selected disabled>Pilih obat</option>
                            @foreach ($obats as $obat)
                                <option value="{{ $obat->id }}">{{ $obat->nama }} ({{ $obat->satuan }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-sm-3 col-lg-2">
                        <label class="form-label" data-label="jumlah">Jumlah</label>
                        <input type="number" class="form-control" data-name="jumlah" value="1"
                            min="1" max="100000" required>
                    </div>
                    <div class="col-12 col-sm-7 col-lg-4">
                        <label class="form-label" data-label="aturan_pakai">Aturan pakai</label>
                        <input type="text" class="form-control" data-name="aturan_pakai"
                            placeholder="Contoh: 3 kali sehari sesudah makan" maxlength="500" required>
                    </div>
                    <div class="col-12 col-lg-1">
                        <button type="button" class="btn btn-outline-danger w-100 hapus-obat">Hapus</button>
                    </div>
                </div>
            </template>
        @endif
    </div>

    @if ($obats->isNotEmpty())
        <script>
            const resepItems = document.getElementById('resep-items');
            const resepItemTemplate = document.getElementById('resep-item-template');
            let nextResepIndex = resepItems.querySelectorAll('.resep-item').length;

            document.getElementById('tambah-obat').addEventListener('click', () => {
                if (resepItems.querySelectorAll('.resep-item').length >= 30) {
                    return;
                }

                const item = resepItemTemplate.content.cloneNode(true);
                item.querySelectorAll('[data-label]').forEach((label) => {
                    label.htmlFor = `${label.dataset.label}-${nextResepIndex}`;
                });
                item.querySelectorAll('[data-name]').forEach((input) => {
                    const field = input.dataset.name;
                    input.id = `${field}-${nextResepIndex}`;
                    input.name = `items[${nextResepIndex}][${field}]`;
                });
                resepItems.appendChild(item);
                nextResepIndex++;
            });

            resepItems.addEventListener('click', (event) => {
                if (event.target.matches('.hapus-obat') && resepItems.querySelectorAll('.resep-item').length > 1) {
                    event.target.closest('.resep-item').remove();
                }
            });
        </script>
    @endif
@endsection
