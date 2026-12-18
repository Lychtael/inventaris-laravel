{{-- Field form kode barang, dipakai create & edit. $kodeBarang null saat create. --}}
@php($kodeBarang = $kodeBarang ?? null)

<div class="mb-3">
    <label for="kode" class="form-label">Kode Barang</label>
    <input type="text" class="form-control @error('kode') is-invalid @enderror"
           id="kode" name="kode" value="{{ old('kode', $kodeBarang?->kode) }}"
           placeholder="Contoh: 1.3.2.05.002.006.002" {{ ($dipakai ?? false) ? 'readonly' : '' }} required>
    @error('kode') <div class="invalid-feedback">{{ $message }}</div> @enderror
    <div class="form-text">
        Format Permendagri 108/2016: Akun.Kelompok.Jenis.Objek.Rincian.Sub Rincian.Sub-sub Rincian.
        @if ($dipakai ?? false) Kode ini sudah dipakai aset sehingga tidak bisa diganti. @endif
    </div>
</div>

<div class="mb-3">
    <label for="uraian" class="form-label">Uraian</label>
    <input type="text" class="form-control @error('uraian') is-invalid @enderror"
           id="uraian" name="uraian" value="{{ old('uraian', $kodeBarang?->uraian) }}" required>
    @error('uraian') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>
