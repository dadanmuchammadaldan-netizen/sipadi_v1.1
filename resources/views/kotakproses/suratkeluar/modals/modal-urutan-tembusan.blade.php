@php
    $modalTembusanRows = collect();
    $modalTembusanOrderType = 'text';

    if ($usesCanonicalTembusan && $canonicalTembusanList->isNotEmpty()) {
        $modalTembusanOrderType = 'document_recipient';
        $modalTembusanRows = $canonicalTembusanList->map(function ($docRec, $index) use ($cleanLeadingNumber) {
            $karyawan = $docRec->assignment?->karyawan;
            $jabatan = $docRec->display_label ?: ($docRec->assignment?->displayJabatanLabel() ?: ($karyawan?->jabatan?->nama_jabatan ?? ''));
            $nama = $karyawan?->nama_karyawan ?? ($docRec->manual_label ?? '');
            if ($docRec->recipient_type === 'manual' || (! $docRec->assignment_id && ! $karyawan)) {
                $label = trim((string) ($docRec->manual_label ?? $docRec->display_label ?? $nama));
            } else {
                // Tembusan internal: hanya assignment jabatan tanpa nama karyawan
                $label = trim((string) ($jabatan ?: ($nama ?: ($docRec->manual_label ?? '-'))));
                if (! empty($nama) && $label !== $nama) {
                    $label = trim((string) preg_replace('/\s*-\s*' . preg_quote($nama, '/') . '$/i', '', $label));
                }
            }
            $cleanLabel = $cleanLeadingNumber($label);
            $rank = \App\Support\JabatanOrder::rankJabatan($jabatan !== '' ? $jabatan : $cleanLabel);

            return (object) [
                'id' => (int) $docRec->id,
                'label' => $cleanLabel,
                'jabatan' => $jabatan,
                'nama' => $nama,
                'rank' => $rank,
                'is_internal' => (bool) $docRec->assignment_id || $karyawan,
            ];
        });
    } elseif ($tembusanDisplayItems->isNotEmpty()) {
        $modalTembusanOrderType = 'tembusan_item';
        $modalTembusanRows = $tembusanDisplayItems->map(function ($item, $index) use ($cleanLeadingNumber) {
            $label = $cleanLeadingNumber((string) ($item['label'] ?? ''));
            $source = $item['source'] ?? null;
            $id = is_object($source) ? (int) ($source->id_tembusan_suratkeluar ?? $source->id ?? ($index + 1)) : ($index + 1);
            $karyawan = is_object($source) ? ($source->karyawan ?? null) : null;
            $jabatan = is_object($source) ? ($source->display_label ?: ($karyawan?->jabatan?->nama_jabatan ?? '')) : '';
            $nama = is_object($source) ? ($karyawan?->nama_karyawan ?? ($source->nama_penerima ?? '')) : $label;
            $rank = \App\Support\JabatanOrder::rankJabatan($jabatan !== '' ? $jabatan : $label);

            return (object) [
                'id' => $id,
                'label' => $label,
                'jabatan' => $jabatan,
                'nama' => $nama,
                'rank' => $rank,
                'is_internal' => is_object($source) || $rank < 9000,
            ];
        });
    }
@endphp

