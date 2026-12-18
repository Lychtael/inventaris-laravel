<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight">Kendaraan</h2>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 bg-white border-b border-gray-200">

                    <h3>Data Kendaraan</h3>
                    <hr class="my-3">

                    @if (session('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                    @endif
                    @if (session('peringatan_impor'))
                        <div class="alert alert-warning">
                            <strong>Baris yang perlu diperiksa:</strong>
                            <ul class="mb-0">
                                @foreach (session('peringatan_impor') as $p)
                                    <li>{{ $p }}</li>
                                @endforeach
                            </ul>
                            <small>Lengkapi manual lewat tombol "Data Kendaraan" di halaman detail aset.</small>
                        </div>
                    @endif

                    <div class="d-flex justify-content-between flex-wrap gap-2 mb-3">
                        <form action="{{ route('kendaraan.index') }}" method="get" class="d-flex gap-2">
                            <select name="roda" class="form-select" onchange="this.form.submit()">
                                <option value="">Semua jenis</option>
                                @foreach (\App\Models\Kendaraan::DAFTAR_RODA as $roda => $nama)
                                    <option value="{{ $roda }}" @selected(($filter['roda'] ?? '') == $roda)>{{ $nama }}</option>
                                @endforeach
                            </select>
                            <select name="stnk" class="form-select" onchange="this.form.submit()">
                                <option value="">Semua STNK</option>
                                <option value="perlu" @selected(($filter['stnk'] ?? '') === 'perlu')>Lewat / habis &le; {{ \App\Models\Kendaraan::HARI_PERINGATAN_STNK }} hari</option>
                            </select>
                        </form>
                        <div class="d-flex gap-2">
                            <a href="{{ route('kendaraan.importForm') }}" class="btn btn-outline-primary">Impor dari Excel</a>
                            <a href="{{ route('laporan.index', ['jenis' => 'kendaraan']) }}" class="btn btn-outline-secondary">Cetak Daftar Penanggung Jawab</a>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-sm align-middle">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>No. Polisi</th>
                                    <th>Merk / Type</th>
                                    <th>Tahun</th>
                                    <th>Penanggung Jawab</th>
                                    <th>Peruntukan</th>
                                    <th>Kondisi</th>
                                    <th>Masa Berlaku STNK</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($kendaraan as $k)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td class="text-nowrap">{{ $k->no_polisi ?? '-' }}</td>
                                        <td>{{ $k->barang->merk_type ?? $k->barang->nama_barang }}</td>
                                        <td>{{ $k->tahun_pembuatan ?? $k->barang->tahun_pembelian }}</td>
                                        <td>{{ $k->barang->pengguna->nama ?? '-' }}</td>
                                        <td>{{ $k->peruntukan ?? '-' }}</td>
                                        <td>{{ $k->barang->kondisi->kode ?? '-' }}</td>
                                        <td class="text-nowrap">
                                            {{ $k->masa_berlaku_stnk?->locale('id')->translatedFormat('j M Y') ?? '-' }}
                                            @switch($k->status_stnk)
                                                @case('lewat') <span class="badge bg-danger">Lewat</span> @break
                                                @case('segera') <span class="badge bg-warning text-dark">Segera</span> @break
                                            @endswitch
                                        </td>
                                        <td class="text-nowrap">
                                            <a href="{{ route('barang.show', $k->id_barang) }}" class="btn btn-sm btn-info">Detail</a>
                                            <a href="{{ route('kendaraan.edit', $k->id_barang) }}" class="btn btn-sm btn-warning">Ubah</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="9" class="text-center text-muted">Belum ada data kendaraan.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($belum_dilengkapi->isNotEmpty())
                        <h5 class="mt-4">Aset Alat Angkutan yang Belum Punya Data Kendaraan</h5>
                        <p class="text-muted small">Aset dengan kode {{ \App\Models\Barang::KODE_ALAT_ANGKUTAN }}.* yang belum dilengkapi nomor polisi, rangka, mesin, dan STNK.</p>
                        <ul class="list-group">
                            @foreach ($belum_dilengkapi as $b)
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span>{{ $b->kode_barang }} / {{ $b->register }} &middot; {{ $b->nama_barang }} &middot; {{ $b->merk_type }}</span>
                                    <a href="{{ route('kendaraan.edit', $b) }}" class="btn btn-sm btn-outline-primary">Lengkapi</a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
