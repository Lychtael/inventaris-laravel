<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight">Cetak Label Aset</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
            <div class="card shadow-sm">
                <div class="card-body">
                    @if (session('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                    @endif
                    @if (session('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif

                    <p class="text-muted">
                        Label 2 kolom berisi nama barang, kode lokasi SKPD + tahun, kode barang + register, dan QR.
                        QR bisa di-scan dengan kamera HP untuk langsung membuka halaman aset (perlu login).
                        Isi dulu <a href="{{ route('dinas.index') }}">Nomor Kode Lokasi</a> di master Dinas.
                    </p>

                    <form action="{{ route('label.cetak') }}" method="GET" target="_blank">
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label" for="id_dinas">Dinas</label>
                                <select class="form-select" name="id_dinas" id="id_dinas">
                                    <option value="">Semua</option>
                                    @foreach ($dinas_list as $d)
                                        <option value="{{ $d->id }}" @selected(old('id_dinas') == $d->id)>{{ $d->nama_dinas }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label" for="id_bidang">Bidang</label>
                                <select class="form-select" name="id_bidang" id="id_bidang">
                                    <option value="">Semua</option>
                                    @foreach ($bidang_list as $b)
                                        <option value="{{ $b->id }}" @selected(old('id_bidang') == $b->id)>{{ $b->nama_bidang }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label" for="id_lokasi">Lokasi / Ruangan</label>
                                <select class="form-select" name="id_lokasi" id="id_lokasi">
                                    <option value="">Semua</option>
                                    @foreach ($lokasi_list as $l)
                                        <option value="{{ $l->id }}" @selected(old('id_lokasi') == $l->id)>{{ $l->nama_lokasi }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label" for="kib">KIB</label>
                                <select class="form-select" name="kib" id="kib">
                                    <option value="">Semua</option>
                                    @foreach ($daftar_kib as $kode => $nama)
                                        <option value="{{ $kode }}" @selected(old('kib') === $kode)>{{ $nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label" for="status_label">Status Label</label>
                                <select class="form-select" name="status_label" id="status_label">
                                    <option value="belum" @selected(old('status_label', 'belum') === 'belum')>Belum dilabel</option>
                                    <option value="sudah" @selected(old('status_label') === 'sudah')>Sudah dilabel (cetak ulang)</option>
                                    <option value="semua" @selected(old('status_label') === 'semua')>Semua</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label" for="kertas">Kertas</label>
                                <select class="form-select" name="kertas" id="kertas">
                                    <option value="A4">A4</option>
                                    <option value="F4" @selected(old('kertas') === 'F4')>F4 / Folio</option>
                                </select>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <small class="text-muted">Maksimal {{ \App\Http\Controllers\LabelController::MAKS_LABEL }} label sekali cetak. Setelah ditempel, klik "Tandai Sudah Dilabel" di halaman cetak.</small>
                            <button type="submit" class="btn btn-primary">Tampilkan Label</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
