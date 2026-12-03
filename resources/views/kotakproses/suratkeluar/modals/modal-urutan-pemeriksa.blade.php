@php
    $urutanPemeriksaRows = collect($surat->pemeriksaRelasi ?? [])
        ->sortBy('urutan')
        ->values();
@endphp

@push('styles')
    <style>
        #modalUrutanPemeriksaSuratKeluar .suratkeluar-urutan-table-wrap {
            display: inline-block;
            max-width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        #modalUrutanPemeriksaSuratKeluar .suratkeluar-urutan-pemeriksa-table {
            width: auto !important;
            min-width: 0;
            max-width: 100%;
            table-layout: auto;
        }

        #modalUrutanPemeriksaSuratKeluar .table th,
        #modalUrutanPemeriksaSuratKeluar .table td {
            vertical-align: middle;
        }

        #modalUrutanPemeriksaSuratKeluar .suratkeluar-urutan-no {
            width: 56px;
            min-width: 56px;
            text-align: center;
        }

        #modalUrutanPemeriksaSuratKeluar .suratkeluar-urutan-pemeriksa {
            width: 35ch;
            min-width: 18ch;
            max-width: 35ch;
        }

        #modalUrutanPemeriksaSuratKeluar .suratkeluar-urutan-pemeriksa-text {
            display: block;
            max-width: 35ch;
            white-space: normal;
            overflow-wrap: anywhere;
            word-break: break-word;
            line-height: 1.35;
        }

        #modalUrutanPemeriksaSuratKeluar .suratkeluar-urutan-aksi {
            width: 92px;
            min-width: 92px;
            text-align: center;
            white-space: nowrap;
        }

        #modalUrutanPemeriksaSuratKeluar .suratkeluar-urutan-action-btn {
            width: 34px;
            height: 34px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            line-height: 1;
        }

        #modalUrutanPemeriksaSuratKeluar .suratkeluar-urutan-note {
            border: 1px solid #dbe3ec;
            border-radius: 0.45rem;
            background: #f8fafc;
            padding: 0.85rem 1rem;
            color: #495057;
            line-height: 1.55;
        }

        #modalUrutanPemeriksaSuratKeluar .suratkeluar-urutan-note ul {
            margin: 0.35rem 0 0;
            padding-left: 1.15rem;
        }

        @media (max-width: 575.98px) {
            #modalUrutanPemeriksaSuratKeluar .modal-dialog {
                margin: 0.5rem;
            }

            #modalUrutanPemeriksaSuratKeluar .table {
                font-size: 0.875rem;
            }

            #modalUrutanPemeriksaSuratKeluar .suratkeluar-urutan-no {
                width: 44px;
                min-width: 44px;
            }

            #modalUrutanPemeriksaSuratKeluar .suratkeluar-urutan-pemeriksa {
                width: 24ch;
                min-width: 16ch;
                max-width: 24ch;
            }

            #modalUrutanPemeriksaSuratKeluar .suratkeluar-urutan-pemeriksa-text {
                max-width: 24ch;
            }

            #modalUrutanPemeriksaSuratKeluar .suratkeluar-urutan-aksi {
                width: 84px;
                min-width: 84px;
            }
        }
    </style>
@endpush

