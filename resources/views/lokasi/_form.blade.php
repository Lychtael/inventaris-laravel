{{-- Field form lokasi, dipakai create & edit. $lokasi null saat create. --}}
@php($lokasi = $lokasi ?? null)

<div class="row">
    <div class="col-md-8">
        <div class="mb-3">
            <label for="nama_lokasi" class="form-label">Nama Lokasi/Ruangan</label>
            <input type="text" class="form-control @error('nama_lokasi') is-invalid @enderror"
                   id="nama_lokasi" name="nama_lokasi" value="{{ old('nama_lokasi', $lokasi?->nama_lokasi) }}"
                   placeholder="Contoh: BMD - KORPRI" required>
            @error('nama_lokasi') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>
    <div class="col-md-4">
        <div class="mb-3">
            <label for="kode_lokasi" class="form-label">Kode Lokasi (Opsional)</label>
            <input type="text" class="form-control @error('kode_lokasi') is-invalid @enderror"
                   id="kode_lokasi" name="kode_lokasi" value="{{ old('kode_lokasi', $lokasi?->kode_lokasi) }}"
                   placeholder="Contoh: 12.02.10">
            @error('kode_lokasi') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>
</div>

<div class="mb-3">
    <label for="id_bidang" class="form-label">Bidang (Opsional)</label>
    <select class="form-select @error('id_bidang') is-invalid @enderror" id="id_bidang" name="id_bidang">
        <option value="">-- Tanpa Bidang --</option>
        @foreach ($bidang as $item)
            <option value="{{ $item->id }}" @selected(old('id_bidang', $lokasi?->id_bidang) == $item->id)>
                {{ $item->nama_bidang }} (Dinas: {{ $item->dinas->nama_dinas ?? 'N/A' }})
            </option>
        @endforeach
    </select>
    @error('id_bidang') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>

<div class="row">
    <div class="col-md-6">
        <div class="mb-3">
            <label for="gedung" class="form-label">Gedung (Opsional)</label>
            <input type="text" class="form-control @error('gedung') is-invalid @enderror"
                   id="gedung" name="gedung" value="{{ old('gedung', $lokasi?->gedung) }}">
            @error('gedung') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>
    <div class="col-md-6">
        <div class="mb-3">
            <label for="lantai" class="form-label">Lantai (Opsional)</label>
            <input type="text" class="form-control @error('lantai') is-invalid @enderror"
                   id="lantai" name="lantai" value="{{ old('lantai', $lokasi?->lantai) }}">
            @error('lantai') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>
</div>

<div class="mb-3">
    <label for="id_penanggung_jawab" class="form-label">Penanggung Jawab Ruangan (Opsional)</label>
    <select class="form-select @error('id_penanggung_jawab') is-invalid @enderror" id="id_penanggung_jawab" name="id_penanggung_jawab">
        <option value="">-- Belum Ditentukan --</option>
        @foreach ($pegawai as $item)
            <option value="{{ $item->id }}" @selected(old('id_penanggung_jawab', $lokasi?->id_penanggung_jawab) == $item->id)>{{ $item->label }}</option>
        @endforeach
    </select>
    @error('id_penanggung_jawab') <div class="invalid-feedback">{{ $message }}</div> @enderror
    <div class="form-text">Daftar diambil dari master Pegawai.</div>
</div>
