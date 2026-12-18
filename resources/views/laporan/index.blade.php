<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight">
            {{ __('Laporan Inventaris') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="card shadow-sm">
                <div class="card-body">
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form id="form-laporan" method="GET" target="_blank">
                        <h5 class="mb-3">1. Jenis Laporan</h5>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <select class="form-select" id="jenis" required>
                                    @foreach ($jenis_laporan as $kunci => $nama)
                                        <option value="{{ route('laporan.tampil', $kunci) }}" data-jenis="{{ $kunci }}" @selected(request('jenis') === $kunci)>{{ $nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <h5 class="mb-3">2. Filter Aset</h5>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="id_dinas" class="form-label">SKPD / Dinas</label>
                                <select class="form-select" id="id_dinas" name="id_dinas">
                                    <option value="">Semua</option>
                                    @foreach ($dinas_list as $dinas)
                                        <option value="{{ $dinas->id }}">{{ $dinas->nama_dinas }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="id_bidang" class="form-label">Bidang</label>
                                <select class="form-select" id="id_bidang" name="id_bidang">
                                    <option value="">Semua</option>
                                    @foreach ($bidang_list as $bidang)
                                        <option value="{{ $bidang->id }}" data-dinas="{{ $bidang->id_dinas }}">{{ $bidang->nama_bidang }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="id_lokasi" class="form-label">Lokasi / Ruangan</label>
                                <select class="form-select" id="id_lokasi" name="id_lokasi">
                                    <option value="">Semua</option>
                                    @foreach ($lokasi_list as $lokasi)
                                        <option value="{{ $lokasi->id }}">{{ $lokasi->nama_lokasi }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4 mb-3" data-untuk="buku-inventaris kib rekap mutasi penyusutan">
                                <label for="kib" class="form-label">KIB</label>
                                <select class="form-select" id="kib" name="kib">
                                    <option value="">Semua</option>
                                    @foreach ($daftar_kib as $kode => $nama)
                                        <option value="{{ $kode }}">{{ $nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2 mb-3">
                                <label for="tahun_dari" class="form-label">Tahun Perolehan Dari</label>
                                <input type="number" class="form-control" id="tahun_dari" name="tahun_dari" min="1900" max="2100">
                            </div>
                            <div class="col-md-2 mb-3">
                                <label for="tahun_sampai" class="form-label">Sampai</label>
                                <input type="number" class="form-control" id="tahun_sampai" name="tahun_sampai" min="1900" max="2100">
                            </div>
                        </div>

                        <h5 class="mb-3">3. Penanda Tangan</h5>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="id_mengetahui" class="form-label">Mengetahui</label>
                                <select class="form-select" id="id_mengetahui" name="id_mengetahui">
                                    <option value="">(dikosongkan)</option>
                                    @foreach ($pegawai_list as $pegawai)
                                        <option value="{{ $pegawai->id }}">{{ $pegawai->label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2 mb-3">
                                <label for="jabatan_mengetahui" class="form-label">Jabatan</label>
                                <input type="text" class="form-control" id="jabatan_mengetahui" name="jabatan_mengetahui" value="Kepala Dinas">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="id_pengurus" class="form-label">Pengurus Barang</label>
                                <select class="form-select" id="id_pengurus" name="id_pengurus">
                                    <option value="">(dikosongkan)</option>
                                    @foreach ($pegawai_list as $pegawai)
                                        <option value="{{ $pegawai->id }}">{{ $pegawai->label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2 mb-3">
                                <label for="jabatan_pengurus" class="form-label">Jabatan</label>
                                <input type="text" class="form-control" id="jabatan_pengurus" name="jabatan_pengurus" value="Pengurus Barang Pengguna">
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="tanggal_ttd" class="form-label">Tanggal Tanda Tangan</label>
                                <input type="date" class="form-control" id="tanggal_ttd" name="tanggal_ttd" value="{{ now()->toDateString() }}">
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="kertas" class="form-label">Ukuran Kertas</label>
                                <select class="form-select" id="kertas" name="kertas">
                                    <option value="F4">F4 / Folio (lanskap)</option>
                                    <option value="A4">A4 (lanskap)</option>
                                </select>
                            </div>
                        </div>
                        <div class="row" data-untuk="penyusutan">
                            <div class="col-md-3 mb-3">
                                <label for="tahun_penyusutan" class="form-label">Posisi Penyusutan per 31 Des</label>
                                <input type="number" class="form-control" id="tahun_penyusutan" name="tahun_penyusutan" min="1900" max="2100" value="{{ now()->year }}">
                            </div>
                        </div>
                        <div class="row" data-untuk="mutasi">
                            <div class="col-md-3 mb-3">
                                <label for="periode_dari" class="form-label">Periode Mutasi Dari</label>
                                <input type="date" class="form-control" id="periode_dari" name="periode_dari" value="{{ now()->startOfYear()->toDateString() }}">
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="periode_sampai" class="form-label">Sampai</label>
                                <input type="date" class="form-control" id="periode_sampai" name="periode_sampai" value="{{ now()->endOfYear()->toDateString() }}">
                            </div>
                        </div>
                        <div class="row" data-untuk="kendaraan">
                            <div class="col-md-4 mb-3">
                                <label for="nomor_sk" class="form-label">Nomor SK Penanggung Jawab Kendaraan</label>
                                <input type="text" class="form-control" id="nomor_sk" name="nomor_sk" placeholder="mis. 028/08-2019">
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="tanggal_sk" class="form-label">Tanggal SK</label>
                                <input type="date" class="form-control" id="tanggal_sk" name="tanggal_sk">
                            </div>
                        </div>
                        <p class="text-muted small">Penanda tangan diambil dari master Pegawai. Tempat dan kop diatur lewat <code>INVENTARIS_TEMPAT_TTD</code> dan <code>INVENTARIS_PEMERINTAH</code> di file .env.</p>

                        <hr>
                        <div class="d-flex justify-content-end gap-2">
                            <button type="submit" name="format" value="html" class="btn btn-primary">Tampilkan / Cetak</button>
                            <button type="submit" name="format" value="xlsx" class="btn btn-success">Unduh Excel</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const form = document.getElementById('form-laporan');
                const jenis = document.getElementById('jenis');
                const dinas = document.getElementById('id_dinas');
                const bidang = document.getElementById('id_bidang');

                // Tujuan form mengikuti jenis laporan; filter yang tidak berlaku disembunyikan
                const terapkanJenis = () => {
                    form.action = jenis.value;
                    const kunci = jenis.selectedOptions[0].dataset.jenis;
                    document.querySelectorAll('[data-untuk]').forEach(el => {
                        // data-untuk = daftar jenis laporan tempat isian itu berlaku
                        const berlaku = el.dataset.untuk.split(' ').includes(kunci);
                        el.style.display = berlaku ? '' : 'none';
                        el.querySelectorAll('select, input').forEach(s => s.disabled = !berlaku);
                    });
                };
                jenis.addEventListener('change', terapkanJenis);
                terapkanJenis();

                // Pilihan bidang dibatasi pada dinas terpilih
                dinas.addEventListener('change', () => {
                    [...bidang.options].forEach(opt => {
                        opt.hidden = opt.value !== '' && dinas.value !== '' && opt.dataset.dinas !== dinas.value;
                    });
                    if (bidang.selectedOptions[0]?.hidden) bidang.value = '';
                });

                // Kolom kosong tidak ikut dikirim agar URL laporan rapi
                form.addEventListener('formdata', e => {
                    for (const [k, v] of [...e.formData.entries()]) {
                        if (v === '') e.formData.delete(k);
                    }
                });
            });
        </script>
    @endpush
</x-app-layout>