<div class="modal fade" id="modalUrutanPemeriksaSuratKeluar" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <form method="POST" action="{{ route('kotakproses.suratkeluar.updatePemeriksaUrutan', $surat->id_surat_keluar) }}"
            onsubmit="var f = this; if(f.checkValidity()){ setTimeout(function(){ var b = f.querySelector('button[type=submit]'); if(b){ b.disabled = true; b.innerHTML = '<i class=\'fas fa-spinner fa-spin mr-1\'></i> Menyimpan...'; } }, 10); }">
            @csrf
            @method('PUT')

            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-light">
                    <h5 class="modal-title font-weight-bold text-dark" id="modalUrutanPemeriksaSuratKeluarLabel">
                        <i class="fas fa-sort-numeric-down text-primary mr-1"></i> Ubah Urutan Pemeriksa Surat Keluar
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body py-3">
                    <div class="suratkeluar-urutan-table-wrap w-100">
                        <table class="table table-bordered table-striped table-sm mb-3 suratkeluar-urutan-pemeriksa-table w-100">
                            <thead class="thead-light">
                                <tr>
                                    <th class="suratkeluar-urutan-no">No</th>
                                    <th class="suratkeluar-urutan-pemeriksa">Pemeriksa</th>
                                    <th class="suratkeluar-urutan-aksi">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($urutanPemeriksaRows as $row)
                                    <tr data-pemeriksa-id="{{ (int) $row->karyawan_id }}" data-original-index="{{ $loop->index }}">
                                        <td class="suratkeluar-urutan-no js-urutan-pemeriksa-no">{{ $loop->iteration }}</td>
                                        <td class="suratkeluar-urutan-pemeriksa">
                                            <input type="hidden" name="pemeriksa_order_ids[]" value="{{ (int) $row->karyawan_id }}">
                                            <div class="font-weight-bold suratkeluar-urutan-pemeriksa-text">{{ $row->karyawan?->jabatan?->nama_jabatan ?? '-' }}</div>
                                            <div class="suratkeluar-urutan-pemeriksa-text">{{ $row->karyawan?->nama_karyawan ?? '-' }}</div>
                                        </td>
                                        <td class="suratkeluar-urutan-aksi js-urutan-pemeriksa-actions"></td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center text-muted">Belum ada data pemeriksa.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="suratkeluar-urutan-note">
                        <strong>Keterangan:</strong>
                        <ul class="mb-0">
                            <li><i class="fas fa-arrow-up mr-1 text-primary" aria-hidden="true"></i> Tombol naik digunakan untuk menaikkan urutan pemeriksa.</li>
                            <li><i class="fas fa-arrow-down mr-1 text-primary" aria-hidden="true"></i> Tombol turun digunakan untuk menurunkan urutan pemeriksa.</li>
                            <li>Urutan paling atas akan memeriksa dokumen lebih dahulu.</li>
                            <li>Urutan paling bawah akan menjadi pemeriksa terakhir.</li>
                        </ul>
                    </div>
                </div>
                <div class="modal-footer bg-light justify-content-between">
                    <button type="button" class="btn btn-secondary px-3" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary px-4 font-weight-bold" @disabled($urutanPemeriksaRows->count() < 1)>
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
            const $modal = $('#modalUrutanPemeriksaSuratKeluar');
            const $tbody = $modal.find('.suratkeluar-urutan-pemeriksa-table tbody');

            function rows() {
                return $tbody.find('tr[data-pemeriksa-id]');
            }

            function renderActions() {
                const $rows = rows();

                $rows.each(function(index) {
                    const $actionCell = $(this).find('.js-urutan-pemeriksa-actions');
                    const buttons = [];

                    $(this).find('.js-urutan-pemeriksa-no').text(index + 1);

                    if (index > 0) {
                        buttons.push('<button type="button" class="btn btn-outline-primary btn-sm suratkeluar-urutan-action-btn js-urutan-pemeriksa-up" title="Naik satu urutan" aria-label="Naik satu urutan"><i class="fas fa-arrow-up" aria-hidden="true"></i></button>');
                    }

                    if (index < $rows.length - 1) {
                        buttons.push('<button type="button" class="btn btn-outline-primary btn-sm suratkeluar-urutan-action-btn js-urutan-pemeriksa-down ml-1" title="Turun satu urutan" aria-label="Turun satu urutan"><i class="fas fa-arrow-down" aria-hidden="true"></i></button>');
                    }

                    $actionCell.html(buttons.join(''));
                });
            }

            function resetOrder() {
                rows()
                    .sort(function(left, right) {
                        return Number(left.dataset.originalIndex || 0) - Number(right.dataset.originalIndex || 0);
                    })
                    .appendTo($tbody);
                renderActions();
            }

            $modal.on('show.bs.modal', resetOrder);

            $modal.on('click', '.js-urutan-pemeriksa-up', function() {
                const $row = $(this).closest('tr');
                const $previous = $row.prev('tr[data-pemeriksa-id]');

                if ($previous.length) {
                    $row.insertBefore($previous);
                    renderActions();
                }
            });

            $modal.on('click', '.js-urutan-pemeriksa-down', function() {
                const $row = $(this).closest('tr');
                const $next = $row.next('tr[data-pemeriksa-id]');

                if ($next.length) {
                    $row.insertAfter($next);
                    renderActions();
                }
            });

            renderActions();
        });
    </script>
@endpush