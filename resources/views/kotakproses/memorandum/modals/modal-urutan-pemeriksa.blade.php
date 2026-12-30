@php
    $urutanPemeriksaMemoRows = ($memo->relationLoaded('pemeriksaApprovals') ? $memo->pemeriksaApprovals : $memo->approval)
        ->where('role', \App\Models\MemoApproval::ROLE_PEMERIKSA)
        ->sortBy('urutan')
        ->values();

    $buildUrutanAssignmentLabel = static function ($actor, $row): string {
        $snapshot = is_array($actor?->assignment_snapshot) ? $actor->assignment_snapshot : [];
        $assignmentType = trim((string) (
            $snapshot['assignment_type_name_snapshot']
            ?? $actor?->assignment?->assignmentType?->display_name
            ?? $actor?->assignment?->assignmentType?->code
            ?? ''
        ));
        $jabatan = trim((string) (
            $snapshot['jabatan_nama_snapshot']
            ?? $actor?->assignment?->jabatan?->nama_jabatan
            ?? $row->karyawan?->jabatan?->nama_jabatan
            ?? '-'
        ));
        $normalizedAssignmentType = strtoupper(str_replace(['.', '-', '_', ' '], '', $assignmentType));

        if ($normalizedAssignmentType === 'DEFINITIF') {
            $assignmentType = '';
        }

        return trim(implode(' ', array_filter([$assignmentType, $jabatan])));
    };
@endphp

@push('styles')
    <style>
        #modalUrutanPemeriksaMemo .memo-urutan-table-wrap {
            display: block;
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        #modalUrutanPemeriksaMemo .memo-urutan-pemeriksa-table {
            width: 100% !important;
            min-width: 100%;
            table-layout: auto;
        }

        #modalUrutanPemeriksaMemo .table th,
        #modalUrutanPemeriksaMemo .table td {
            vertical-align: middle;
        }

        #modalUrutanPemeriksaMemo .memo-urutan-no {
            width: 56px;
            min-width: 56px;
            text-align: center;
        }

        #modalUrutanPemeriksaMemo .memo-urutan-pemeriksa {
            width: auto;
            min-width: 0;
            max-width: none;
        }

        #modalUrutanPemeriksaMemo .memo-urutan-pemeriksa-text {
            display: block;
            max-width: none;
            white-space: normal;
            line-height: 1.4;
        }

        #modalUrutanPemeriksaMemo .memo-urutan-aksi {
            width: 92px;
            min-width: 92px;
            text-align: center;
            white-space: nowrap;
        }

        #modalUrutanPemeriksaMemo .memo-urutan-action-btn {
            width: 34px;
            height: 34px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            line-height: 1;
        }

        #modalUrutanPemeriksaMemo .memo-urutan-note {
            border: 1px solid #dbe3ec;
            border-radius: 0.45rem;
            background: #f8fafc;
            padding: 0.85rem 1rem;
            color: #495057;
            line-height: 1.55;
        }

        #modalUrutanPemeriksaMemo .memo-urutan-note ul {
            margin: 0.35rem 0 0;
            padding-left: 1.15rem;
        }

        @media (max-width: 575.98px) {
            #modalUrutanPemeriksaMemo .modal-dialog {
                margin: 0.5rem;
            }

            #modalUrutanPemeriksaMemo .table {
                font-size: 0.875rem;
            }

            #modalUrutanPemeriksaMemo .memo-urutan-no {
                width: 44px;
                min-width: 44px;
            }

            #modalUrutanPemeriksaMemo .memo-urutan-pemeriksa {
                width: 24ch;
                min-width: 16ch;
                max-width: 24ch;
            }

            #modalUrutanPemeriksaMemo .memo-urutan-pemeriksa-text {
                max-width: 24ch;
            }

            #modalUrutanPemeriksaMemo .memo-urutan-aksi {
                width: 84px;
                min-width: 84px;
            }
        }
    </style>
@endpush

