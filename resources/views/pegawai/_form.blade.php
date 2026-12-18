{{-- Field form pegawai, dipakai create & edit. $pegawai null saat create. --}}
@php($pegawai = $pegawai ?? null)

<div class="row">
    <div class="col-md-8">
        <div class="mb-3">
            <label for="nama" class="form-label">Nama (beserta gelar)</label>
            <input type="text" class="form-control @error('nama') is-invalid @enderror"
                   id="nama" name="nama" value="{{ old('nama', $pegawai?->nama) }}" required>
            @error('nama') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>
    <div class="col-md-4">
        <div class="mb-3">
            <label for="nip" class="form-label">NIP (Opsional)</label>
            <input type="text" class="form-control @error('nip') is-invalid @enderror"
                   id="nip" name="nip" value="{{ old('nip', $pegawai?->nip) }}" placeholder="19720813 199703 2 003">
            @error('nip') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="mb-3">
            <label for="jabatan" class="form-label">Jabatan (Opsional)</label>
            <input type="text" class="form-control @error('jabatan') is-invalid @enderror"
                   id="jabatan" name="jabatan" value="{{ old('jabatan', $pegawai?->jabatan) }}" placeholder="Contoh: Kabid. TIK">
            @error('jabatan') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>
    <div class="col-md-6">
        <div class="mb-3">
            <label for="id_bidang" class="form-label">Bidang (Opsional)</label>
            <select class="form-select @error('id_bidang') is-invalid @enderror" id="id_bidang" name="id_bidang">
                <option value="">-- Tanpa Bidang --</option>
                @foreach ($bidang as $item)
                    <option value="{{ $item->id }}" @selected(old('id_bidang', $pegawai?->id_bidang) == $item->id)>
                        {{ $item->nama_bidang }} (Dinas: {{ $item->dinas->nama_dinas ?? 'N/A' }})
                    </option>
                @endforeach
            </select>
            @error('id_bidang') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="mb-3">
            <label for="id_user" class="form-label">Akun Login (Opsional)</label>
            <select class="form-select @error('id_user') is-invalid @enderror" id="id_user" name="id_user">
                <option value="">-- Tidak punya akun --</option>
                @foreach ($users as $item)
                    <option value="{{ $item->id }}" @selected(old('id_user', $pegawai?->id_user) == $item->id)>{{ $item->name }} ({{ $item->email }})</option>
                @endforeach
            </select>
            @error('id_user') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>
    <div class="col-md-6">
        <div class="mb-3">
            <label for="aktif" class="form-label">Status</label>
            <select class="form-select @error('aktif') is-invalid @enderror" id="aktif" name="aktif">
                <option value="1" @selected(old('aktif', ($pegawai?->aktif ?? true) ? '1' : '0') == '1')>Aktif</option>
                <option value="0" @selected(old('aktif', ($pegawai?->aktif ?? true) ? '1' : '0') == '0')>Nonaktif (pensiun/mutasi)</option>
            </select>
            @error('aktif') <div class="invalid-feedback">{{ $message }}</div> @enderror
            <div class="form-text">Pegawai nonaktif tidak muncul di pilihan form aset/lokasi.</div>
        </div>
    </div>
</div>
