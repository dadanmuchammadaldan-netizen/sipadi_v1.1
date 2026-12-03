@php
    $formIdPrefix = $formIdPrefix ?? '';
    $showBackButton = $showBackButton ?? true;
    $submitLabel = $submitLabel ?? 'Simpan';
@endphp

<div class="card-body">
    <div class="form-group">
        <label for="{{ $formIdPrefix }}kode_naskah">Kode Naskah</label>
        <input type="text" id="{{ $formIdPrefix }}kode_naskah" name="kode_naskah"
            class="form-control @error('kode_naskah') is-invalid @enderror"
            value="{{ old('kode_naskah', $kodeNaskah->kode_naskah ?? '') }}" maxlength="20" required>
        @error('kode_naskah')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>

    <div class="form-group">
        <label for="{{ $formIdPrefix }}nama_kodenaskah">Nama Kode Naskah</label>
        <input type="text" id="{{ $formIdPrefix }}nama_kodenaskah" name="nama_kodenaskah"
            class="form-control @error('nama_kodenaskah') is-invalid @enderror"
            value="{{ old('nama_kodenaskah', $kodeNaskah->nama_kodenaskah ?? '') }}" maxlength="150" required>
        @error('nama_kodenaskah')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>

    <div class="form-group">
        <label for="{{ $formIdPrefix }}deskripsi">Deskripsi</label>
        <textarea id="{{ $formIdPrefix }}deskripsi" name="deskripsi" rows="3"
            class="form-control @error('deskripsi') is-invalid @enderror">{{ old('deskripsi', $kodeNaskah->deskripsi ?? '') }}</textarea>
        @error('deskripsi')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>

    <div class="form-group mb-0">
        <label for="{{ $formIdPrefix }}status_id">Status</label>
        <select id="{{ $formIdPrefix }}status_id" name="status_id"
            class="form-control @error('status_id') is-invalid @enderror" required>
            <option value="">Pilih Status</option>
            @foreach ($statusOptions as $status)
                <option value="{{ $status->id_status }}" @selected((string) old('status_id', $kodeNaskah->status_id ?? 1) === (string) $status->id_status)>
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
        <a href="{{ route('kode-naskah.index') }}" class="btn btn-default">Kembali</a>
    @endif
    <button type="submit" class="btn btn-primary">{{ $submitLabel }}</button>
</div>
