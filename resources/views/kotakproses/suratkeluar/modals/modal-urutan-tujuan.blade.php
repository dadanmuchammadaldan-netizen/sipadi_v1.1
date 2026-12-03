@php
    $modalTujuanItems = collect();
    $modalOrderType = 'text';

    if ($usesCanonicalKepada && $canonicalKepadaList->isNotEmpty()) {
        $modalOrderType = 'document_recipient';
        $modalTujuanItems = $canonicalKepadaList->map(function ($docRec, $index) use ($formatTujuanPenerima, $cleanLeadingNumber) {
            $formatted = $cleanLeadingNumber($formatTujuanPenerima($docRec));
            $karyawan = $docRec->assignment?->karyawan;
            $jabatan = $docRec->display_label ?: ($docRec->assignment?->displayJabatanLabel() ?: ($karyawan?->jabatan?->nama_jabatan ?? ''));
            $nama = $karyawan?->nama_karyawan ?? ($docRec->manual_label ?? $formatted);
            $rank = \App\Support\JabatanOrder::rankJabatan($jabatan !== '' ? $jabatan : $formatted);

            return (object) [
                'id' => (int) $docRec->id,
                'label' => $formatted,
                'jabatan' => $jabatan,
                'nama' => $nama,
                'rank' => $rank,
            ];
        });
    } elseif ($legacyTujuanList->isNotEmpty()) {
        $modalOrderType = 'penerima';
        $modalTujuanItems = $legacyTujuanList->map(function ($penerima, $index) use ($formatTujuanPenerima, $cleanLeadingNumber) {
            $formatted = $cleanLeadingNumber($formatTujuanPenerima($penerima));
            $karyawan = $penerima->karyawan ?? null;
            $jabatan = $penerima->display_label ?: ($karyawan?->jabatan?->nama_jabatan ?? '');
            $nama = $karyawan?->nama_karyawan ?? ($penerima->nama_penerima ?? $formatted);
            $rank = \App\Support\JabatanOrder::rankJabatan($jabatan !== '' ? $jabatan : $formatted);

            return (object) [
                'id' => (int) $penerima->id,
                'label' => $formatted,
                'jabatan' => $jabatan,
                'nama' => $nama,
                'rank' => $rank,
            ];
        });
    } else {
        $sourceItems = $isExternal ? $tujuanEksternalItems : $tujuanInternalItems;
        $modalOrderType = 'text';
        $modalTujuanItems = $sourceItems->map(function ($text, $index) use ($cleanLeadingNumber) {
            $cleanText = $cleanLeadingNumber((string) $text);
            $rank = \App\Support\JabatanOrder::rankJabatan($cleanText);

            return (object) [
                'id' => $index + 1,
                'label' => $cleanText,
                'jabatan' => '',
                'nama' => $cleanText,
                'rank' => $rank,
            ];
        });
    }
@endphp

@push('styles')
    <style>
        #modalUrutanTujuanSuratKeluar .suratkeluar-urutan-table-wrap {
            display: inline-block;
            max-width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        #modalUrutanTujuanSuratKeluar .suratkeluar-urutan-tujuan-table {
            width: 100% !important;
            min-width: 0;
            table-layout: auto;
        }

        #modalUrutanTujuanSuratKeluar .table th,
        #modalUrutanTujuanSuratKeluar .table td {
            vertical-align: middle;
        }

        #modalUrutanTujuanSuratKeluar .suratkeluar-urutan-no {
            width: 56px;
            min-width: 56px;
            text-align: center;
        }

        #modalUrutanTujuanSuratKeluar .suratkeluar-urutan-tujuan {
            width: auto;
            min-width: 20ch;
        }

        #modalUrutanTujuanSuratKeluar .suratkeluar-urutan-tujuan-text {
            display: block;
            white-space: normal;
            overflow-wrap: anywhere;
            word-break: break-word;
            line-height: 1.35;
        }

        #modalUrutanTujuanSuratKeluar .suratkeluar-urutan-aksi {
            width: 92px;
            min-width: 92px;
            text-align: center;
            white-space: nowrap;
        }

        #modalUrutanTujuanSuratKeluar .suratkeluar-urutan-action-btn {
            width: 34px;
            height: 34px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            line-height: 1;
        }

        #modalUrutanTujuanSuratKeluar .suratkeluar-urutan-note {
            border: 1px solid #dbe3ec;
            border-radius: 0.45rem;
            background: #f8fafc;
            padding: 0.85rem 1rem;
            color: #495057;
            line-height: 1.55;
        }

        #modalUrutanTujuanSuratKeluar .suratkeluar-urutan-note ul {
            margin: 0.35rem 0 0;
            padding-left: 1.15rem;
        }

        @media (max-width: 575.98px) {
            #modalUrutanTujuanSuratKeluar .modal-dialog {
                margin: 0.5rem;
            }

            #modalUrutanTujuanSuratKeluar .table {
                font-size: 0.875rem;
            }

            #modalUrutanTujuanSuratKeluar .suratkeluar-urutan-no {
                width: 44px;
                min-width: 44px;
            }

            #modalUrutanTujuanSuratKeluar .suratkeluar-urutan-aksi {
                width: 84px;
                min-width: 84px;
            }
        }
    </style>
@endpush

