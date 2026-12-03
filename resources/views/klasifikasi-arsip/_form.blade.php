@php
    $formIdPrefix = $formIdPrefix ?? '';
    $showBackButton = $showBackButton ?? true;
    $submitLabel = $submitLabel ?? 'Simpan';
@endphp

<div class="card-body">
    <div class="form-group">
        <label for="{{ $formIdPrefix }}kode_arsip">Kode Arsip</label>
        <input type="text" id="{{ $formIdPrefix }}kode_arsip" name="kode_arsip"
            class="form-control @error('kode_arsip') is-invalid @enderror"
            value="{{ old('kode_arsip', $klasifikasiArsip->kode_arsip ?? '') }}" maxlength="255" required>
        @error('kode_arsip')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>

    <div class="form-group">
        <label for="{{ $formIdPrefix }}nama_kodearsip">Nama Klasifikasi Arsip</label>
        <input type="text" id="{{ $formIdPrefix }}nama_kodearsip" name="nama_kodearsip"
            class="form-control @error('nama_kodearsip') is-invalid @enderror"
            value="{{ old('nama_kodearsip', $klasifikasiArsip->nama_kodearsip ?? '') }}" maxlength="255" required>
        @error('nama_kodearsip')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>

    <div class="form-group">
        <label for="{{ $formIdPrefix }}deskripsi">Deskripsi</label>
        <textarea id="{{ $formIdPrefix }}deskripsi" name="deskripsi" rows="3"
            class="form-control @error('deskripsi') is-invalid @enderror">{{ old('deskripsi', $klasifikasiArsip->deskripsi ?? '') }}</textarea>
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
                <option value="{{ $status->id_status }}" @selected((string) old('status_id', $klasifikasiArsip->status_id ?? 1) === (string) $status->id_status)>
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
        <a href="{{ route('klasifikasi-arsip.index') }}" class="btn btn-default">Kembali</a>
    @endif
    <button type="submit" class="btn btn-primary">{{ $submitLabel }}</button>
</div>
