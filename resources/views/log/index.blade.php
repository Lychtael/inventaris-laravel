<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $judul ?? 'Riwayat Aktivitas' }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 bg-white border-b border-gray-200">

                    <h3>{{ $judul ?? 'Riwayat Aktivitas' }}</h3>
                    <hr class="my-3">

                    <form method="GET" class="row g-2 mb-3">
                        <div class="col-md-2">
                            <select name="tabel" class="form-select form-select-sm">
                                <option value="">Semua tabel</option>
                                @foreach ($daftar_tabel as $t)
                                    <option value="{{ $t }}" @selected(($filter['tabel'] ?? '') === $t)>{{ $t }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select name="aksi" class="form-select form-select-sm">
                                <option value="">Semua aksi</option>
                                @foreach ($daftar_aksi as $a)
                                    <option value="{{ $a }}" @selected(($filter['aksi'] ?? '') === $a)>{{ $a }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select name="id_pengguna" class="form-select form-select-sm">
                                <option value="">Semua user</option>
                                @foreach ($daftar_user as $u)
                                    <option value="{{ $u->id }}" @selected(($filter['id_pengguna'] ?? '') == $u->id)>{{ $u->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2"><input type="date" name="dari" class="form-control form-control-sm" value="{{ $filter['dari'] ?? '' }}" title="Dari tanggal"></div>
                        <div class="col-md-2"><input type="date" name="sampai" class="form-control form-control-sm" value="{{ $filter['sampai'] ?? '' }}" title="Sampai tanggal"></div>
                        <div class="col-md-2 d-flex gap-1">
                            <input type="text" name="q" class="form-control form-control-sm" placeholder="Cari keterangan" value="{{ $filter['q'] ?? '' }}">
                            <button class="btn btn-sm btn-primary">Cari</button>
                        </div>
                        @if (! empty($filter['id_record']))
                            <input type="hidden" name="id_record" value="{{ $filter['id_record'] }}">
                            <div class="col-12 small text-muted">Hanya record #{{ $filter['id_record'] }} &middot; <a href="{{ route('log.index') }}">tampilkan semua</a></div>
                        @endif
                    </form>

                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>Waktu</th>
                                    <th>User</th>
                                    <th>Aksi</th>
                                    <th>Tabel</th>
                                    <th>Keterangan</th>
                                    <th>IP</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($log as $l)
                                <tr>
                                    <td>{{ \Carbon\Carbon::parse($l->dibuat_pada)->format('d M Y, H:i:s') }}</td>
                                    
                                    <td>{{ $l->pengguna->nama_pengguna ?? ($l->pengguna->name ?? 'User Dihapus') }}</td>
                                    
                                    <td><span class="badge bg-info text-dark">{{ $l->aksi }}</span></td>
                                    <td>{{ $l->tabel }}@if ($l->id_record) <small class="text-muted">#{{ $l->id_record }}</small>@endif</td>
                                    <td>{!! nl2br(e($l->keterangan)) !!}
                                        @include('log._perubahan')
                                    </td>
                                    <td class="small text-muted">{{ $l->ip_address ?? '-' }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center">Belum ada riwayat aktivitas.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3">
                        {{ $log->links() }}
                    </div>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>