@php
    $formIdPrefix = $formIdPrefix ?? '';
    $showBackButton = $showBackButton ?? true;
    $submitLabel = $submitLabel ?? 'Simpan';
@endphp

<div class="card-body">
    <div class="form-group">
        <label for="{{ $formIdPrefix }}nama_sifatagenda">Nama Sifat Agenda</label>
        <input type="text" id="{{ $formIdPrefix }}nama_sifatagenda" name="nama_sifatagenda"
            class="form-control @error('nama_sifatagenda') is-invalid @enderror"
            value="{{ old('nama_sifatagenda', $sifatAgenda->nama_sifatagenda ?? '') }}" maxlength="255" required>
        @error('nama_sifatagenda')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>

    <div class="form-group mb-0">
        <label for="{{ $formIdPrefix }}status_id">Status</label>
        <select id="{{ $formIdPrefix }}status_id" name="status_id"
            class="form-control @error('status_id') is-invalid @enderror" required>
            <option value="">Pilih Status</option>
            @foreach ($statusOptions as $status)
                <option value="{{ $status->id_status }}" @selected((string) old('status_id', $sifatAgenda->status_id ?? 1) === (string) $status->id_status)>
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
        <a href="{{ route('sifat-agenda.index') }}" class="btn btn-default">Kembali</a>
    @endif
    <button type="submit" class="btn btn-primary">{{ $submitLabel }}</button>
</div>
