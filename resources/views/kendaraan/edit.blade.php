<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight">Data Kendaraan</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 bg-white border-b border-gray-200">
                    <h3>{{ $barang->nama_barang }}</h3>
                    <p class="text-muted">
                        {{ $barang->kode_barang }} / {{ $barang->register }} &middot; {{ $barang->merk_type }}
                        &middot; Penanggung jawab: {{ $barang->pengguna->label ?? 'belum diisi' }}
                        (<a href="{{ route('barang.edit', $barang) }}">ubah lewat form aset</a>)
                    </p>
                    <hr class="my-3">

                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('kendaraan.update', $barang) }}" method="POST">
                        @csrf
                        @method('PUT')
                        @php
                            $isian = [
                                'no_polisi' => 'No. Polisi',
                                'no_polisi_lama' => 'No. Polisi Lama',
                                'no_rangka' => 'No. Rangka',
                                'no_mesin' => 'No. Mesin',
                                'no_bpkb' => 'No. BPKB',
                                'isi_silinder' => 'Isi Silinder (mis. 1495 CC)',
                                'warna' => 'Warna',
                                'peruntukan' => 'Peruntukan (mis. Kendaraan Jabatan, Operasional)',
                            ];
                        @endphp
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="jenis_roda" class="form-label">Jenis</label>
                                <select class="form-select" id="jenis_roda" name="jenis_roda">
                                    <option value="">-</option>
                                    @foreach (\App\Models\Kendaraan::DAFTAR_RODA as $roda => $nama)
                                        <option value="{{ $roda }}" @selected(old('jenis_roda', $kendaraan->jenis_roda) == $roda)>{{ $nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                            @foreach ($isian as $nama => $label)
                                <div class="col-md-4 mb-3">
                                    <label for="{{ $nama }}" class="form-label">{{ $label }}</label>
                                    <input type="text" class="form-control" id="{{ $nama }}" name="{{ $nama }}" value="{{ old($nama, $kendaraan->$nama) }}">
                                </div>
                            @endforeach
                            <div class="col-md-4 mb-3">
                                <label for="tahun_pembuatan" class="form-label">Tahun Pembuatan</label>
                                <input type="number" class="form-control" id="tahun_pembuatan" name="tahun_pembuatan" min="1900" max="2100"
                                       value="{{ old('tahun_pembuatan', $kendaraan->tahun_pembuatan ?? $barang->tahun_pembelian) }}">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="masa_berlaku_stnk" class="form-label">Masa Berlaku STNK</label>
                                <input type="date" class="form-control" id="masa_berlaku_stnk" name="masa_berlaku_stnk"
                                       value="{{ old('masa_berlaku_stnk', $kendaraan->masa_berlaku_stnk?->toDateString()) }}">
                            </div>
                        </div>

                        <hr>
                        <div class="d-flex justify-content-between">
                            <div>
                                @if ($kendaraan->exists)
                                    <button type="submit" form="hapus-kendaraan" class="btn btn-outline-danger"
                                            onclick="return confirm('Hapus data kendaraan untuk aset ini? Data asetnya tetap ada.')">Hapus Data Kendaraan</button>
                                @endif
                            </div>
                            <div>
                                <a href="{{ route('barang.show', $barang) }}" class="btn btn-secondary">Batal</a>
                                <button type="submit" class="btn btn-primary">Simpan</button>
                            </div>
                        </div>
                    </form>
                    @if ($kendaraan->exists)
                        <form id="hapus-kendaraan" action="{{ route('kendaraan.destroy', $barang) }}" method="POST">
                            @csrf
                            @method('DELETE')
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
