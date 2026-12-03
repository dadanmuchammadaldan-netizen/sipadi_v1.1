@php
    $formIdPrefix = $formIdPrefix ?? '';
    $showBackButton = $showBackButton ?? true;
    $submitLabel = $submitLabel ?? 'Simpan';
@endphp

<div class="card-body">
    <div class="form-group">
        <label for="{{ $formIdPrefix }}nama_jabatan">Nama Jabatan</label>
        <input type="text" id="{{ $formIdPrefix }}nama_jabatan" name="nama_jabatan"
            class="form-control @error('nama_jabatan') is-invalid @enderror"
            value="{{ old('nama_jabatan', $jabatan->nama_jabatan ?? '') }}" maxlength="255" required>
        @error('nama_jabatan')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>

    <div class="form-group">
        <label for="{{ $formIdPrefix }}alias_jabatan">Alias Jabatan</label>
        <input type="text" id="{{ $formIdPrefix }}alias_jabatan" name="alias_jabatan"
            class="form-control @error('alias_jabatan') is-invalid @enderror"
            value="{{ old('alias_jabatan', $jabatan->alias_jabatan ?? '') }}" maxlength="255">
        <small class="form-text text-muted">Opsional. Jika kosong, tampilan dapat fallback ke nama jabatan.</small>
        @error('alias_jabatan')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>

    <div class="form-group">
        <label for="{{ $formIdPrefix }}direktorat_id">Direktorat</label>
        <select id="{{ $formIdPrefix }}direktorat_id" name="direktorat_id"
            class="form-control @error('direktorat_id') is-invalid @enderror" required>
            <option value="">Pilih Direktorat</option>
            @foreach ($direktoratOptions as $direktoratOption)
                <option value="{{ $direktoratOption->id_direktorat }}" @selected((string) old('direktorat_id', $jabatan->direktorat_id ?? '') === (string) $direktoratOption->id_direktorat)>
                    {{ $direktoratOption->nama_direktorat }}
                </option>
            @endforeach
        </select>
        @error('direktorat_id')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>

    <div class="form-group">
        <label for="{{ $formIdPrefix }}lvjabatan_id">Level Jabatan</label>
        <select id="{{ $formIdPrefix }}lvjabatan_id" name="lvjabatan_id"
            class="form-control @error('lvjabatan_id') is-invalid @enderror" required>
            <option value="">Pilih Level Jabatan</option>
            @foreach ($levelJabatanOptions as $levelJabatanOption)
                <option value="{{ $levelJabatanOption->id_lvjabatan }}" @selected((string) old('lvjabatan_id', $jabatan->lvjabatan_id ?? '') === (string) $levelJabatanOption->id_lvjabatan)>
                    {{ $levelJabatanOption->nama_lvjabatan }}
                </option>
            @endforeach
        </select>
        @error('lvjabatan_id')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>

    <div class="form-group">
        <label for="{{ $formIdPrefix }}status_id">Status</label>
        <select id="{{ $formIdPrefix }}status_id" name="status_id"
            class="form-control @error('status_id') is-invalid @enderror" required>
            <option value="">Pilih Status</option>
            @foreach ($statusOptions as $status)
                <option value="{{ $status->id_status }}" @selected((string) old('status_id', $jabatan->status_id ?? '') === (string) $status->id_status)>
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
        <a href="{{ route('jabatan.index') }}" class="btn btn-default">Kembali</a>
    @endif
    <button type="submit" class="btn btn-primary">{{ $submitLabel }}</button>
</div>
