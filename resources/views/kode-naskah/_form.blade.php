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

    <div class="form-group">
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

    @php
        $selectedModules = collect(old('allowed_modules', $kodeNaskah->allowed_modules ?? []))
            ->map(fn ($m) => (string) $m)
            ->all();
    @endphp
    <div class="form-group mb-0">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <label class="mb-0">Aktifkan pada Modul Rekam</label>
            <button type="button" class="btn btn-outline-success btn-xs" id="btnToggleAllRekamModules">
                <i class="fas fa-check-double mr-1"></i> Aktifkan Semua Modul Rekam
            </button>
        </div>
        <div class="border rounded p-3 bg-light">
            <div class="row">
                @foreach (\App\Models\KodeNaskah\KodeNaskah::REKAM_MODULES as $modKey => $modLabel)
                    <div class="col-md-6 mb-2">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox"
                                class="custom-control-input rekam-module-checkbox"
                                id="{{ $formIdPrefix }}mod_{{ $modKey }}"
                                name="allowed_modules[]"
                                value="{{ $modKey }}"
                                @checked(in_array($modKey, $selectedModules, true))>
                            <label class="custom-control-label font-weight-normal" for="{{ $formIdPrefix }}mod_{{ $modKey }}">
                                {{ $modLabel }}
                            </label>
                        </div>
                    </div>
                @endforeach
            </div>
            <small class="text-muted d-block mt-1">
                Kode naskah hanya akan muncul di dropdown Jenis Naskah pada modul yang dicentang (selama Status = Aktif).
            </small>
        </div>
    </div>
</div>

@push('scripts')
<script>
    $(function () {
        const $statusSelect = $('#{{ $formIdPrefix }}status_id');
        const $boxes = $('.rekam-module-checkbox');
        const $toggleAllBtn = $('#btnToggleAllRekamModules');

        function syncRekamModuleState() {
            const isAktif = String($statusSelect.val()) === '1';
            if (!isAktif) {
                $boxes.prop('checked', false).prop('disabled', true);
                $toggleAllBtn.prop('disabled', true);
            } else {
                $boxes.prop('disabled', false);
                $toggleAllBtn.prop('disabled', false);
            }
        }

        $statusSelect.on('change', syncRekamModuleState);
        syncRekamModuleState();

        $toggleAllBtn.on('click', function () {
            if ($(this).prop('disabled')) return;
            const allChecked = $boxes.length > 0 && $boxes.filter(':checked').length === $boxes.length;
            $boxes.prop('checked', !allChecked);
        });
    });
</script>
@endpush

<div class="card-footer">
    @if ($showBackButton)
        <a href="{{ route('kode-naskah.index') }}" class="btn btn-default">Kembali</a>
    @endif
    <button type="submit" class="btn btn-primary">{{ $submitLabel }}</button>
</div>
