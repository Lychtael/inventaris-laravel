{{-- Field form kondisi, dipakai create & edit. $kondisi null saat create. --}}
@php($kondisi = $kondisi ?? null)

<div class="row">
    <div class="col-md-4">
        <div class="mb-3">
            <label for="kode" class="form-label">Kode Singkat</label>
            <input type="text" class="form-control @error('kode') is-invalid @enderror"
                   id="kode" name="kode" value="{{ old('kode', $kondisi?->kode) }}" placeholder="Contoh: B, KB, RB">
            @error('kode') <div class="invalid-feedback">{{ $message }}</div> @enderror
            <div class="form-text">Dipakai di kolom Keadaan Barang pada cetak Buku Inventaris.</div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="mb-3">
            <label for="nama_kondisi" class="form-label">Nama Kondisi</label>
            <input type="text" class="form-control @error('nama_kondisi') is-invalid @enderror"
                   id="nama_kondisi" name="nama_kondisi" value="{{ old('nama_kondisi', $kondisi?->nama_kondisi) }}"
                   placeholder="Contoh: Kurang Baik" required>
            @error('nama_kondisi') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>
</div>
