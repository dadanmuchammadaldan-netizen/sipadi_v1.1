@php
    $formIdPrefix = $formIdPrefix ?? '';
    $showBackButton = $showBackButton ?? true;
    $submitLabel = $submitLabel ?? 'Simpan';
    $selectedKelompok = old('kel_lvjabatan', $levelJabatan->kel_lvjabatan ?? '-');
@endphp

<div class="card-body">
    <div class="form-group">
        <label for="{{ $formIdPrefix }}nama_lvjabatan">Nama Level Jabatan</label>
        <input type="text" id="{{ $formIdPrefix }}nama_lvjabatan" name="nama_lvjabatan"
            class="form-control @error('nama_lvjabatan') is-invalid @enderror"
            value="{{ old('nama_lvjabatan', $levelJabatan->nama_lvjabatan ?? '') }}" maxlength="255" required>
        @error('nama_lvjabatan')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>

    <div class="form-group">
        <label for="{{ $formIdPrefix }}kel_lvjabatan">Kelompok</label>
        <select id="{{ $formIdPrefix }}kel_lvjabatan" name="kel_lvjabatan"
            class="form-control @error('kel_lvjabatan') is-invalid @enderror" required>
            @foreach ($kelompokOptions as $kelompokOption)
                <option value="{{ $kelompokOption }}" @selected((string) $selectedKelompok === (string) $kelompokOption)>
                    {{ $kelompokOption }}
                </option>
            @endforeach
        </select>
        @error('kel_lvjabatan')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>

    <div class="form-group">
        <label for="{{ $formIdPrefix }}status_id">Status</label>
        <select id="{{ $formIdPrefix }}status_id" name="status_id"
            class="form-control @error('status_id') is-invalid @enderror" required>
            <option value="">Pilih Status</option>
            @foreach ($statusOptions as $status)
                <option value="{{ $status->id_status }}" @selected((string) old('status_id', $levelJabatan->status_id ?? '') === (string) $status->id_status)>
                    {{ $status->nama_status }}
                </option>
            @endforeach
        </select>
        @error('status_id')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
</div>

<div class="card-footer">
    @if ($showBackButton)
        <a href="{{ route('level-jabatan.index') }}" class="btn btn-default">Kembali</a>
    @endif
    <button type="submit" class="btn btn-primary">{{ $submitLabel }}</button>
</div>
