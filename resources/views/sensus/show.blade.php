<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight">Sensus: {{ $sensus->nama }}</h2>
    </x-slot>

    @php
        $persen = $ringkasan['target'] > 0 ? round($ringkasan['dicek'] / $ringkasan['target'] * 100) : 0;
    @endphp

    <div class="py-12">
        <div class="mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 bg-white border-b border-gray-200">

                    @if (session('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                    @endif
                    @if (session('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif

                    <div class="d-flex justify-content-between flex-wrap gap-2">
                        <div>
                            <h4 class="mb-1">{{ $sensus->nama }}
                                @if ($sensus->isBerjalan())
                                    <span class="badge bg-primary">Berjalan</span>
                                @else
                                    <span class="badge bg-secondary">Selesai {{ $sensus->tanggal_selesai?->format('d/m/Y') }}</span>
                                @endif
                            </h4>
                            <div class="text-muted">Cakupan: {{ $sensus->cakupan }} &middot; mulai {{ $sensus->tanggal_mulai->format('d/m/Y') }}</div>
                        </div>
                        <div class="d-flex gap-2 align-items-start">
                            <a href="{{ route('scan.index') }}" class="btn btn-outline-primary">Scan QR</a>
                            @if ($sensus->isBerjalan())
                                <form action="{{ route('sensus.selesai', $sensus) }}" method="POST"
                                      onsubmit="return confirm('Selesaikan sensus? {{ $ringkasan['belum'] }} aset yang belum dicek akan dicatat TIDAK DITEMUKAN.')">
                                    @csrf
                                    <button type="submit" class="btn btn-warning">Selesaikan Sensus</button>
                                </form>
                            @endif
                        </div>
                    </div>

                    {{-- Progres --}}
                    <div class="row g-2 my-3 text-center">
                        @foreach ([
                            'target' => ['Sasaran', 'dark'], 'dicek' => ['Sudah dicek', 'primary'], 'belum' => ['Belum dicek', 'secondary'],
                            'ditemukan' => ['Ditemukan', 'success'], 'tidak_ditemukan' => ['Tidak ditemukan', 'danger'],
                            'kondisi_berubah' => ['Kondisi berbeda', 'warning'], 'pindah_lokasi' => ['Lokasi berbeda', 'info'],
                        ] as $kunci => [$label, $warna])
                            <div class="col">
                                <div class="border rounded p-2">
                                    <div class="fs-4 fw-bold text-{{ $warna }}">{{ number_format($ringkasan[$kunci], 0, ',', '.') }}</div>
                                    <small>{{ $label }}</small>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="progress mb-4" style="height: 8px" title="{{ $persen }}% dicek">
                        <div class="progress-bar" style="width: {{ $persen }}%"></div>
                    </div>

                    {{-- Penerapan hasil dan berita acara --}}
                    @unless ($sensus->isBerjalan())
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <div class="border rounded p-3 h-100">
                                    <h6>Terapkan Hasil ke Data Aset</h6>
                                    @if ($sensus->diterapkan_pada)
                                        <p class="mb-0 text-success">Sudah diterapkan pada {{ $sensus->diterapkan_pada->format('d/m/Y H:i') }}.</p>
                                    @else
                                        <p class="small text-muted">Kondisi dan lokasi aset diperbarui sesuai temuan, dan aset yang labelnya terpasang ditandai sudah dilabel. Riwayat lokasi tercatat otomatis.</p>
                                        <form action="{{ route('sensus.terapkan', $sensus) }}" method="POST"
                                              onsubmit="return confirm('Terapkan hasil sensus ke data aset? Langkah ini hanya bisa dilakukan sekali.')">
                                            @csrf
                                            <div class="form-check mb-2">
                                                <input class="form-check-input" type="checkbox" name="tandai_hilang" value="1" id="tandai_hilang">
                                                <label class="form-check-label" for="tandai_hilang">
                                                    Ubah status {{ $ringkasan['tidak_ditemukan'] }} aset yang tidak ditemukan menjadi "Hilang"
                                                </label>
                                            </div>
                                            <button type="submit" class="btn btn-success">Terapkan Hasil</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="border rounded p-3 h-100">
                                    <h6>Berita Acara Hasil Sensus</h6>
                                    <form action="{{ route('sensus.beritaAcara', $sensus) }}" method="GET" target="_blank">
                                        <div class="row g-2">
                                            <div class="col-6">
                                                <select class="form-select form-select-sm" name="id_mengetahui" aria-label="Mengetahui">
                                                    <option value="">Mengetahui: (kosong)</option>
                                                    @foreach ($pegawai_list as $p)
                                                        <option value="{{ $p->id }}">{{ $p->label }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-6">
                                                <select class="form-select form-select-sm" name="id_pengurus" aria-label="Pengurus barang">
                                                    <option value="">Pengurus barang: (kosong)</option>
                                                    @foreach ($pegawai_list as $p)
                                                        <option value="{{ $p->id }}">{{ $p->label }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-6">
                                                <input type="date" class="form-control form-control-sm" name="tanggal_ttd" value="{{ now()->toDateString() }}" aria-label="Tanggal tanda tangan">
                                            </div>
                                            <div class="col-6 d-flex gap-2">
                                                <button type="submit" name="format" value="html" class="btn btn-sm btn-primary">Cetak</button>
                                                <button type="submit" name="format" value="xlsx" class="btn btn-sm btn-success">Excel</button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endunless

                    {{-- Filter daftar --}}
                    <form method="GET" class="row g-2 mb-3">
                        <div class="col-md-3">
                            <select name="hasil" class="form-select" onchange="this.form.submit()">
                                <option value="">Semua aset</option>
                                <option value="belum" @selected(($filter['hasil'] ?? '') === 'belum')>Belum dicek</option>
                                <option value="ditemukan" @selected(($filter['hasil'] ?? '') === 'ditemukan')>Ditemukan</option>
                                <option value="tidak_ditemukan" @selected(($filter['hasil'] ?? '') === 'tidak_ditemukan')>Tidak ditemukan</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <select name="id_lokasi" class="form-select" onchange="this.form.submit()">
                                <option value="">Semua lokasi</option>
                                @foreach ($lokasi_list as $l)
                                    <option value="{{ $l->id }}" @selected(($filter['id_lokasi'] ?? '') == $l->id)>{{ $l->nama_lokasi }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-5 d-flex gap-2">
                            <input type="text" name="q" class="form-control" value="{{ $filter['q'] ?? '' }}" placeholder="Cari nama, kode, register">
                            <button class="btn btn-outline-primary">Cari</button>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-sm table-bordered align-middle">
                            <thead>
                                <tr>
                                    <th>Kode / Register</th>
                                    <th>Nama Barang</th>
                                    <th>Lokasi (buku)</th>
                                    <th>Kondisi</th>
                                    <th>Hasil Sensus</th>
                                    @if ($sensus->isBerjalan())
                                        <th>Catat</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($aset as $b)
                                    <tr>
                                        <td class="text-nowrap"><small>{{ $b->kode_barang }}</small><br>{{ $b->register }}</td>
                                        <td><a href="{{ route('barang.show', $b->id) }}">{{ $b->nama_barang }}</a><br><small class="text-muted">{{ $b->merk_type }}</small></td>
                                        <td>{{ $b->lokasi->nama_lokasi ?? '-' }}</td>
                                        <td>{{ $b->kondisi->kode ?? '-' }}</td>
                                        <td>
                                            @if ($b->hasil_sensus === 'ditemukan')
                                                <span class="badge bg-success">Ditemukan</span>
                                            @elseif ($b->hasil_sensus === 'tidak_ditemukan')
                                                <span class="badge bg-danger">Tidak ditemukan</span>
                                            @else
                                                <span class="badge bg-light text-dark border">Belum dicek</span>
                                            @endif
                                        </td>
                                        @if ($sensus->isBerjalan())
                                            <td class="text-nowrap">
                                                <form action="{{ route('sensus.catat', [$sensus, $b->id]) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    <input type="hidden" name="kembali" value="{{ request()->fullUrl() }}">
                                                    <button name="hasil" value="ditemukan" class="btn btn-sm btn-success" title="Ditemukan, kondisi dan lokasi sesuai buku">Ada</button>
                                                    <button name="hasil" value="tidak_ditemukan" class="btn btn-sm btn-outline-danger">Tidak Ada</button>
                                                </form>
                                                <a href="{{ route('sensus.cek', [$sensus, $b->id]) }}" class="btn btn-sm btn-outline-secondary">Rinci</a>
                                                @if ($b->hasil_sensus)
                                                    <form action="{{ route('sensus.batal', [$sensus, $b->id]) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button class="btn btn-sm btn-link text-muted" title="Batalkan catatan">batal</button>
                                                    </form>
                                                @endif
                                            </td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-center text-muted">Tidak ada aset.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    {{ $aset->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
