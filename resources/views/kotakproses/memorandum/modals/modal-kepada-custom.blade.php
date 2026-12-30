{{-- ===================================================== --}}
{{-- MODAL: UBAH KEPADA CUSTOM (AJAX SUBMISSION) --}}
{{-- Untuk tujuan memo manual (di luar karyawan internal) --}}
{{-- ===================================================== --}}

@php
    $kepadaCustomValue = $memo->kepada_custom === 'Seluruh Pegawai'
        ? ''
        : trim((string) ($memo->kepada_custom ?? ''));

    $kepadaCustomTags = collect(explode(',', $kepadaCustomValue))
        ->map(static fn ($item) => trim((string) $item))
        ->filter(static fn ($item) => $item !== '')
        ->unique()
        ->values();
@endphp

@push('styles')
    <style>
        #modalKepadaCustom .modal-dialog {
            margin-top: 4.5rem;
        }

        #modalKepadaCustom .modal-content {
            min-height: 0;
            display: flex;
            flex-direction: column;
            position: relative;
        }

        #modalKepadaCustom .modal-body {
            flex: 1 1 auto;
            min-height: 0;
            padding-top: 1.5rem;
            padding-bottom: 1rem;
        }

        #modalKepadaCustom .modal-footer {
            padding: 1rem;
            padding-top: 0.5rem;
            padding-bottom: 1.25rem;
        }

        #modalKepadaCustom .select2-container {
            width: 100% !important;
            display: block;
        }

        #modalKepadaCustom .select2-container--default .select2-selection--multiple {
            height: auto;
            min-height: 92px;
            padding: 7px 12px 10px;
            border: 1px solid #ced4da;
            border-radius: 0.375rem;
            background-color: #ffffff;
            overflow: visible;
        }

        #modalKepadaCustom .select2-container--default.select2-container--focus .select2-selection--multiple,
        #modalKepadaCustom .select2-container--default.select2-container--open .select2-selection--multiple {
            border-color: #80bdff !important;
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
        }

        #modalKepadaCustom .select2-container--default .select2-selection--multiple .select2-selection__choice {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin: 0;
            padding: 8px 12px 8px 28px;
            min-height: 44px;
            border: 1px solid #0067AC !important;
            border-radius: 4px;
            background-color: #0067AC;
            color: #ffffff;
            font-size: 0.875rem;
            line-height: 1.2;
            position: relative;
        }

        #modalKepadaCustom .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
            color: #ffffff !important;
            position: absolute;
            left: 8px;
            top: 50%;
            transform: translateY(-50%);
            margin: 0 !important;
            padding: 0 !important;
            border: 0 !important;
            background: transparent !important;
            box-shadow: none !important;
            font-weight: 700;
            line-height: 1;
        }

        #modalKepadaCustom .select2-container--default .select2-selection--multiple .select2-selection__rendered {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 3px;
            width: 100%;
            padding-left: 0;
            padding-right: 0;
            margin: 0;
        }

        #modalKepadaCustom .select2-container--default .select2-selection--multiple .select2-search__field {
            margin: 0 !important;
            padding: 0 10px !important;
            min-height: 44px;
            height: 44px !important;
            line-height: 44px;
            font-size: 14px !important;
            font-family: inherit !important;
            width: 100% !important;
            min-width: 100% !important;
            max-width: none !important;
            border: 1px solid #ced4da;
            border-radius: 4px;
            box-sizing: border-box;
            display: block;
        }

        #modalKepadaCustom .select2-container--default .select2-selection--multiple .select2-search--inline {
            display: flex;
            flex: 0 0 100%;
            min-width: 100%;
            width: 100% !important;
            max-width: 100% !important;
            margin-top: 20px;
            margin-bottom: 0;
            min-height: 44px;
        }

        #modalKepadaCustom .select2-container--default.select2-container--open .select2-selection--multiple .select2-search--inline {
            display: block;
            flex: 1 1 100%;
            min-width: 100%;
            width: 100% !important;
        }

        #modalKepadaCustom .select2-container--default.select2-container--open .select2-selection--multiple .select2-search--inline .select2-search__field {
            width: 100% !important;
            min-width: 100%;
            margin-top: 0 !important;
        }

        #modalKepadaCustom .select2-results__options {
            max-height: 240px !important;
            overflow-y: auto;
            overflow-x: hidden;
        }

        #modalKepadaCustom .select2-container--open .select2-dropdown {
            max-width: 100% !important;
            box-sizing: border-box;
            border: 1px solid #ced4da !important;
            border-radius: 4px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.12);
        }

        #modalKepadaCustom .select2-container--open .select2-dropdown--below {
            margin-top: 4px;
        }

        #modalKepadaCustom .select2-results__option {
            min-height: 44px;
            padding: 10px 12px !important;
            line-height: 1.4;
            overflow-wrap: anywhere;
            word-break: break-word;
        }

        @media (max-width: 767.98px) {
            #modalKepadaCustom .modal-dialog {
                margin-top: 2.5rem;
            }

            #modalKepadaCustom .modal-content {
                min-height: 0;
            }

            #modalKepadaCustom .modal-body {
                min-height: 0;
                padding-bottom: 1rem;
            }

            #modalKepadaCustom .select2-results__options {
                max-height: 300px !important;
            }
        }
    </style>