<div class="modal fade" id="modalUrutanPemeriksaMemo" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form method="POST" action="{{ route(($kpPrefix ?? 'kotakproses.memorandum.').'updatePemeriksaUrutan', $memo->id_memo) }}">
            @csrf
            @method('PUT')

            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold">Ubah Urutan Pemeriksa Memorandum</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="memo-urutan-table-wrap">
                        <table class="table table-bordered table-striped table-sm mb-3 memo-urutan-pemeriksa-table">
                            <thead class="thead-light">
                                <tr>
                                    <th class="memo-urutan-no">No</th>
                                    <th class="memo-urutan-pemeriksa">Pemeriksa</th>
                                    <th class="memo-urutan-aksi">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($urutanPemeriksaMemoRows as $row)
                                    @php
                                        $actor = $memo->documentActorForApproval($row);
                                        $assignmentId = (int) ($actor?->assignment_id ?? $row->assignment_id ?? $row->karyawan?->current_assignment_id ?? 0);
                                    @endphp
                                    <tr data-pemeriksa-assignment-id="{{ $assignmentId }}" data-original-index="{{ $loop->index }}">
                                        <td class="memo-urutan-no js-memo-urutan-pemeriksa-no">{{ $loop->iteration }}</td>
                                        <td class="memo-urutan-pemeriksa">
                                            <input type="hidden" name="pemeriksa_order_assignment_ids[]" value="{{ $assignmentId }}">
                                            <div class="font-weight-bold memo-urutan-pemeriksa-text">{{ $buildUrutanAssignmentLabel($actor, $row) }}</div>
                                            <div class="memo-urutan-pemeriksa-text">{{ $row->assignmentPersonName() }}</div>
                                        </td>
                                        <td class="memo-urutan-aksi js-memo-urutan-pemeriksa-actions"></td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center text-muted">Belum ada data pemeriksa.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="memo-urutan-note">
                        <strong>Keterangan:</strong>
                        <ul>
                            <li><i class="fas fa-arrow-up mr-1" aria-hidden="true"></i> Tombol naik digunakan untuk menaikkan urutan pemeriksa.</li>
                            <li><i class="fas fa-arrow-down mr-1" aria-hidden="true"></i> Tombol turun digunakan untuk menurunkan urutan pemeriksa.</li>
                            <li>Urutan paling atas akan memeriksa memorandum lebih dahulu.</li>
                            <li>Urutan paling bawah akan menjadi pemeriksa terakhir.</li>
                            <li>Perubahan urutan tidak mengubah daftar pemeriksa, hanya mengubah urutan proses pemeriksaan.</li>
                        </ul>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" @disabled($urutanPemeriksaMemoRows->count() < 1)>Simpan</button>
                </div>
            </div>
        </form>
    </div>
</div>

@push('scripts')
    <script>
        $(function() {
            const $modal = $('#modalUrutanPemeriksaMemo');
            const $tbody = $modal.find('.memo-urutan-pemeriksa-table tbody');

            function rows() {
                return $tbody.find('tr[data-pemeriksa-assignment-id]');
            }

            function renderActions() {
                const $rows = rows();

                $rows.each(function(index) {
                    const $actionCell = $(this).find('.js-memo-urutan-pemeriksa-actions');
                    const buttons = [];

                    $(this).find('.js-memo-urutan-pemeriksa-no').text(index + 1);

                    if (index > 0) {
                        buttons.push('<button type="button" class="btn btn-outline-primary btn-sm memo-urutan-action-btn js-memo-urutan-pemeriksa-up" title="Naik satu urutan" aria-label="Naik satu urutan"><i class="fas fa-arrow-up" aria-hidden="true"></i></button>');
                    }

                    if (index < $rows.length - 1) {
                        buttons.push('<button type="button" class="btn btn-outline-primary btn-sm memo-urutan-action-btn js-memo-urutan-pemeriksa-down ml-1" title="Turun satu urutan" aria-label="Turun satu urutan"><i class="fas fa-arrow-down" aria-hidden="true"></i></button>');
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

            $modal.on('click', '.js-memo-urutan-pemeriksa-up', function() {
                const $row = $(this).closest('tr');
                const $previous = $row.prev('tr[data-pemeriksa-assignment-id]');

                if ($previous.length) {
                    $row.insertBefore($previous);
                    renderActions();
                }
            });

            $modal.on('click', '.js-memo-urutan-pemeriksa-down', function() {
                const $row = $(this).closest('tr');
                const $next = $row.next('tr[data-pemeriksa-assignment-id]');

                if ($next.length) {
                    $row.insertAfter($next);
                    renderActions();
                }
            });

            renderActions();
        });
    </script>
@endpush