@push('styles')
    <style>
        #modalUrutanTembusanSuratKeluar .suratkeluar-urutan-table-wrap {
            display: inline-block;
            max-width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        #modalUrutanTembusanSuratKeluar .suratkeluar-urutan-tembusan-table {
            width: 100% !important;
            min-width: 0;
            table-layout: auto;
        }

        #modalUrutanTembusanSuratKeluar .table th,
        #modalUrutanTembusanSuratKeluar .table td {
            vertical-align: middle;
        }

        #modalUrutanTembusanSuratKeluar .suratkeluar-urutan-no {
            width: 56px;
            min-width: 56px;
            text-align: center;
        }

        #modalUrutanTembusanSuratKeluar .suratkeluar-urutan-tembusan {
            width: auto;
            min-width: 20ch;
        }

        #modalUrutanTembusanSuratKeluar .suratkeluar-urutan-tembusan-text {
            display: block;
            white-space: normal;
            overflow-wrap: anywhere;
            word-break: break-word;
            line-height: 1.35;
        }

        #modalUrutanTembusanSuratKeluar .suratkeluar-urutan-aksi {
            width: 92px;
            min-width: 92px;
            text-align: center;
            white-space: nowrap;
        }

        #modalUrutanTembusanSuratKeluar .suratkeluar-urutan-action-btn {
            width: 34px;
            height: 34px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            line-height: 1;
        }

        #modalUrutanTembusanSuratKeluar .suratkeluar-urutan-note {
            border: 1px solid #dbe3ec;
            border-radius: 0.45rem;
            background: #f8fafc;
            padding: 0.85rem 1rem;
            color: #495057;
            line-height: 1.55;
        }

        #modalUrutanTembusanSuratKeluar .suratkeluar-urutan-note ul {
            margin: 0.35rem 0 0;
            padding-left: 1.15rem;
        }

        @media (max-width: 575.98px) {
            #modalUrutanTembusanSuratKeluar .modal-dialog {
                margin: 0.5rem;
            }

            #modalUrutanTembusanSuratKeluar .table {
                font-size: 0.875rem;
            }

            #modalUrutanTembusanSuratKeluar .suratkeluar-urutan-no {
                width: 44px;
                min-width: 44px;
            }

            #modalUrutanTembusanSuratKeluar .suratkeluar-urutan-aksi {
                width: 84px;
                min-width: 84px;
            }
        }
    </style>
@endpush

<div class="modal fade" id="modalUrutanTembusanSuratKeluar" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <form method="POST" action="{{ route('kotakproses.suratkeluar.updateTembusanUrutan', $surat->id_surat_keluar) }}"
            onsubmit="var f = this; if(f.checkValidity()){ setTimeout(function(){ var b = f.querySelector('button[type=submit]'); if(b){ b.disabled = true; b.innerHTML = '<i class=\'fas fa-spinner fa-spin mr-1\'></i> Menyimpan...'; } }, 10); }">
            @csrf
            @method('PUT')
            <input type="hidden" name="order_type" value="{{ $modalTembusanOrderType }}">

            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-light">
                    <h5 class="modal-title font-weight-bold text-dark" id="modalUrutanTembusanSuratKeluarLabel">
                        <i class="fas fa-sort-numeric-down text-primary mr-1"></i> Ubah Urutan Tembusan Surat Keluar
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body py-3">
                    <div class="suratkeluar-urutan-table-wrap w-100">
                        <table class="table table-bordered table-striped table-sm mb-3 suratkeluar-urutan-tembusan-table w-100">
                            <thead class="thead-light">
                                <tr>
                                    <th class="suratkeluar-urutan-no">No</th>
                                    <th class="suratkeluar-urutan-tembusan">Tembusan</th>
                                    <th class="suratkeluar-urutan-aksi">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($modalTembusanRows as $row)
                                    <tr data-tembusan-id="{{ $row->id }}" data-original-index="{{ $loop->index }}" data-rank="{{ $row->rank }}">
                                        <td class="suratkeluar-urutan-no js-urutan-tembusan-no">{{ $loop->iteration }}</td>
                                        <td class="suratkeluar-urutan-tembusan">
                                            <input type="hidden" name="order_ids[]" value="{{ $row->id }}">
                                            <input type="hidden" name="order_texts[]" value="{{ $row->label }}">
                                            @if (filled($row->jabatan) && filled($row->nama) && $row->jabatan !== $row->nama)
                                                <div class="font-weight-bold suratkeluar-urutan-tembusan-text">{{ $row->jabatan }}</div>
                                                <div class="text-muted small suratkeluar-urutan-tembusan-text">{{ $row->nama }}</div>
                                            @else
                                                <div class="font-weight-bold suratkeluar-urutan-tembusan-text">{{ $row->label }}</div>
                                            @endif
                                        </td>
                                        <td class="suratkeluar-urutan-aksi js-urutan-tembusan-actions">
                                            @if ($modalTembusanRows->count() > 1)
                                                @if (!$loop->first)
                                                    <button type="button" class="btn btn-outline-primary btn-sm suratkeluar-urutan-action-btn js-urutan-tembusan-up" title="Naik satu urutan" aria-label="Naik satu urutan"><i class="fas fa-arrow-up" aria-hidden="true"></i></button>
                                                @endif
                                                @if (!$loop->last)
                                                    <button type="button" class="btn btn-outline-primary btn-sm suratkeluar-urutan-action-btn js-urutan-tembusan-down {{ !$loop->first ? 'ml-1' : '' }}" title="Turun satu urutan" aria-label="Turun satu urutan"><i class="fas fa-arrow-down" aria-hidden="true"></i></button>
                                                @endif
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center text-muted">Belum ada data tembusan surat.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="suratkeluar-urutan-note">
                        <strong>Keterangan:</strong>
                        <ul class="mb-0">
                            <li><i class="fas fa-arrow-up mr-1 text-primary" aria-hidden="true"></i> Tombol naik digunakan untuk menaikkan urutan tembusan.</li>
                            <li><i class="fas fa-arrow-down mr-1 text-primary" aria-hidden="true"></i> Tombol turun digunakan untuk menurunkan urutan tembusan.</li>
                            <li>Urutan teratas akan menjadi tembusan nomor 1 pada dokumen dan cetakan PDF.</li>
                        </ul>
                    </div>
                </div>
                <div class="modal-footer bg-light justify-content-between">
                    <button type="button" class="btn btn-secondary px-3" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary px-4 font-weight-bold" @disabled($modalTembusanRows->count() < 1)>
                        <i class="fas fa-save mr-1"></i> Simpan Urutan
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