@endpush

<div class="modal fade" id="modalKepadaCustom" tabindex="-1" role="dialog" aria-labelledby="modalKepadaCustomLabel"
    aria-hidden="true">

    <div class="modal-dialog modal-md" role="document">

        <div class="modal-content">

            {{-- HEADER --}}
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold" id="modalKepadaCustomLabel">
                    Ubah Kepada (Custom)
                </h5>

                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>

            {{-- BODY --}}
            <div class="modal-body">

                {{-- OPTION 1: Kepada Spesifik --}}
                <div class="form-group">
                    <div class="custom-control custom-radio mb-3">
                        <input type="radio" id="kepadaSpesifik" name="kepada_type" value="spesifik"
                            class="custom-control-input"
                            {{ !$memo->kepada_custom || $memo->kepada_custom !== 'Seluruh Pegawai' ? 'checked' : '' }}>
                        <label class="custom-control-label font-weight-bold" for="kepadaSpesifik">
                            Kepada Spesifik / Custom
                        </label>
                    </div>

                    <select id="inputKepadaCustom" name="kepada_custom_tags[]" class="form-control" multiple
                        data-placeholder="Ketik tujuan custom lalu tekan Enter...">
                        @foreach ($kepadaCustomTags as $tag)
                            <option value="{{ $tag }}" selected>{{ $tag }}</option>
                        @endforeach
                    </select>

                    <small class="text-muted d-block mt-2">
                        Ketik tujuan custom lalu tekan Enter atau Tab untuk menambah lebih dari satu penerima.
                    </small>
                </div>

                <hr>

                {{-- OPTION 2: Seluruh Pegawai --}}
                <div class="form-group">
                    <div class="custom-control custom-radio">
                        <input type="radio" id="kepadaSeluruh" name="kepada_type" value="seluruh"
                            class="custom-control-input"
                            {{ $memo->kepada_custom === 'Seluruh Pegawai' ? 'checked' : '' }}>
                        <label class="custom-control-label font-weight-bold" for="kepadaSeluruh">
                            Seluruh Pegawai (Aktif)
                        </label>
                    </div>

                    <small class="text-muted d-block mt-2">
                        Kirim ke semua karyawan aktif di sistem. Di cetak: "Kepada: Seluruh Pegawai"
                    </small>
                </div>

            </div>

            {{-- FOOTER --}}
            <div class="modal-footer">

                <button type="button" class="btn btn-secondary" data-dismiss="modal">
                    Batal
                </button>

                <button type="button" id="btnSimpanKepadaCustom" class="btn btn-primary">
                    Simpan Tujuan Custom
                </button>

                <span id="loadingKepadaCustom" style="display: none; margin-left: 10px;">
                    <i class="fas fa-spinner fa-spin"></i> Menyimpan...
                </span>

            </div>

        </div>
    </div>
</div>