<div class="modal fade" id="modalUrutanTujuanSuratKeluar" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <form method="POST" action="{{ route('kotakproses.suratkeluar.updateTujuanUrutan', $surat->id_surat_keluar) }}"
            onsubmit="var f = this; if(f.checkValidity()){ setTimeout(function(){ var b = f.querySelector('button[type=submit]'); if(b){ b.disabled = true; b.innerHTML = '<i class=\'fas fa-spinner fa-spin mr-1\'></i> Menyimpan...'; } }, 10); }">
            @csrf
            @method('PUT')
            <input type="hidden" name="order_type" value="{{ $modalOrderType }}">

            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-light">
                    <h5 class="modal-title font-weight-bold text-dark" id="modalUrutanTujuanSuratKeluarLabel">
                        <i class="fas fa-sort-numeric-down text-primary mr-1"></i> Ubah Urutan Tujuan Surat Keluar
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body py-3">
                    <div class="suratkeluar-urutan-table-wrap w-100">
                        <table class="table table-bordered table-striped table-sm mb-3 suratkeluar-urutan-tujuan-table w-100">
                            <thead class="thead-light">
                                <tr>
                                    <th class="suratkeluar-urutan-no">No</th>
                                    <th class="suratkeluar-urutan-tujuan">Tujuan Surat</th>
                                    <th class="suratkeluar-urutan-aksi">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($modalTujuanItems as $row)
                                    <tr data-tujuan-id="{{ $row->id }}" data-original-index="{{ $loop->index }}" data-rank="{{ $row->rank }}">
                                        <td class="suratkeluar-urutan-no js-urutan-tujuan-no">{{ $loop->iteration }}</td>
                                        <td class="suratkeluar-urutan-tujuan">
                                            <input type="hidden" name="order_ids[]" value="{{ $row->id }}">
                                            <input type="hidden" name="order_texts[]" value="{{ $row->label }}">
                                            @if ($isInternal && filled($row->jabatan) && filled($row->nama) && $row->jabatan !== $row->nama)
                                                <div class="font-weight-bold suratkeluar-urutan-tujuan-text">{{ $row->jabatan }}</div>
                                                <div class="text-muted small suratkeluar-urutan-tujuan-text">{{ $row->nama }}</div>
                                            @else
                                                <div class="font-weight-bold suratkeluar-urutan-tujuan-text">{{ $row->label }}</div>
                                            @endif
                                        </td>
                                        <td class="suratkeluar-urutan-aksi js-urutan-tujuan-actions">
                                            @if ($modalTujuanItems->count() > 1)
                                                @if (!$loop->first)
                                                    <button type="button" class="btn btn-outline-primary btn-sm suratkeluar-urutan-action-btn js-urutan-tujuan-up" title="Naik satu urutan" aria-label="Naik satu urutan"><i class="fas fa-arrow-up" aria-hidden="true"></i></button>
                                                @endif
                                                @if (!$loop->last)
                                                    <button type="button" class="btn btn-outline-primary btn-sm suratkeluar-urutan-action-btn js-urutan-tujuan-down {{ !$loop->first ? 'ml-1' : '' }}" title="Turun satu urutan" aria-label="Turun satu urutan"><i class="fas fa-arrow-down" aria-hidden="true"></i></button>
                                                @endif
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center text-muted">Belum ada data tujuan surat.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="suratkeluar-urutan-note">
                        <strong>Keterangan:</strong>
                        <ul class="mb-0">
                            <li><i class="fas fa-arrow-up mr-1 text-primary" aria-hidden="true"></i> Tombol naik digunakan untuk menaikkan urutan tujuan surat.</li>
                            <li><i class="fas fa-arrow-down mr-1 text-primary" aria-hidden="true"></i> Tombol turun digunakan untuk menurunkan urutan tujuan surat.</li>
                            <li>Urutan teratas akan menjadi penerima nomor 1 pada dokumen dan cetakan PDF.</li>
                        </ul>
                    </div>
                </div>
                <div class="modal-footer bg-light justify-content-between">
                    <button type="button" class="btn btn-secondary px-3" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary px-4 font-weight-bold" @disabled($modalTujuanItems->count() < 1)>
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
            const $modal = $('#modalUrutanTujuanSuratKeluar');
            const $tbody = $modal.find('.suratkeluar-urutan-tujuan-table tbody');

            function rows() {
                return $tbody.find('tr[data-tujuan-id]');
            }

            function renderActions() {
                const $rows = rows();

                $rows.each(function(index) {
                    const $actionCell = $(this).find('.js-urutan-tujuan-actions');
                    const buttons = [];

                    $(this).find('.js-urutan-tujuan-no').text(index + 1);

                    if (index > 0) {
                        buttons.push('<button type="button" class="btn btn-outline-primary btn-sm suratkeluar-urutan-action-btn js-urutan-tujuan-up" title="Naik satu urutan" aria-label="Naik satu urutan"><i class="fas fa-arrow-up" aria-hidden="true"></i></button>');
                    }

                    if (index < $rows.length - 1) {
                        buttons.push('<button type="button" class="btn btn-outline-primary btn-sm suratkeluar-urutan-action-btn js-urutan-tujuan-down ml-1" title="Turun satu urutan" aria-label="Turun satu urutan"><i class="fas fa-arrow-down" aria-hidden="true"></i></button>');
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

            $modal.on('click', '.js-urutan-tujuan-up', function() {
                const $row = $(this).closest('tr');
                const $previous = $row.prev('tr[data-tujuan-id]');

                if ($previous.length) {
                    $row.insertBefore($previous);
                    renderActions();
                }
            });

            $modal.on('click', '.js-urutan-tujuan-down', function() {
                const $row = $(this).closest('tr');
                const $next = $row.next('tr[data-tujuan-id]');

                if ($next.length) {
                    $row.insertAfter($next);
                    renderActions();
                }
            });

            renderActions();
        });
    </script>
@endpush
