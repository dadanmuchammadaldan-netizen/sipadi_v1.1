@php
    $formIdPrefix = $formIdPrefix ?? '';
    $showBackButton = $showBackButton ?? true;
    $submitLabel = $submitLabel ?? 'Simpan';
@endphp

@push('styles')
    <style>
        .kode-jabatan-select2-wrap .select2-container {
            width: 100% !important;
            display: block;
            max-width: 100% !important;
        }

        .kode-jabatan-select2-wrap .select2-container--default .select2-selection--single {
            min-height: 38px;
            height: auto;
            border: 1px solid #ced4da !important;
            border-radius: 4px;
        }

        .kode-jabatan-select2-wrap .select2-container--default .select2-selection--single .select2-selection__rendered {
            min-height: 36px;
            height: auto !important;
            line-height: 1.4 !important;
            padding: 8px 32px 8px 12px !important;
            white-space: normal;
            overflow-wrap: anywhere;
            word-break: break-word;
            box-sizing: border-box;
        }

        .kode-jabatan-select2-wrap .select2-container--default .select2-selection--single .select2-selection__arrow {
            min-height: 36px;
            height: 100%;
            right: 6px;
        }

        .kode-jabatan-select2-wrap .select2-container--default.select2-container--open .select2-selection--single {
            border-color: #80bdff !important;
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
        }

        .kode-jabatan-select2-dropdown {
            width: 100% !important;
            min-width: 0 !important;
            max-width: 100% !important;
            border: 1px solid #ced4da !important;
            border-radius: 4px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.12);
            box-sizing: border-box;
        }

        .kode-jabatan-select2-dropdown .select2-search--dropdown {
            padding: 8px 12px;
        }

        .kode-jabatan-select2-dropdown .select2-search--dropdown .select2-search__field {
            height: 38px;
            padding: 6px 12px;
            line-height: 24px;
            font-size: 14px;
            font-family: inherit;
            box-sizing: border-box;
            border: 1px solid #ced4da;
            border-radius: 4px;
        }

        .kode-jabatan-select2-dropdown .select2-results__option {
            display: block;
            width: 100%;
            min-height: 44px;
            padding: 10px 12px;
            font-size: 14px;
            line-height: 1.4;
            white-space: normal;
            overflow-wrap: anywhere;
            word-break: break-word;
            box-sizing: border-box;
        }
    </style>
@endpush

<div class="card-body">
    <div class="form-group">
        <label for="{{ $formIdPrefix }}kode_jabatan">Kode Jabatan</label>
        <input type="text" id="{{ $formIdPrefix }}kode_jabatan" name="kode_jabatan"
            class="form-control @error('kode_jabatan') is-invalid @enderror"
            value="{{ old('kode_jabatan', $kodeJabatan->kode_jabatan ?? '') }}" maxlength="255" required>
        @error('kode_jabatan')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>

    <div class="form-group kode-jabatan-select2-wrap">
        <label for="{{ $formIdPrefix }}pemilik_kode">Jabatan</label>
        <select id="{{ $formIdPrefix }}pemilik_kode" name="pemilik_kode"
            class="form-control select2 kode-jabatan-jabatan-select @error('pemilik_kode') is-invalid @enderror"
            data-placeholder="Cari dan pilih jabatan..." required>
            <option value="">Pilih Jabatan</option>
            @foreach ($jabatanOptions as $jabatanOption)
                @php
                    $jabatanLabel = trim((string) $jabatanOption->nama_jabatan);
                @endphp
                <option value="{{ $jabatanOption->id_jabatan }}"
                    @selected((string) old('pemilik_kode', $kodeJabatan->pemilik_kode ?? '') === (string) $jabatanOption->id_jabatan)>
                    {{ $jabatanLabel }}
                </option>
            @endforeach
        </select>
        @error('pemilik_kode')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>

    <div class="form-group">
        <label for="{{ $formIdPrefix }}status_id">Status</label>
        <select id="{{ $formIdPrefix }}status_id" name="status_id"
            class="form-control @error('status_id') is-invalid @enderror" required>
            <option value="">Pilih Status</option>
            @foreach ($statusOptions as $status)
                <option value="{{ $status->id_status }}" @selected((string) old('status_id', $kodeJabatan->status_id ?? 1) === (string) $status->id_status)>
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
        <a href="{{ route('kode-jabatan.index') }}" class="btn btn-default">Kembali</a>
    @endif
    <button type="submit" class="btn btn-primary">{{ $submitLabel }}</button>
</div>

@push('scripts')
    <script>
        $(function() {
            const $jabatanSelect = $('.kode-jabatan-jabatan-select');

            if ($jabatanSelect.length === 0) {
                return;
            }

            if ($jabatanSelect.hasClass('select2-hidden-accessible')) {
                $jabatanSelect.select2('destroy');
            }

            $jabatanSelect.select2({
                width: '100%',
                placeholder: $jabatanSelect.data('placeholder') || 'Cari dan pilih jabatan...',
                allowClear: true,
                dropdownParent: $jabatanSelect.closest('.kode-jabatan-select2-wrap'),
                dropdownAutoWidth: false,
                dropdownCssClass: 'kode-jabatan-select2-dropdown',
                minimumResultsForSearch: 0
            });
        });
    </script>
@endpush