{{-- ===================================================== --}}
{{-- JAVASCRIPT: HANDLE RADIO BUTTON + AJAX SUBMISSION --}}
{{-- ===================================================== --}}
@push('scripts')
    <script>
        $(function() {
            const $modalKepadaCustom = $('#modalKepadaCustom');
            const $inputKepadaCustom = $('#inputKepadaCustom');
            const initialCustomTags = @json($kepadaCustomTags->values()->all());

            function escapeHtml(value) {
                return $('<div>').text(String(value || '')).html();
            }

            function renderKepadaCustomDisplay(value) {
                const normalizedValue = $.trim(String(value || ''));

                if (normalizedValue === '') {
                    return '<span class="memo-detail-muted">-</span>';
                }

                if (normalizedValue === 'Seluruh Pegawai') {
                    return '<b>Seluruh Pegawai</b>';
                }

                const items = normalizedValue
                    .split(',')
                    .map(function(item) {
                        return $.trim(item);
                    })
                    .filter(function(item) {
                        return item !== '';
                    });

                if (items.length === 0) {
                    return '<b>' + escapeHtml(normalizedValue) + '</b>';
                }

                const listItems = items
                    .map(function(item) {
                        return '<li><b>' + escapeHtml(item) + '</b></li>';
                    })
                    .join('');

                return '<ol class="mb-0 pl-3">' + listItems + '</ol>';
            }

            function alignKepadaCustomDropdown() {
                const parent = $modalKepadaCustom.find('.modal-content')[0];
                const selection = $inputKepadaCustom.next('.select2-container')[0];
                const dropdown = $modalKepadaCustom.find('.select2-container--open .select2-dropdown').last()[0];

                if (!parent || !selection || !dropdown) {
                    return;
                }

                const $dropdownContainer = $(dropdown).closest('.select2-container');
                const dropdownHeight = $dropdownContainer.outerHeight() || 0;
                const parentRect = parent.getBoundingClientRect();
                const selectionRect = selection.getBoundingClientRect();
                const parentStyle = window.getComputedStyle(parent);
                const borderLeft = parseFloat(parentStyle.borderLeftWidth) || 0;
                const borderTop = parseFloat(parentStyle.borderTopWidth) || 0;
                const belowSpace = parentRect.bottom - selectionRect.bottom;
                const aboveSpace = selectionRect.top - parentRect.top;
                const openAbove = dropdownHeight > belowSpace && aboveSpace > dropdownHeight;
                const top = openAbove
                    ? selectionRect.top - parentRect.top - borderTop - dropdownHeight + parent.scrollTop
                    : selectionRect.bottom - parentRect.top - borderTop + parent.scrollTop;
                const left = selectionRect.left - parentRect.left - borderLeft + parent.scrollLeft;
                const width = Math.min(selectionRect.width + 45, window.innerWidth - selectionRect.left - 8);
                const dropdownNode = $dropdownContainer[0];

                dropdownNode.style.setProperty('position', 'absolute', 'important');
                dropdownNode.style.setProperty('top', `${Math.max(0, top)}px`, 'important');
                dropdownNode.style.setProperty('left', `${Math.max(0, left)}px`, 'important');
                dropdownNode.style.setProperty('width', `${Math.max(0, width)}px`, 'important');
                dropdownNode.style.setProperty('transform', 'none', 'important');
            }

            function initializeKepadaCustomSelect2() {
                if ($inputKepadaCustom.hasClass('select2-hidden-accessible')) {
                    $inputKepadaCustom.select2('destroy');
                }

                $inputKepadaCustom.select2({
                    width: '100%',
                    dropdownParent: $modalKepadaCustom.find('.modal-content'),
                    tags: true,
                    tokenSeparators: [','],
                    placeholder: $inputKepadaCustom.data('placeholder') || 'Ketik tujuan custom lalu tekan Enter...',
                    allowClear: false,
                    closeOnSelect: true,
                    minimumResultsForSearch: 0,
                    createTag: function(params) {
                        const term = $.trim(params.term || '');

                        if (term === '') {
                            return null;
                        }

                        return {
                            id: term,
                            text: term,
                            newTag: true
                        };
                    },
                    insertTag: function(data, tag) {
                        data.push(tag);
                    },
                    language: {
                        noResults: function() {
                            return 'Ketik lalu tekan Enter untuk menambah penerima';
                        },
                        searching: function() {
                            return 'Mencari...';
                        }
                    }
                });
            }

            $inputKepadaCustom.on('select2:open', function() {
                window.requestAnimationFrame(function() {
                    alignKepadaCustomDropdown();
                    window.setTimeout(alignKepadaCustomDropdown, 0);
                });
            });

            $(window).on('resize.memoKepadaCustomDropdown', alignKepadaCustomDropdown);

            function customKepadaTags() {
                return ($inputKepadaCustom.val() || [])
                    .map(function(value) {
                        return $.trim(String(value || ''));
                    })
                    .filter(function(value) {
                        return value !== '';
                    });
            }

            function syncKepadaCustomInputState() {
                const type = $('input[name="kepada_type"]:checked').val();
                const isSeluruh = type === 'seluruh';

                if (isSeluruh) {
                    $inputKepadaCustom.val(null).trigger('change');
                    $inputKepadaCustom.prop('disabled', true);
                } else {
                    $inputKepadaCustom.prop('disabled', false);

                    if (customKepadaTags().length === 0 && initialCustomTags.length > 0) {
                        $inputKepadaCustom.val(initialCustomTags).trigger('change');
                    }
                }
            }

            initializeKepadaCustomSelect2();
            syncKepadaCustomInputState();

            // Radio button change handler
            $('input[name="kepada_type"]').on('change', syncKepadaCustomInputState);

            $modalKepadaCustom.on('shown.bs.modal', function() {
                initializeKepadaCustomSelect2();
                syncKepadaCustomInputState();
            });

            // AJAX Form Submit
            $('#btnSimpanKepadaCustom').on('click', function(e) {
                e.preventDefault();

                const type = $('input[name="kepada_type"]:checked').val();
                const kepadaTags = customKepadaTags();
                const kepadaValue = type === 'seluruh'
                    ? 'Seluruh Pegawai'
                    : kepadaTags.join(', ');

                if (!kepadaValue) {
                    alert('Isi Kepada Custom terlebih dahulu');
                    return;
                }

                // Show loading
                $('#btnSimpanKepadaCustom').prop('disabled', true).hide();
                $('#loadingKepadaCustom').show();

                $.ajax({
                    url: '{{ route(($kpPrefix ?? 'kotakproses.memorandum.').'updateKepadaCustom', $memo->id_memo) }}',
                    method: 'PUT',
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                    },
                    data: {
                        kepada_custom: kepadaValue,
                    },
                    success: function(response) {
                        // Close modal
                        $('#modalKepadaCustom').modal('hide');

                        // Refresh penerima list in show view
                        if (type === 'seluruh') {
                            // Update kepada custom display
                            $('[data-field="kepada_custom"]').html(renderKepadaCustomDisplay('Seluruh Pegawai'));

                            // Note: penerima list will be populated on server side
                            // Optionally, reload page for full data
                            location.reload();
                        } else {
                            // Update kepad custom display
                            $('[data-field="kepada_custom"]').html(renderKepadaCustomDisplay(kepadaValue));

                            // Keep modal open for penerima editing if needed
                            setTimeout(() => {
                                location.reload();
                            }, 500);
                        }

                        // Show success message
                        const successMsg = $(
                                '<div class="alert alert-success alert-dismissible fade show" style="margin-bottom: 10px;">'
                                )
                            .html(
                                '<i class="fas fa-check-circle mr-1"></i> Tujuan custom berhasil diperbarui.'
                                )
                            .prependTo('.content-wrapper');

                        setTimeout(() => successMsg.fadeOut(function() {
                            $(this).remove();
                        }), 3000);
                    },
                    error: function(xhr) {
                        // Show error
                        const errorMsg = $(
                                '<div class="alert alert-danger alert-dismissible fade show" style="margin-bottom: 10px;">'
                                )
                            .html(
                                '<i class="fas fa-exclamation-circle mr-1"></i> Gagal menyimpan. Silakan coba lagi.'
                                )
                            .prependTo('.content-wrapper');

                        setTimeout(() => errorMsg.fadeOut(function() {
                            $(this).remove();
                        }), 3000);

                        console.error('AJAX Error:', xhr);
                    },
                    complete: function() {
                        // Hide loading
                        $('#btnSimpanKepadaCustom').prop('disabled', false).show();
                        $('#loadingKepadaCustom').hide();
                    }
                });
            });
        });
    </script>
@endpush

{{-- ===================================================== --}}
{{-- END MODAL: UBAH KEPADA CUSTOM --}}
{{-- ===================================================== --}}
