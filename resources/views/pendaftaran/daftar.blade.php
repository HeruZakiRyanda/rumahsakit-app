@extends('layouts.main')

@section('title', 'Pendaftaran Pasien')

@section('container')
    <div class="container-fluid px-0">
        <div class="mb-4">
            <span class="badge rounded-pill bg-primary-subtle text-primary mb-2">PENDAFTARAN</span>
            <h1 class="h3 fw-semibold mb-1">Pendaftaran Pasien</h1>
            <p class="text-body-secondary mb-0">
                Isi data diri dan jadwal yang diinginkan. Petugas akan memverifikasi pendaftaran Anda.
            </p>
        </div>

        <div class="row justify-content-center">
            <div class="col-12 col-xl-9">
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

                <form action="{{ route('pendaftaran.store') }}" method="POST">
                    @csrf

                    <section class="card border-0 shadow-sm rounded-4 mb-4">
                        <div class="card-header bg-white border-0 px-4 pt-4 pb-0">
                            <h2 class="h5 fw-semibold mb-1">Data diri</h2>
                            <p class="small text-body-secondary mb-0">
                                Informasi ini digunakan untuk proses pendaftaran.
                            </p>
                        </div>
                        <div class="card-body p-4">
                            <div class="row g-3">
                                <div class="col-12 col-md-6">
                                    <label for="nama" class="form-label">Nama lengkap</label>
                                    <input type="text" class="form-control" id="nama" name="nama"
                                        value="{{ old('nama') }}" autocomplete="name" required>
                                </div>

                                <div class="col-12 col-md-6">
                                    <label for="tgl_lahir" class="form-label">Tanggal lahir</label>
                                    <input type="date" class="form-control" id="tgl_lahir" name="tgl_lahir"
                                        value="{{ old('tgl_lahir') }}" max="{{ today()->toDateString() }}" required>
                                </div>

                                <div class="col-12 col-md-6">
                                    <label for="jenis_kelamin" class="form-label">Jenis kelamin</label>
                                    <select class="form-select" id="jenis_kelamin" name="jenis_kelamin" required>
                                        <option value="" selected disabled>Pilih jenis kelamin</option>
                                        <option value="L" @selected(old('jenis_kelamin') === 'L')>Laki-laki</option>
                                        <option value="P" @selected(old('jenis_kelamin') === 'P')>Perempuan</option>
                                    </select>
                                </div>

                                <div class="col-12 col-md-6">
                                    <label for="no_hp" class="form-label">Nomor telepon</label>
                                    <input type="tel" class="form-control" id="no_hp" name="no_hp"
                                        value="{{ old('no_hp') }}" autocomplete="tel"
                                        placeholder="Contoh: 081234567890" required>
                                </div>

                                <div class="col-12">
                                    <label for="alamat" class="form-label">Alamat</label>
                                    <textarea class="form-control" id="alamat" name="alamat" rows="3"
                                        autocomplete="street-address" required>{{ old('alamat') }}</textarea>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section class="card border-0 shadow-sm rounded-4 mb-4">
                        <div class="card-header bg-white border-0 px-4 pt-4 pb-0">
                            <h2 class="h5 fw-semibold mb-1">Jadwal yang diinginkan</h2>
                            <p class="small text-body-secondary mb-0">
                                Pilihan dokter dan jam praktik akan disesuaikan dengan jadwal yang tersedia.
                            </p>
                        </div>
                        <div class="card-body p-4">
                            <div class="row g-3">
                                <div class="col-12 col-md-6">
                                    <label for="staff_id" class="form-label">Dokter</label>
                                    <select class="form-select" id="staff_id" name="staff_id" required>
                                        <option value="" disabled @selected(! old('staff_id'))>Pilih dokter</option>
                                        @foreach ($staffs as $staff)
                                            <option value="{{ $staff->id }}"
                                                data-hari="{{ $staff->hari }}"
                                                data-jam="{{ $staff->jam }}"
                                                @selected(old('staff_id') == $staff->id)>
                                                {{ $staff->nama }} - {{ $staff->hari }}, {{ substr($staff->jam, 0, 5) }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <div class="form-text">Hari dan jam praktik mengikuti jadwal dokter.</div>
                                </div>

                                <div class="col-12 col-md-6">
                                    <label for="tanggal_kunjungan" class="form-label">Tanggal kunjungan</label>
                                    <input type="date" class="form-control" id="tanggal_kunjungan"
                                        name="tanggal_kunjungan" value="{{ old('tanggal_kunjungan') }}"
                                        min="{{ today()->toDateString() }}" required>
                                </div>

                                <div class="col-12 col-md-6">
                                    <label for="hari_praktik" class="form-label">Hari praktik</label>
                                    <input type="text" class="form-control" id="hari_praktik" readonly>
                                </div>

                                <div class="col-12 col-md-6">
                                    <label for="jam_praktik" class="form-label">Jam praktik</label>
                                    <input type="text" class="form-control" id="jam_praktik" readonly>
                                </div>
                            </div>
                        </div>
                    </section>

                    <div class="alert alert-light border text-body-secondary rounded-4" role="note">
                        Nomor antrean ditentukan setelah pendaftaran dikirim. Pasien baru masuk ke antrean pemeriksaan
                        setelah petugas menyetujui pendaftaran.
                    </div>

                    <div class="d-flex flex-column flex-sm-row justify-content-end gap-2">
                        <a href="/" class="btn btn-outline-secondary">Batal</a>
                        <button type="submit" class="btn btn-primary px-4">Kirim pendaftaran</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        const staffSelect = document.getElementById('staff_id');
        const hariPraktik = document.getElementById('hari_praktik');
        const jamPraktik = document.getElementById('jam_praktik');

        function updateJadwalPraktik() {
            const selectedStaff = staffSelect.selectedOptions[0];

            hariPraktik.value = selectedStaff?.dataset.hari ?? '';
            jamPraktik.value = selectedStaff?.dataset.jam?.slice(0, 5) ?? '';
        }

        staffSelect.addEventListener('change', updateJadwalPraktik);
        updateJadwalPraktik();
    </script>
@endsection