@push('scripts')
    <script>
        $(function() {
            const $modal = $('#modalUrutanTembusanSuratKeluar');
            const $tbody = $modal.find('.suratkeluar-urutan-tembusan-table tbody');

            function rows() {
                return $tbody.find('tr[data-tembusan-id]');
            }

            function renderActions() {
                const $rows = rows();

                $rows.each(function(index) {
                    const $actionCell = $(this).find('.js-urutan-tembusan-actions');
                    const buttons = [];

                    $(this).find('.js-urutan-tembusan-no').text(index + 1);

                    if (index > 0) {
                        buttons.push('<button type="button" class="btn btn-outline-primary btn-sm suratkeluar-urutan-action-btn js-urutan-tembusan-up" title="Naik satu urutan" aria-label="Naik satu urutan"><i class="fas fa-arrow-up" aria-hidden="true"></i></button>');
                    }

                    if (index < $rows.length - 1) {
                        buttons.push('<button type="button" class="btn btn-outline-primary btn-sm suratkeluar-urutan-action-btn js-urutan-tembusan-down ml-1" title="Turun satu urutan" aria-label="Turun satu urutan"><i class="fas fa-arrow-down" aria-hidden="true"></i></button>');
                    }

                    $actionCell.html(buttons.join(''));
                });
            }

            function resetOrder() {
                const sorted = rows().get().sort(function(left, right) {
                    return Number($(left).data('original-index') || 0) - Number($(right).data('original-index') || 0);
                });
                $.each(sorted, function(idx, item) {
                    $tbody.append(item);
                });
                renderActions();
            }

            $modal.on('show.bs.modal', function() {
                resetOrder();
            });

            $modal.on('click', '.js-urutan-tembusan-up', function() {
                const $row = $(this).closest('tr');
                const $previous = $row.prev('tr[data-tembusan-id]');

                if ($previous.length) {
                    $row.insertBefore($previous);
                    renderActions();
                }
            });

            $modal.on('click', '.js-urutan-tembusan-down', function() {
                const $row = $(this).closest('tr');
                const $next = $row.next('tr[data-tembusan-id]');

                if ($next.length) {
                    $row.insertAfter($next);
                    renderActions();
                }
            });

            renderActions();
        });
    </script>
@endpush
