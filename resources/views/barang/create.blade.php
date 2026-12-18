<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight">
            {{ $judul ?? 'Tambah Aset Baru' }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 bg-white border-b border-gray-200">

                    <h3>Formulir Aset Baru</h3>
                    <hr class="my-3">

                    <form action="{{ route('barang.store') }}" method="POST">
                        @csrf
                        
                        <div class="row">
                            {{-- KOLOM KIRI (Grup 1: Dropdown Wajib) --}}
                            <div class="col-md-6">
                                <h5>1. Kepemilikan & Kategori (Wajib)</h5>
                                <div class="mb-3">
                                    <label for="id_dinas" class="form-label">Dinas Pemilik</label>
                                    <select class="form-select @error('id_dinas') is-invalid @enderror" id="id_dinas" name="id_dinas" required>
                                        <option value="">-- Pilih Dinas --</option>
                                        @foreach ($dinas as $item)
                                            <option value="{{ $item->id }}" {{ old('id_dinas') == $item->id ? 'selected' : '' }}>{{ $item->nama_dinas }}</option>
                                        @endforeach
                                    </select>
                                    @error('id_dinas') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="mb-3">
                                    <label for="id_bidang" class="form-label">Bidang Pemilik</label>
                                    <select class="form-select @error('id_bidang') is-invalid @enderror" id="id_bidang" name="id_bidang" required>
                                        <option value="">-- Pilih Bidang --</option>
                                        {{-- (Idealnya, ini dinamis pakai JS. Untuk sekarang, kita tampilkan semua) --}}
                                        @foreach ($bidang as $item)
                                            <option value="{{ $item->id }}" {{ old('id_bidang') == $item->id ? 'selected' : '' }}>{{ $item->nama_bidang }} (Dinas: {{ $item->dinas->nama_dinas }})</option>
                                        @endforeach
                                    </select>
                                    @error('id_bidang') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="mb-3">
                                    <label for="id_jenis" class="form-label">Jenis Barang</label>
                                    <select class="form-select @error('id_jenis') is-invalid @enderror" id="id_jenis" name="id_jenis" required>
                                        <option value="">-- Pilih Jenis --</option>
                                        @foreach ($jenis as $item)
                                            <option value="{{ $item->id }}" {{ old('id_jenis') == $item->id ? 'selected' : '' }}>{{ $item->nama_jenis }}</option>
                                        @endforeach
                                    </select>
                                    @error('id_jenis') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="mb-3">
                                    <label for="id_sumber" class="form-label">Sumber Perolehan</label>
                                    <select class="form-select @error('id_sumber') is-invalid @enderror" id="id_sumber" name="id_sumber" required>
                                        <option value="">-- Pilih Sumber --</option>
                                        @foreach ($sumber as $item)
                                            <option value="{{ $item->id }}" {{ old('id_sumber') == $item->id ? 'selected' : '' }}>{{ $item->nama_sumber }}</option>
                                        @endforeach
                                    </select>
                                    @error('id_sumber') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="mb-3">
                                    <label for="id_kondisi" class="form-label">Kondisi</label>
                                    <select class="form-select @error('id_kondisi') is-invalid @enderror" id="id_kondisi" name="id_kondisi" required>
                                        <option value="">-- Pilih Kondisi --</option>
                                        @foreach ($kondisi as $item)
                                            <option value="{{ $item->id }}" {{ old('id_kondisi') == $item->id ? 'selected' : '' }}>{{ $item->label }}</option>
                                        @endforeach
                                    </select>
                                    @error('id_kondisi') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="mb-3">
                                    <label for="id_status_aset" class="form-label">Status Aset</label>
                                    <select class="form-select @error('id_status_aset') is-invalid @enderror" id="id_status_aset" name="id_status_aset" required>
                                        <option value="">-- Pilih Status --</option>
                                        @foreach ($status_aset as $item)
                                            <option value="{{ $item->id }}" {{ old('id_status_aset') == $item->id ? 'selected' : '' }}>{{ $item->nama_status }}</option>
                                        @endforeach
                                    </select>
                                    @error('id_status_aset') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>

                            {{-- KOLOM KANAN (Grup 2 & 3: Input Manual) --}}
                            <div class="col-md-6">
                                <h5>2. Detail Aset (Sesuai CSV)</h5>
                                <div class="mb-3">
                                    <label for="nama_barang" class="form-label">Nama Barang / Jenis Barang</label>
                                    <input type="text" class="form-control @error('nama_barang') is-invalid @enderror" 
                                           id="nama_barang" name="nama_barang" value="{{ old('nama_barang') }}" required>
                                    @error('nama_barang') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="row">
                                    <div class="col-6">
                                        <div class="mb-3">
                                            <label for="kode_barang" class="form-label">Kode Barang</label>
                                            <input type="text" class="form-control @error('kode_barang') is-invalid @enderror" 
                                                   id="kode_barang" name="kode_barang" value="{{ old('kode_barang') }}" list="daftar-kode" autocomplete="off" placeholder="Contoh: 1.3.2.05.002.006.002">
                                            @error('kode_barang') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                            <datalist id="daftar-kode">
                                                @foreach ($kode_list as $ref)
                                                    <option value="{{ $ref->kode }}">{{ $ref->uraian }}</option>
                                                @endforeach
                                            </datalist>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="mb-3">
                                            <label for="register" class="form-label">Register</label>
                                            <input type="text" class="form-control @error('register') is-invalid @enderror"
                                                   id="register" name="register" value="{{ old('register') }}"
                                                   placeholder="Kosongkan = otomatis">
                                            @error('register') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                        </div>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="jumlah" class="form-label">Jumlah Unit</label>
                                    <input type="number" min="1" max="500" class="form-control @error('jumlah') is-invalid @enderror"
                                           id="jumlah" name="jumlah" value="{{ old('jumlah', 1) }}">
                                    @error('jumlah') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    <div class="form-text">
                                        Setiap unit disimpan sebagai satu aset dengan register berurutan.
                                        Register boleh diisi nomor awal (000124) atau rentang (000124 s/d 000128);
                                        bila dikosongkan, register melanjutkan nomor terakhir kode barang tersebut.
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="kib" class="form-label">Klasifikasi KIB</label>
                                    <select class="form-select @error('kib') is-invalid @enderror" id="kib" name="kib">
                                        <option value="">-- Otomatis dari Kode Barang --</option>
                                        @foreach (\App\Models\Barang::DAFTAR_KIB as $huruf => $label)
                                            <option value="{{ $huruf }}" @selected(old('kib') == $huruf)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    @error('kib') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    <div class="form-text">Kode barang yang dikenali (mis. 1.3.2.xx = KIB B) selalu menentukan KIB; pilihan ini dipakai bila kode kosong/tidak dikenali.</div>
                                </div>
                                <div class="mb-3">
                                    <label for="merk_type" class="form-label">Merk / Type</label>
                                    <input type="text" class="form-control @error('merk_type') is-invalid @enderror" 
                                           id="merk_type" name="merk_type" value="{{ old('merk_type') }}">
                                    @error('merk_type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="mb-3">
                                    <label for="nomor_spek" class="form-label">No. Sertifikat / Pabrik / Chasis / Mesin</label>
                                    <input type="text" class="form-control @error('nomor_spek') is-invalid @enderror" 
                                           id="nomor_spek" name="nomor_spek" value="{{ old('nomor_spek') }}">
                                    @error('nomor_spek') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="row">
                                    <div class="col-6">
                                        <div class="mb-3">
                                            <label for="bahan" class="form-label">Bahan</label>
                                            <input type="text" class="form-control @error('bahan') is-invalid @enderror" 
                                                   id="bahan" name="bahan" value="{{ old('bahan') }}">
                                            @error('bahan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="mb-3">
                                            <label for="satuan" class="form-label">Satuan</label>
                                            <input type="text" class="form-control @error('satuan') is-invalid @enderror" 
                                                   id="satuan" name="satuan" value="{{ old('satuan') }}" placeholder="Contoh: Unit, Buah, Rim">
                                            @error('satuan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                        </div>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="ukuran" class="form-label">Ukuran (P, S, D)</label>
                                    <input type="text" class="form-control @error('ukuran') is-invalid @enderror" 
                                           id="ukuran" name="ukuran" value="{{ old('ukuran') }}">
                                    @error('ukuran') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="row">
                                    <div class="col-6">
                                        <div class="mb-3">
                                            <label for="tahun_pembelian" class="form-label">Tahun Pembelian</label>
                                            <input type="number" class="form-control @error('tahun_pembelian') is-invalid @enderror" 
                                                   id="tahun_pembelian" name="tahun_pembelian" value="{{ old('tahun_pembelian') }}" placeholder="Contoh: 2024">
                                            @error('tahun_pembelian') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="mb-3">
                                            <label for="harga" class="form-label">Harga Satuan (Rp)</label>
                                            <input type="number" class="form-control @error('harga') is-invalid @enderror" 
                                                   id="harga" name="harga" value="{{ old('harga', 0) }}">
                                            @error('harga') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                        </div>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="id_lokasi" class="form-label">Lokasi / Ruangan</label>
                                    <select class="form-select @error('id_lokasi') is-invalid @enderror" id="id_lokasi" name="id_lokasi">
                                        <option value="">-- Belum Ditentukan --</option>
                                        @foreach ($lokasi as $item)
                                            <option value="{{ $item->id }}" @selected(old('id_lokasi') == $item->id)>{{ $item->nama_lokasi }}</option>
                                        @endforeach
                                    </select>
                                    @error('id_lokasi') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="mb-3">
                                    <label for="id_pengguna" class="form-label">Pengguna Aset</label>
                                    <select class="form-select @error('id_pengguna') is-invalid @enderror" id="id_pengguna" name="id_pengguna">
                                        <option value="">-- Belum Ditentukan --</option>
                                        @foreach ($pegawai as $item)
                                            <option value="{{ $item->id }}" @selected(old('id_pengguna') == $item->id)>{{ $item->label }}</option>
                                        @endforeach
                                    </select>
                                    @error('id_pengguna') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="mb-3">
                                    <label for="keterangan" class="form-label">Keterangan</label>
                                    <textarea class="form-control @error('keterangan') is-invalid @enderror" 
                                              id="keterangan" name="keterangan" rows="3">{{ old('keterangan') }}</textarea>
                                    @error('keterangan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>
                        </div>

                        <hr class="my-3">
                        <div class="d-flex justify-content-end">
                            <a href="{{ route('barang.index') }}" class="btn btn-secondary me-2">Batal</a>
                            <button type="submit" class="btn btn-primary">Simpan Aset</button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>