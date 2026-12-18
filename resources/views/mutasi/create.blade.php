<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight">{{ \App\Models\MutasiBarang::DAFTAR_JENIS[$jenis] }} Aset</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 bg-white border-b border-gray-200">
                    <h4>{{ $barang->nama_barang }}</h4>
                    <p class="text-muted">
                        {{ $barang->kode_barang ?? 'tanpa kode' }} / {{ $barang->register ?? '-' }} &middot; {{ $barang->merk_type }}
                        &middot; Harga Rp {{ number_format((float) $barang->harga, 0, ',', '.') }}
                        &middot; Kondisi {{ $barang->kondisi->label ?? '-' }}
                    </p>

                    @if (session('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if ($jenis === 'penghapusan')
                        <div class="alert alert-warning">
                            Aset yang dihapuskan keluar dari daftar aset aktif, tetapi tetap tersimpan untuk laporan mutasi dan riwayat.
                            Penghapusan harus berdasarkan SK penghapusan.
                        </div>
                    @endif

                    <form action="{{ route('mutasi.store', $barang) }}" method="POST">
                        @csrf
                        <input type="hidden" name="jenis" value="{{ $jenis }}">

                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="tanggal" class="form-label">Tanggal {{ $jenis === 'penghapusan' ? 'SK' : 'Mutasi' }}</label>
                                <input type="date" class="form-control" id="tanggal" name="tanggal" required max="{{ now()->toDateString() }}"
                                       value="{{ old('tanggal', now()->toDateString()) }}">
                            </div>
                            <div class="col-md-8 mb-3">
                                <label for="nomor_dokumen" class="form-label">
                                    Nomor {{ $jenis === 'penghapusan' ? 'SK Penghapusan' : 'SK / Dokumen (opsional)' }}
                                </label>
                                <input type="text" class="form-control" id="nomor_dokumen" name="nomor_dokumen" value="{{ old('nomor_dokumen') }}"
                                       @required($jenis === 'penghapusan')>
                            </div>
                        </div>

                        @if ($jenis === 'penghapusan')
                            <div class="mb-3">
                                <label for="alasan" class="form-label">Alasan Penghapusan</label>
                                <input type="text" class="form-control" id="alasan" name="alasan" list="daftar-alasan" required value="{{ old('alasan') }}">
                                <datalist id="daftar-alasan">
                                    @foreach (\App\Models\MutasiBarang::ALASAN_PENGHAPUSAN as $alasan)
                                        <option value="{{ $alasan }}">
                                    @endforeach
                                </datalist>
                            </div>
                        @elseif ($jenis === 'reklasifikasi')
                            <div class="mb-3">
                                <label for="kode_barang_baru" class="form-label">Kode Barang Baru</label>
                                <input type="text" class="form-control" id="kode_barang_baru" name="kode_barang_baru" list="daftar-kode" required
                                       value="{{ old('kode_barang_baru') }}" placeholder="mis. 1.3.2.05.001.004.005">
                                <datalist id="daftar-kode">
                                    @foreach ($kode_list as $k)
                                        <option value="{{ $k->kode }}">{{ $k->uraian }}</option>
                                    @endforeach
                                </datalist>
                                <div class="form-text">Register baru diberikan otomatis melanjutkan register terakhir kode tersebut. KIB ikut menyesuaikan.</div>
                            </div>
                        @else
                            <div class="mb-3">
                                <label for="harga_baru" class="form-label">Nilai / Harga Baru (Rp)</label>
                                <input type="number" step="0.01" min="0" class="form-control" id="harga_baru" name="harga_baru" required
                                       value="{{ old('harga_baru', $barang->harga) }}">
                            </div>
                        @endif

                        <div class="mb-3">
                            <label for="keterangan" class="form-label">Keterangan</label>
                            <textarea class="form-control" id="keterangan" name="keterangan" rows="2">{{ old('keterangan') }}</textarea>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('barang.show', $barang) }}" class="btn btn-secondary">Batal</a>
                            <button type="submit" class="btn {{ $jenis === 'penghapusan' ? 'btn-danger' : 'btn-primary' }}"
                                    @if ($jenis === 'penghapusan') onclick="return confirm('Hapuskan aset ini dari daftar aset aktif?')" @endif>
                                Simpan {{ \App\Models\MutasiBarang::DAFTAR_JENIS[$jenis] }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
