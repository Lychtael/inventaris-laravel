<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $judul ?? 'Detail Barang' }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 bg-white border-b border-gray-200">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="mb-0">Detail Barang</h3>
                        </div>
                        <div class="card-body">
                            @if (session('success'))
                                <div class="alert alert-success">{{ session('success') }}</div>
                            @endif
                            @foreach ($sensus_aktif ?? [] as $s)
                                @php($catatan = $s->detailAset)
                                <div class="alert alert-primary">
                                    <div class="d-flex justify-content-between">
                                        <strong>Sensus berjalan: {{ $s->nama }}</strong>
                                        @if ($catatan)
                                            <span class="badge {{ $catatan->hasil === 'ditemukan' ? 'bg-success' : 'bg-danger' }}">
                                                Sudah dicatat {{ $catatan->hasil === 'ditemukan' ? 'ditemukan' : 'tidak ditemukan' }}
                                            </span>
                                        @else
                                            <span class="badge bg-light text-dark">Belum dicek</span>
                                        @endif
                                    </div>
                                    <div class="mt-2">
                                        @include('sensus._form_catat', ['sensus' => $s, 'detail' => $catatan, 'kembali' => route('barang.show', $barang)])
                                    </div>
                                </div>
                            @endforeach
                            <h5 class="card-title">{{ $barang->nama_barang }}</h5>
                            <table class="table table-sm table-borderless w-auto mb-3">
                                <tr><th class="pe-4">Kode Barang</th><td>{{ $barang->kode_barang ?? '-' }}@if ($barang->referensiKode) <small class="text-muted">({{ $barang->referensiKode->uraian }})</small>@endif</td></tr>
                                <tr><th class="pe-4">Register</th><td>{{ $barang->register ?? '-' }}</td></tr>
                                <tr><th class="pe-4">Klasifikasi</th><td>{{ $barang->nama_kib ?? '-' }}</td></tr>
                                <tr><th class="pe-4">Dinas / Bidang</th><td>{{ $barang->dinas->nama_dinas ?? '-' }} / {{ $barang->bidang->nama_bidang ?? '-' }}</td></tr>
                                <tr><th class="pe-4">Lokasi</th><td>{{ $barang->lokasi->nama_lokasi ?? '-' }}</td></tr>
                                <tr><th class="pe-4">Pengguna</th><td>{{ $barang->pengguna->label ?? '-' }}</td></tr>
                                <tr><th class="pe-4">Merk / Type</th><td>{{ $barang->merk_type ?? '-' }}</td></tr>
                                <tr><th class="pe-4">No. Sertifikat/Pabrik/Rangka/Mesin</th><td>{{ $barang->nomor_spek ?? '-' }}</td></tr>
                                <tr><th class="pe-4">Bahan / Ukuran</th><td>{{ $barang->bahan ?? '-' }} / {{ $barang->ukuran ?? '-' }}</td></tr>
                                <tr><th class="pe-4">Satuan</th><td>{{ $barang->satuan ?? '-' }}</td></tr>
                                <tr><th class="pe-4">Tahun Pembelian</th><td>{{ $barang->tahun_pembelian ?? '-' }}</td></tr>
                                <tr><th class="pe-4">Harga Satuan</th><td>Rp {{ number_format($barang->harga ?? 0, 0, ',', '.') }}</td></tr>
                                <tr>
                                    <th class="pe-4">Nilai Buku 31-12-{{ now()->year }}</th>
                                    <td>
                                        Rp {{ number_format($penyusutan['nilai_buku'], 0, ',', '.') }}
                                        <small class="text-muted">
                                            @if ($penyusutan['masa']) (masa manfaat {{ $penyusutan['masa'] }} th, akumulasi Rp {{ number_format($penyusutan['akumulasi'], 0, ',', '.') }}) @endif
                                            {{ $penyusutan['keterangan'] }}
                                        </small>
                                    </td>
                                </tr>
                                <tr><th class="pe-4">Kondisi</th><td>{{ $barang->kondisi->label ?? '-' }}</td></tr>
                                <tr><th class="pe-4">Status</th><td>{{ $barang->statusAset->nama_status ?? '-' }}</td></tr>
                                <tr>
                                    <th class="pe-4">Label</th>
                                    <td>
                                        @if ($barang->sudah_label)
                                            <span class="badge bg-success">Sudah dilabel</span> {{ $barang->tanggal_label?->locale('id')->translatedFormat('j F Y') }}
                                        @else
                                            <span class="badge bg-secondary">Belum dilabel</span>
                                        @endif
                                        <a href="{{ route('label.cetak', ['ids' => [$barang->id]]) }}" target="_blank" class="btn btn-sm btn-outline-secondary ms-2">Cetak Label</a>
                                    </td>
                                </tr>
                            </table>
                            <p class="card-text">
                                <strong>Jenis Barang:</strong>
                                <span class="badge bg-info">{{ $barang->jenis->nama_jenis ?? 'Tidak ada' }}</span>
                            </p>
                            <p class="card-text">
                                <strong>Sumber Barang:</strong>
                                <span class="badge bg-success">{{ $barang->sumber->nama_sumber ?? 'Tidak ada' }}</span>
                            </p>
                            <p class="card-text">
                                <strong>Keterangan:</strong>
                                <br>
                                {!! nl2br(e($barang->keterangan ?? 'Tidak ada keterangan.')) !!}
                            </p>
                            <p class="card-text">
                                <small class="text-muted">
                                    Data dibuat pada: 
                                    @if($barang->created_at)
                                        {{ $barang->created_at->format('d M Y, H:i') }}
                                    @elseif($barang->dibuat_pada)
                                        {{ \Carbon\Carbon::parse($barang->dibuat_pada)->format('d M Y, H:i') }}
                                    @else
                                        -
                                    @endif
                                </small>
                            </p>
                            @if ($barang->kendaraan)
                                @php($k = $barang->kendaraan)
                                <h6 class="mt-4">Data Kendaraan</h6>
                                <table class="table table-sm table-bordered w-auto">
                                    <tr><th>Jenis</th><td>{{ \App\Models\Kendaraan::DAFTAR_RODA[$k->jenis_roda] ?? '-' }}</td><th>Peruntukan</th><td>{{ $k->peruntukan ?? '-' }}</td></tr>
                                    <tr><th>No. Polisi</th><td>{{ $k->no_polisi ?? '-' }}</td><th>No. Polisi Lama</th><td>{{ $k->no_polisi_lama ?? '-' }}</td></tr>
                                    <tr><th>No. Rangka</th><td>{{ $k->no_rangka ?? '-' }}</td><th>No. Mesin</th><td>{{ $k->no_mesin ?? '-' }}</td></tr>
                                    <tr><th>No. BPKB</th><td>{{ $k->no_bpkb ?? '-' }}</td><th>Isi Silinder</th><td>{{ $k->isi_silinder ?? '-' }}</td></tr>
                                    <tr><th>Warna</th><td>{{ $k->warna ?? '-' }}</td><th>Tahun Pembuatan</th><td>{{ $k->tahun_pembuatan ?? '-' }}</td></tr>
                                    <tr>
                                        <th>Masa Berlaku STNK</th>
                                        <td colspan="3">
                                            {{ $k->masa_berlaku_stnk?->locale('id')->translatedFormat('j F Y') ?? '-' }}
                                            @if ($k->status_stnk === 'lewat') <span class="badge bg-danger">Sudah lewat</span>
                                            @elseif ($k->status_stnk === 'segera') <span class="badge bg-warning text-dark">Segera habis</span>
                                            @endif
                                        </td>
                                    </tr>
                                </table>
                                <a href="{{ route('kendaraan.edit', $barang) }}" class="btn btn-sm btn-outline-warning">Ubah Data Kendaraan</a>
                            @elseif (str_starts_with((string) $barang->kode_barang, \App\Models\Barang::KODE_ALAT_ANGKUTAN . '.') || $barang->kib === 'B')
                                <p class="mt-3">
                                    <a href="{{ route('kendaraan.edit', $barang) }}" class="btn btn-sm btn-outline-primary">
                                        {{ str_starts_with((string) $barang->kode_barang, \App\Models\Barang::KODE_ALAT_ANGKUTAN . '.') ? 'Lengkapi Data Kendaraan' : 'Tambah Data Kendaraan' }}
                                    </a>
                                </p>
                            @endif

                            <h6 class="mt-4">Riwayat Pengguna & Lokasi</h6>
                            <table class="table table-sm table-bordered w-auto">
                                <thead>
                                    <tr><th>Mulai</th><th>Selesai</th><th>Pengguna</th><th>Lokasi</th></tr>
                                </thead>
                                <tbody>
                                    @forelse ($barang->riwayatPengguna->sortByDesc(fn ($r) => [$r->tanggal_mulai, $r->id]) as $riwayat)
                                        <tr>
                                            <td>{{ $riwayat->tanggal_mulai?->format('d M Y') }}</td>
                                            <td>{{ $riwayat->tanggal_selesai?->format('d M Y') ?? 'sekarang' }}</td>
                                            <td>{{ $riwayat->pegawai->nama ?? '-' }}</td>
                                            <td>{{ $riwayat->lokasi->nama_lokasi ?? '-' }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="text-muted">Belum ada riwayat.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>

                            @include('barang._lampiran')

                            <h6 class="mt-4">Riwayat Mutasi</h6>
                            <table class="table table-sm table-bordered w-auto">
                                <thead>
                                    <tr><th>Tanggal</th><th>Jenis</th><th>Uraian</th><th>No. SK / Dokumen</th><th>Oleh</th></tr>
                                </thead>
                                <tbody>
                                    @forelse ($barang->mutasi->sortByDesc(fn ($m) => [$m->tanggal, $m->id]) as $m)
                                        <tr>
                                            <td>{{ $m->tanggal->format('d/m/Y') }}</td>
                                            <td>{{ $m->nama_jenis }}</td>
                                            <td>{{ $m->uraian }}</td>
                                            <td>{{ $m->nomor_dokumen ?? '-' }}</td>
                                            <td>{{ $m->user->name ?? '-' }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="text-muted">Belum ada mutasi (aset data awal).</td></tr>
                                    @endforelse
                                </tbody>
                            </table>

                            <h6 class="mt-4">Riwayat Perubahan Data</h6>
                            @if ($riwayat_perubahan->isEmpty())
                                <p class="text-muted small">Belum ada perubahan tercatat.</p>
                            @else
                                <table class="table table-sm table-bordered">
                                    <thead><tr><th>Waktu</th><th>User</th><th>Keterangan</th></tr></thead>
                                    <tbody>
                                        @foreach ($riwayat_perubahan as $l)
                                            <tr>
                                                <td class="text-nowrap">{{ $l->dibuat_pada->format('d/m/Y H:i') }}</td>
                                                <td>{{ $l->pengguna->name ?? '-' }}</td>
                                                <td>{{ $l->aksi }}: {{ $l->keterangan }} @include('log._perubahan')</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                                @if (auth()->user()->isAdmin())
                                    <a class="small" href="{{ route('log.index', ['tabel' => 'barang', 'id_record' => $barang->id]) }}">Lihat semua di Log Aktivitas</a>
                                @endif
                            @endif

                            <div class="d-flex flex-wrap gap-2 mt-3">
                                <a href="{{ route('barang.index') }}" class="btn btn-secondary">Kembali ke Daftar</a>
                                <a href="{{ route('barang.edit', $barang) }}" class="btn btn-warning">Ubah</a>
                                <span class="vr mx-1"></span>
                                <a href="{{ route('mutasi.create', [$barang, 'jenis' => 'reklasifikasi']) }}" class="btn btn-outline-info">Reklasifikasi</a>
                                <a href="{{ route('mutasi.create', [$barang, 'jenis' => 'koreksi_nilai']) }}" class="btn btn-outline-warning">Koreksi Nilai</a>
                                <a href="{{ route('mutasi.create', [$barang, 'jenis' => 'penghapusan']) }}" class="btn btn-outline-danger">Penghapusan (SK)</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>