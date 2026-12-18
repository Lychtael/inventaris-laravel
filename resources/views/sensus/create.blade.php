<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight">Mulai Sensus</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 bg-white border-b border-gray-200">
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('sensus.store') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label for="nama" class="form-label">Nama Kegiatan</label>
                            <input type="text" class="form-control" id="nama" name="nama" required
                                   value="{{ old('nama', 'Sensus BMD Tahun ' . now()->year) }}">
                        </div>
                        <div class="mb-3">
                            <label for="tanggal_mulai" class="form-label">Tanggal Mulai</label>
                            <input type="date" class="form-control" id="tanggal_mulai" name="tanggal_mulai" required
                                   value="{{ old('tanggal_mulai', now()->toDateString()) }}">
                        </div>

                        <p class="mb-2"><strong>Cakupan</strong> <small class="text-muted">(kosongkan semua untuk menyensus seluruh aset)</small></p>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="id_dinas" class="form-label">Dinas</label>
                                <select class="form-select" id="id_dinas" name="id_dinas">
                                    <option value="">Semua</option>
                                    @foreach ($dinas_list as $d)
                                        <option value="{{ $d->id }}" @selected(old('id_dinas') == $d->id)>{{ $d->nama_dinas }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="id_bidang" class="form-label">Bidang</label>
                                <select class="form-select" id="id_bidang" name="id_bidang">
                                    <option value="">Semua</option>
                                    @foreach ($bidang_list as $b)
                                        <option value="{{ $b->id }}" @selected(old('id_bidang') == $b->id)>{{ $b->nama_bidang }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="id_lokasi" class="form-label">Lokasi / Ruangan</label>
                                <select class="form-select" id="id_lokasi" name="id_lokasi">
                                    <option value="">Semua</option>
                                    @foreach ($lokasi_list as $l)
                                        <option value="{{ $l->id }}" @selected(old('id_lokasi') == $l->id)>{{ $l->nama_lokasi }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="catatan" class="form-label">Catatan (opsional)</label>
                            <textarea class="form-control" id="catatan" name="catatan" rows="2">{{ old('catatan') }}</textarea>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('sensus.index') }}" class="btn btn-secondary">Batal</a>
                            <button type="submit" class="btn btn-primary">Mulai Sensus</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
