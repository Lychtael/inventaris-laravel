<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    @php
        $rupiah = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
        $angka = fn ($n) => number_format((float) $n, 0, ',', '.');
    @endphp

    {{-- Pesan Notifikasi (untuk hak akses, dll) --}}
    @if (session('error'))
        <div class="py-6">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-red-500 text-white font-bold p-4 rounded shadow-md">
                    {{ session('error') }}
                </div>
            </div>
        </div>
    @endif

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            {{-- Filter Dinas/Bidang (admin) --}}
            @if (Auth::user()->isAdmin())
            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <form action="{{ route('dashboard') }}" method="GET">
                        <div class="row align-items-end">
                            <div class="col-md-5">
                                <label for="id_dinas" class="form-label">Dinas</label>
                                <select class="form-select" id="id_dinas" name="id_dinas" onchange="this.form.id_bidang.value=''; this.form.submit()">
                                    <option value="">-- Semua Dinas --</option>
                                    @foreach ($dinasList as $dinas)
                                        <option value="{{ $dinas->id }}" @selected($selectedDinasId == $dinas->id)>{{ $dinas->nama_dinas }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-5">
                                <label for="id_bidang" class="form-label">Bidang</label>
                                <select class="form-select" id="id_bidang" name="id_bidang" onchange="this.form.submit()" @disabled(! $selectedDinasId)>
                                    <option value="">-- Semua Bidang --</option>
                                    @foreach ($bidangList as $bidang)
                                        <option value="{{ $bidang->id }}" @selected($selectedBidangId == $bidang->id)>{{ $bidang->nama_bidang }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <a href="{{ route('dashboard') }}" class="btn btn-secondary w-100">Reset</a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            @endif

            {{-- Angka utama --}}
            <div class="row mb-4 g-3">
                <div class="col-md-3">
                    <div class="card shadow-sm h-100">
                        <div class="card-body">
                            <h6 class="card-title text-muted">Jumlah Aset</h6>
                            <p class="card-text fs-3 fw-bold mb-0">{{ $angka($totalUnit) }} <small class="fs-6 fw-normal">unit</small></p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card shadow-sm h-100">
                        <div class="card-body">
                            <h6 class="card-title text-muted">Nilai Perolehan</h6>
                            <p class="card-text fs-4 fw-bold mb-0">{{ $rupiah($totalNilai) }}</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card shadow-sm h-100">
                        <div class="card-body">
                            <h6 class="card-title text-muted">Kondisi</h6>
                            <div class="d-flex justify-content-between">
                                <span class="text-success">Baik (B)</span><strong>{{ $angka($totalBarangBaik) }}</strong>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-warning">Kurang Baik (KB)</span><strong>{{ $angka($totalKurangBaik) }}</strong>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-danger">Rusak Berat (RB)</span><strong>{{ $angka($totalRusakBerat) }}</strong>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card shadow-sm h-100">
                        <div class="card-body">
                            <h6 class="card-title text-muted">Status</h6>
                            <div class="d-flex justify-content-between">
                                <span>Sedang dipinjam</span><strong>{{ $angka($totalDipinjam) }}</strong>
                            </div>
                            @if ($totalHilang !== null)
                                <div class="d-flex justify-content-between">
                                    <span class="text-danger">Hilang</span><strong>{{ $angka($totalHilang) }}</strong>
                                </div>
                            @endif
                            <div class="d-flex justify-content-between">
                                <span class="{{ $stnkPerluDiperpanjang > 0 ? 'text-danger' : '' }}">STNK lewat / &le; {{ \App\Models\Kendaraan::HARI_PERINGATAN_STNK }} hari</span>
                                <a href="{{ route('kendaraan.index', ['stnk' => 'perlu']) }}"><strong>{{ $angka($stnkPerluDiperpanjang) }}</strong></a>
                            </div>
                            <a href="{{ route('laporan.index') }}" class="btn btn-sm btn-outline-primary mt-2">Cetak Laporan</a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-3 mb-4">
                {{-- Sebaran KIB --}}
                <div class="col-lg-7">
                    <div class="card shadow-sm h-100">
                        <div class="card-body">
                            <h5 class="card-title">Sebaran per KIB</h5>
                            <canvas id="kibChart" height="150"></canvas>
                            <table class="table table-sm mt-3 mb-0">
                                <thead><tr><th>KIB</th><th class="text-end">Unit</th><th class="text-end">Nilai Perolehan</th></tr></thead>
                                <tbody>
                                    @forelse ($perKib as $k)
                                        <tr>
                                            <td>{{ $k->kib ? \App\Models\Barang::DAFTAR_KIB[$k->kib] ?? $k->kib : 'Belum diklasifikasi' }}</td>
                                            <td class="text-end">{{ $angka($k->unit) }}</td>
                                            <td class="text-end">{{ $rupiah($k->nilai) }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="3" class="text-muted">Belum ada aset.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- Kondisi --}}
                <div class="col-lg-5">
                    <div class="card shadow-sm h-100">
                        <div class="card-body">
                            <h5 class="card-title">Kondisi Aset</h5>
                            <canvas id="kondisiChart" height="200"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-3 mb-4">
                {{-- Perolehan per tahun --}}
                <div class="col-lg-8">
                    <div class="card shadow-sm h-100">
                        <div class="card-body">
                            <h5 class="card-title">Perolehan per Tahun</h5>
                            <canvas id="tahunChart" height="120"></canvas>
                        </div>
                    </div>
                </div>

                {{-- Kelengkapan data --}}
                <div class="col-lg-4">
                    <div class="card shadow-sm h-100">
                        <div class="card-body">
                            <h5 class="card-title">Kelengkapan Data</h5>
                            <p class="text-muted small">Aset yang datanya masih perlu dilengkapi.</p>
                            <ul class="list-group list-group-flush">
                                @foreach ($kelengkapan as $item)
                                    <li class="list-group-item d-flex justify-content-between px-0">
                                        <span>{{ $item['label'] }}</span>
                                        <span class="badge {{ $item['jumlah'] > 0 ? 'bg-warning text-dark' : 'bg-success' }}">{{ $angka($item['jumlah']) }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Log Aktivitas Terbaru --}}
            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <h5 class="card-title">Log Aktivitas Terbaru</h5>
                    <ul class="list-group list-group-flush">
                        @forelse ($logAktivitas as $log)
                            <li class="list-group-item">
                                <strong>{{ $log->pengguna->name ?? 'Sistem' }}</strong>
                                {{ \Illuminate\Support\Str::limit(strtok($log->keterangan, "\n"), 200) }}
                                <small class="text-muted d-block">{{ $log->dibuat_pada->diffForHumans() }}</small>
                            </li>
                        @empty
                            <li class="list-group-item">Belum ada aktivitas.</li>
                        @endforelse
                    </ul>
                </div>
            </div>

        </div>
    </div>

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const rupiah = n => 'Rp ' + Number(n).toLocaleString('id-ID', { maximumFractionDigits: 0 });
                const warnaKondisi = { B: 'rgb(22, 163, 74)', KB: 'rgb(249, 115, 22)', RB: 'rgb(220, 38, 38)' };

                const kondisi = @json($perKondisi);
                new Chart(document.getElementById('kondisiChart'), {
                    type: 'doughnut',
                    data: {
                        labels: kondisi.map(k => k.kode ? `${k.nama_kondisi} (${k.kode})` : k.nama_kondisi),
                        datasets: [{
                            data: kondisi.map(k => k.unit),
                            backgroundColor: kondisi.map(k => warnaKondisi[k.kode] ?? 'rgb(107, 114, 128)'),
                        }]
                    },
                    options: { plugins: { legend: { position: 'bottom' } } }
                });

                const kib = @json($perKib);
                new Chart(document.getElementById('kibChart'), {
                    type: 'bar',
                    data: {
                        labels: kib.map(k => k.kib ? 'KIB ' + k.kib : 'Belum'),
                        datasets: [{ label: 'Unit', data: kib.map(k => k.unit), backgroundColor: 'rgb(37, 99, 235)' }]
                    },
                    options: {
                        plugins: {
                            legend: { display: false },
                            tooltip: { callbacks: { afterLabel: ctx => 'Nilai: ' + rupiah(kib[ctx.dataIndex].nilai) } }
                        },
                        scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
                    }
                });

                const tahun = @json($perTahun);
                new Chart(document.getElementById('tahunChart'), {
                    type: 'bar',
                    data: {
                        labels: tahun.map(t => t.tahun),
                        datasets: [{ label: 'Unit diperoleh', data: tahun.map(t => t.unit), backgroundColor: 'rgb(13, 148, 136)' }]
                    },
                    options: {
                        plugins: {
                            legend: { display: false },
                            tooltip: { callbacks: { afterLabel: ctx => 'Nilai: ' + rupiah(tahun[ctx.dataIndex].nilai) } }
                        },
                        scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
                    }
                });
            });
        </script>
    @endpush

</x-app-layout>
