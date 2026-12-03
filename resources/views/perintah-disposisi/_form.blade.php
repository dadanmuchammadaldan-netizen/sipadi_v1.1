@php
    $formIdPrefix = $formIdPrefix ?? '';
    $showBackButton = $showBackButton ?? true;
    $submitLabel = $submitLabel ?? 'Simpan';
@endphp

<div class="card-body">
    <div class="form-group">
        <label for="{{ $formIdPrefix }}nama_perintah">Perintah Disposisi</label>
        <input type="text" id="{{ $formIdPrefix }}nama_perintah" name="nama_perintah"
            class="form-control @error('nama_perintah') is-invalid @enderror"
            value="{{ old('nama_perintah', $perintahDisposisi->nama_perintah ?? '') }}" maxlength="150" required>
        @error('nama_perintah')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>

    <div class="form-group mb-0">
        <label for="{{ $formIdPrefix }}status_id">Status</label>
        <select id="{{ $formIdPrefix }}status_id" name="status_id"
            class="form-control @error('status_id') is-invalid @enderror" required>
            <option value="">Pilih Status</option>
            @foreach ($statusOptions as $status)
                <option value="{{ $status->id_status }}" @selected((string) old('status_id', $perintahDisposisi->status_id ?? 1) === (string) $status->id_status)>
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
        <a href="{{ route('perintah-disposisi.index') }}" class="btn btn-default">Kembali</a>
    @endif
    <button type="submit" class="btn btn-primary">{{ $submitLabel }}</button>
</div>
