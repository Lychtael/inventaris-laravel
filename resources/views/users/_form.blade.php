{{-- Field form user, dipakai create & edit. $user null saat create. --}}
@php($user = $user ?? null)

<div class="row">
    <div class="col-md-6">
        <div class="mb-3">
            <label for="name" class="form-label">Nama</label>
            <input type="text" class="form-control @error('name') is-invalid @enderror"
                   id="name" name="name" value="{{ old('name', $user?->name) }}" required>
            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>
    <div class="col-md-6">
        <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input type="email" class="form-control @error('email') is-invalid @enderror"
                   id="email" name="email" value="{{ old('email', $user?->email) }}" required>
            @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="mb-3">
            <label for="id_peran" class="form-label">Peran</label>
            <select class="form-select @error('id_peran') is-invalid @enderror" id="id_peran" name="id_peran" required>
                @foreach ($peran as $item)
                    <option value="{{ $item->id }}" @selected(old('id_peran', $user?->id_peran ?? 2) == $item->id)>{{ $item->nama_peran }}</option>
                @endforeach
            </select>
            @error('id_peran') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>
    <div class="col-md-6">
        <div class="mb-3">
            <label for="id_dinas" class="form-label">Dinas</label>
            <select class="form-select @error('id_dinas') is-invalid @enderror" id="id_dinas" name="id_dinas">
                <option value="">Semua dinas</option>
                @foreach ($dinas as $item)
                    <option value="{{ $item->id }}" @selected(old('id_dinas', $user?->id_dinas) == $item->id)>{{ $item->nama_dinas }}</option>
                @endforeach
            </select>
            <div class="form-text">Untuk peran selain Administrator: user hanya melihat dan mengelola aset dinas ini.</div>
            @error('id_dinas') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>
    @if ($user)
        <div class="col-md-6">
            <div class="mb-3">
                <label for="aktif" class="form-label">Status Akun</label>
                <select class="form-select @error('aktif') is-invalid @enderror" id="aktif" name="aktif">
                    <option value="1" @selected(old('aktif', $user->aktif ? '1' : '0') == '1')>Aktif</option>
                    <option value="0" @selected(old('aktif', $user->aktif ? '1' : '0') == '0')>Nonaktif</option>
                </select>
                @error('aktif') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
        </div>
    @endif
</div>

<div class="row">
    <div class="col-md-6">
        <div class="mb-3">
            <label for="password" class="form-label">Password{{ $user ? ' Baru (kosongkan bila tidak diganti)' : '' }}</label>
            <input type="password" class="form-control @error('password') is-invalid @enderror"
                   id="password" name="password" autocomplete="new-password" {{ $user ? '' : 'required' }}>
            @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>
    <div class="col-md-6">
        <div class="mb-3">
            <label for="password_confirmation" class="form-label">Ulangi Password</label>
            <input type="password" class="form-control"
                   id="password_confirmation" name="password_confirmation" autocomplete="new-password" {{ $user ? '' : 'required' }}>
        </div>
    </div>
</div>
