@csrf

@php
    $holderMap = ($activeAssignments ?? collect())
        ->groupBy('jabatan_id')
        ->map(fn ($rows) => $rows
            ->map(fn ($row) => [
                'nama' => $row->karyawan?->nama_karyawan ?? '-',
                'jenis' => $row->assignmentType?->display_name ?? '-',
                'status' => $row->status === 'aktif' ? 'Aktif' : 'Tidak Aktif',
                'mulai' => $row->mulai_at?->format('d-m-Y H:i') ?? '-',
                'selesai' => $row->selesai_at?->format('d-m-Y H:i') ?? '-',
            ])
            ->values()
            ->all());

    $documentPath = trim((string) ($assignment->document_path ?? ''));
    $documentUrl = $documentPath !== '' ? url('storage/' . ltrim($documentPath, '/')) : null;
@endphp

@push('styles')
    <style>
        .enterprise-assignment-form {
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
        }

        .enterprise-section {
            border: 1px solid #e2e8f0;
            border-radius: .45rem;
            background: #fff;
            overflow: hidden;
        }

        .enterprise-section-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 1rem;
            padding: 1rem 1.25rem;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
        }

        .enterprise-section-header h4 {
            margin: .15rem 0 0;
            font-size: 1rem;
            font-weight: 700;
            color: #1f2937;
        }

        .enterprise-section-kicker {
            display: block;
            font-size: .72rem;
            font-weight: 700;
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #0d6fae;
        }

        .enterprise-section-note {
            color: #64748b;
            font-size: .85rem;
            text-align: right;
        }

        .enterprise-section-body {
            padding: 1.25rem;
        }

        .holder-card,
        .document-panel {
            border: 1px dashed #cbd5e1;
            border-radius: .4rem;
            background: #fbfdff;
            padding: 1rem;
        }

        .holder-row {
            display: grid;
            grid-template-columns: 1.4fr 1fr .8fr .8fr .8fr;
            gap: 1rem;
            align-items: start;
        }

        .holder-row + .holder-row {
            margin-top: .75rem;
            padding-top: .75rem;
            border-top: 1px solid #e2e8f0;
        }

        .holder-label {
            display: block;
            margin-bottom: .2rem;
            color: #64748b;
            font-size: .78rem;
            font-weight: 700;
        }

        .document-panel {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
        }

        .document-title {
            font-weight: 700;
            color: #1f2937;
        }

        .document-path {
            color: #64748b;
            font-size: .85rem;
            word-break: break-all;
        }

        .document-actions {
            display: flex;
            gap: .5rem;
            flex-wrap: wrap;
            justify-content: flex-end;
        }

        .empty-state {
            color: #64748b;
            font-style: italic;
        }

        @media (max-width: 991.98px) {
            .holder-row {
                grid-template-columns: 1fr 1fr;
            }

            .document-panel,
            .enterprise-section-header {
                flex-direction: column;
                align-items: stretch;
            }

            .enterprise-section-note {
                text-align: left;
            }
        }

        @media (max-width: 575.98px) {
            .holder-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
@endpush

<div class="enterprise-assignment-form">
    <div class="enterprise-section">
        <div class="enterprise-section-header">
            <div>
                <span class="enterprise-section-kicker">Section 1</span>
                <h4>Identitas Assignment</h4>
            </div>
            <span class="enterprise-section-note">Data utama assignment jabatan</span>
        </div>

        <div class="enterprise-section-body">
            <div class="row">
                <div class="col-lg-6">
                    <div class="form-group">
                        <label for="jabatan_id">Jabatan <span class="text-danger">*</span></label>
                        <select name="jabatan_id" id="jabatan_id" class="form-control select2 @error('jabatan_id') is-invalid @enderror" required>
                            <option value="">Cari dan pilih...</option>
                            @foreach ($jabatans as $jabatan)
                                <option value="{{ $jabatan->id_jabatan }}" @selected((string) old('jabatan_id', $assignment->jabatan_id ?? '') === (string) $jabatan->id_jabatan)>
                                    {{ $jabatan->nama_jabatan }}
                                </option>
                            @endforeach
                        </select>
                        @error('jabatan_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="form-group">
                        <label for="karyawan_id">Karyawan <span class="text-danger">*</span></label>
                        @if (isset($assignment))
                            <input type="text" class="form-control" value="{{ $assignment->karyawan?->nama_karyawan ?? '-' }}" disabled>
                        @else
                            <select name="karyawan_id" id="karyawan_id" class="form-control select2 @error('karyawan_id') is-invalid @enderror" required>
                                <option value="">Cari dan pilih...</option>
                                @foreach ($karyawans as $karyawan)
                                    <option value="{{ $karyawan->id_karyawan }}" @selected((string) old('karyawan_id') === (string) $karyawan->id_karyawan)>
                                        {{ $karyawan->nama_karyawan }}
                                    </option>
                                @endforeach
                            </select>
                            @error('karyawan_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        @endif
                    </div>
                </div>

                <div class="col-lg-3 col-md-6">
                    <div class="form-group mb-lg-0">
                        <label for="assignment_type_id">Jenis Assignment <span class="text-danger">*</span></label>
                        <select name="assignment_type_id" id="assignment_type_id" class="form-control @error('assignment_type_id') is-invalid @enderror" required>
                            @foreach ($assignmentTypes as $assignmentType)
                                <option value="{{ $assignmentType->id_assignment_type }}" @selected((string) old('assignment_type_id', $assignment->assignmentType?->id_assignment_type ?? '') === (string) $assignmentType->id_assignment_type)>
                                    {{ $assignmentType->display_name }}
                                </option>
                            @endforeach
                        </select>
                        @error('assignment_type_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="col-lg-3 col-md-6">
                    <div class="form-group mb-lg-0">
                        <label for="status">Status Assignment <span class="text-danger">*</span></label>
                        <select name="status" id="status" class="form-control @error('status') is-invalid @enderror" required>
                            <option value="aktif" @selected(old('status', $assignment->status ?? 'aktif') === 'aktif')>Aktif</option>
                            <option value="tidak_aktif" @selected(old('status', $assignment->status ?? '') === 'tidak_aktif')>Tidak Aktif</option>
                        </select>
                        @error('status')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="col-lg-3 col-md-6">
                    <div class="form-group mb-md-0">
                        <label for="mulai_at">Mulai <span class="text-danger">*</span></label>
                        <input type="datetime-local" name="mulai_at" id="mulai_at" class="form-control @error('mulai_at') is-invalid @enderror" value="{{ old('mulai_at', isset($assignment) ? $assignment->mulai_at?->format('Y-m-d\TH:i') : '') }}">
                        @error('mulai_at')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="col-lg-3 col-md-6">
                    <div class="form-group mb-0">
                        <label for="selesai_at">Berakhir</label>
                        <input type="datetime-local" name="selesai_at" id="selesai_at" class="form-control @error('selesai_at') is-invalid @enderror" value="{{ old('selesai_at', isset($assignment) ? $assignment->selesai_at?->format('Y-m-d\TH:i') : '') }}">
                        @error('selesai_at')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="enterprise-section">
        <div class="enterprise-section-header">
            <div>
                <span class="enterprise-section-kicker">Section 2</span>
                <h4>Pemegang Jabatan</h4>
            </div>
            <span class="enterprise-section-note">Informasi, bukan input form</span>
        </div>

        <div class="enterprise-section-body">
            <div id="current-holder" class="holder-card">
                <div class="empty-state">Belum ada pemegang jabatan.</div>
            </div>
        </div>
    </div>

    <div class="enterprise-section">
        <div class="enterprise-section-header">
            <div>
                <span class="enterprise-section-kicker">Section 3</span>
                <h4>Arsip SK Penugasan</h4>
            </div>
            <span class="enterprise-section-note">Metadata dokumen penugasan</span>
        </div>

        <div class="enterprise-section-body">
            <div class="row">
                <div class="col-lg-4">
                    <div class="form-group">
                        <label for="nomor_sk">Nomor SK</label>
                        <input type="text" name="nomor_sk" id="nomor_sk" class="form-control @error('nomor_sk') is-invalid @enderror" value="{{ old('nomor_sk', $assignment->nomor_sk ?? '') }}">
                        @error('nomor_sk')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="form-group">
                        <label for="tanggal_sk">Tanggal SK</label>
                        <input type="date" name="tanggal_sk" id="tanggal_sk" class="form-control @error('tanggal_sk') is-invalid @enderror" value="{{ old('tanggal_sk', isset($assignment) ? $assignment->tanggal_sk?->format('Y-m-d') : '') }}">
                        @error('tanggal_sk')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="form-group">
                        <label for="document_path">Dokumen SK</label>
                        <input type="text" name="document_path" id="document_path" class="form-control @error('document_path') is-invalid @enderror" value="{{ old('document_path', $assignment->document_path ?? '') }}" placeholder="Path dokumen SK">
                        @error('document_path')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>

            <div class="document-panel">
                @if ($documentPath !== '')
                    <div>
                        <div class="document-title">{{ basename($documentPath) }}</div>
                        <div class="document-path">{{ $documentPath }}</div>
                    </div>
                    <div class="document-actions">
                        <span class="btn btn-outline-secondary btn-sm disabled">
                            <i class="fas fa-upload"></i> Upload
                        </span>
                        <a href="{{ $documentUrl }}" target="_blank" class="btn btn-outline-primary btn-sm">
                            <i class="fas fa-eye"></i> Preview
                        </a>
                        <a href="{{ $documentUrl }}" download class="btn btn-outline-success btn-sm">
                            <i class="fas fa-download"></i> Download
                        </a>
                    </div>
                @else
                    <div class="empty-state">
                        Belum ada dokumen SK. Isi path dokumen SK jika arsip sudah tersedia.
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="enterprise-section mb-0">
        <div class="enterprise-section-header">
            <div>
                <span class="enterprise-section-kicker">Section 4</span>
                <h4>Riwayat Assignment</h4>
            </div>
            <span class="enterprise-section-note">Placeholder</span>
        </div>

        <div class="enterprise-section-body">
            <div class="empty-state">
                Riwayat assignment belum tersedia pada halaman ini.
            </div>
        </div>
    </div>
</div>

@push('scripts')
    <script>
        $(function() {
            const holderMap = @json($holderMap);

            $('.select2').select2({
                width: '100%',
                placeholder: 'Cari dan pilih...'
            });

            function escapeHtml(value) {
                return $('<div>').text(value).html();
            }

            function updateHolder() {
                const jabatanId = $('#jabatan_id').val();
                const holders = holderMap[jabatanId] || [];

                if (!holders.length) {
                    $('#current-holder').html('<div class="empty-state">Belum ada pemegang jabatan.</div>');
                    return;
                }

                $('#current-holder').html(holders.map(function(holder) {
                    return `
                        <div class="holder-row">
                            <div>
                                <span class="holder-label">Nama</span>
                                <strong>${escapeHtml(holder.nama)}</strong>
                            </div>
                            <div>
                                <span class="holder-label">Jenis Assignment</span>
                                <span>${escapeHtml(holder.jenis)}</span>
                            </div>
                            <div>
                                <span class="holder-label">Status</span>
                                <span>${escapeHtml(holder.status)}</span>
                            </div>
                            <div>
                                <span class="holder-label">Mulai</span>
                                <span>${escapeHtml(holder.mulai)}</span>
                            </div>
                            <div>
                                <span class="holder-label">Selesai</span>
                                <span>${escapeHtml(holder.selesai)}</span>
                            </div>
                        </div>
                    `;
                }).join(''));
            }

            $('#jabatan_id').on('change', updateHolder);
            updateHolder();
        });
    </script>
@endpush
