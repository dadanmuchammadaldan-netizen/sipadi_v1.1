@php
    $attachmentItems = collect(
        is_array($lampiranItems ?? null) || ($lampiranItems ?? null) instanceof \Illuminate\Support\Collection
            ? ($lampiranItems ?? [])
            : []
    );
    $attachmentDeclaredCount = trim((string) ($lampiranJumlah ?? ''));
    $attachmentTitle = trim((string) ($lampiranJudul ?? 'Lampiran Surat')) ?: 'Lampiran Surat';
    $attachmentEditTarget = $lampiranEditTarget ?? null;
    $attachmentEditLabel = trim((string) ($lampiranEditLabel ?? 'Ubah')) ?: 'Ubah';
    $attachmentZipUrl = trim((string) ($lampiranZipUrl ?? '')) ?: null;
    $formatAttachmentBytes = static function (int $bytes): string {
        if ($bytes <= 0) {
            return '-';
        }

        $units = ['B', 'KB', 'MB', 'GB'];
        $value = (float) $bytes;
        $unitIndex = 0;

        while ($value >= 1024 && $unitIndex < count($units) - 1) {
            $value /= 1024;
            $unitIndex++;
        }

        $formatted = $unitIndex === 0
            ? (string) (int) $value
            : rtrim(rtrim(number_format($value, 1, ',', '.'), '0'), ',');

        return $formatted . ' ' . $units[$unitIndex];
    };
    $totalAttachmentBytes = $attachmentItems->sum(static fn (array $item): int => (int) ($item['size_bytes'] ?? 0));
@endphp

@once
    @push('styles')
        <style>
            .surat-lampiran-card {
                margin-top: 1rem;
                border: 1px solid #dfe5ec;
                border-radius: 0.45rem;
                background: #ffffff;
                overflow: hidden;
            }

            .surat-lampiran-card-header {
                display: flex;
                align-items: center;
                gap: 0.55rem;
                padding: 0.85rem 1rem;
                font-weight: 700;
                border-bottom: 2px solid #28a745;
                background: #ffffff;
            }

            .surat-lampiran-card-header i {
                color: #28a745;
            }

            .surat-lampiran-card-header .btn-success i {
                opacity: 1 !important;
                display: inline-block !important;
                color: #ffffff;
            }

            .surat-lampiran-card-body {
                padding: 1rem;
            }

            .surat-lampiran-meta {
                display: grid;
                gap: 0.45rem;
                margin-bottom: 0.9rem;
            }

            .surat-lampiran-meta-row {
                display: grid;
                grid-template-columns: 150px minmax(0, 1fr);
                gap: 0.5rem;
            }

            .surat-lampiran-list {
                display: grid;
                gap: 0.65rem;
                width: 100%;
            }

            .surat-lampiran-item {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 0.75rem;
                width: 100%;
                min-width: 0;
                border: 1px solid #e3e8ef;
                border-radius: 0.45rem;
                background: #ffffff;
                padding: 0.75rem 0.85rem;
            }

            .surat-lampiran-link {
                display: flex;
                align-items: center;
                gap: 0.45rem;
                flex: 1 1 auto;
                min-width: 0;
                color: #0d6efd;
                font-weight: 600;
                text-decoration: none;
                line-height: 1.25;
            }

            .surat-lampiran-link:hover,
            .surat-lampiran-link:focus {
                color: #0a58ca;
                text-decoration: underline;
            }

            .surat-lampiran-name {
                display: block;
                min-width: 0;
                overflow-wrap: anywhere;
            }

            .surat-lampiran-icon {
                width: 1.8rem;
                height: 1.8rem;
                border-radius: 0.35rem;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                color: #0d6efd;
                background: #eef6ff;
                flex: 0 0 auto;
            }

            .surat-lampiran-actions {
                display: inline-flex;
                align-items: center;
                flex: 0 0 auto;
                gap: 0.35rem;
            }

            .surat-lampiran-actions .btn-sm {
                padding: 0.18rem 0.38rem;
            }

            .surat-lampiran-empty,
            .surat-lampiran-note {
                color: #6c757d;
                margin-bottom: 0;
            }

            .surat-lampiran-note {
                margin-top: 0.75rem;
                color: #198754;
                font-size: 0.9rem;
                font-weight: 600;
            }

            @media (max-width: 575.98px) {
                .surat-lampiran-meta-row {
                    grid-template-columns: 135px minmax(0, 1fr);
                }

                .surat-lampiran-item {
                    align-items: flex-start;
                    flex-wrap: wrap;
                }

                .surat-lampiran-actions {
                    width: 100%;
                    justify-content: flex-end;
                }
            }
        </style>
    @endpush
@endonce

<div class="surat-lampiran-card">
    <div class="surat-lampiran-card-header">
        <i class="fas fa-paperclip" aria-hidden="true"></i>
        <span>{{ $attachmentTitle }}</span>
        @if ($attachmentZipUrl && $attachmentItems->count() > 3)
            <a href="{{ $attachmentZipUrl }}" class="btn btn-success btn-sm ml-auto mr-2" title="Download semua lampiran sebagai ZIP">
                <i class="fas fa-file-archive" aria-hidden="true"></i> Download ZIP
            </a>
        @endif
        @if ($attachmentEditTarget)
            <button type="button" class="btn btn-warning btn-sm" data-toggle="modal"
                data-target="{{ $attachmentEditTarget }}">
                <i class="fas fa-edit" aria-hidden="true"></i> {{ $attachmentEditLabel }}
            </button>
        @endif
    </div>
    <div class="surat-lampiran-card-body">
        <div class="surat-lampiran-meta">
            <div class="surat-lampiran-meta-row">
                <div class="font-weight-bold">Jumlah Lampiran</div>
                <div>: {{ $attachmentDeclaredCount !== '' ? $attachmentDeclaredCount : '-' }}</div>
            </div>
            <div class="surat-lampiran-meta-row">
                <div class="font-weight-bold">Jumlah File</div>
                <div>: {{ $attachmentItems->count() }} file</div>
            </div>
            <div class="surat-lampiran-meta-row">
                <div class="font-weight-bold">Total Ukuran</div>
                <div>: {{ $formatAttachmentBytes($totalAttachmentBytes) }}</div>
            </div>
        </div>

        <div class="surat-lampiran-list">
            @if ($attachmentItems->isEmpty())
                <p class="surat-lampiran-empty">Belum ada file lampiran.</p>
            @else
                @foreach ($attachmentItems as $item)
                    @php
                        $previewUrl = $item['preview_url'] ?? null;
                        $downloadUrl = array_key_exists('download_url', $item)
                            ? $item['download_url']
                            : $previewUrl;
                        $label = $item['label'] ?? 'Lampiran';
                        $extension = strtolower((string) pathinfo($label, PATHINFO_EXTENSION));
                        $iconClass = $item['icon_class'] ?? match ($extension) {
                            'pdf' => 'fas fa-file-pdf',
                            'doc', 'docx' => 'fas fa-file-word',
                            'xls', 'xlsx', 'csv' => 'fas fa-file-excel',
                            'ppt', 'pptx' => 'fas fa-file-powerpoint',
                            'jpg', 'jpeg', 'png', 'gif', 'svg', 'webp', 'bmp' => 'fas fa-file-image',
                            'zip', 'rar', '7z' => 'fas fa-file-archive',
                            default => 'fas fa-file-alt',
                        };
                    @endphp
                    <div class="surat-lampiran-item">
                        @if ($previewUrl)
                            <a href="{{ $previewUrl }}" target="_blank" rel="noopener noreferrer"
                                class="surat-lampiran-link" title="Lihat file lampiran">
                                <span class="surat-lampiran-icon">
                                    <i class="{{ $iconClass }}" aria-hidden="true"></i>
                                </span>
                                <span class="surat-lampiran-name">{{ $loop->iteration }}. {{ $label }}</span>
                            </a>
                        @else
                            <span class="surat-lampiran-link">
                                <span class="surat-lampiran-icon">
                                    <i class="{{ $iconClass }}" aria-hidden="true"></i>
                                </span>
                                <span class="surat-lampiran-name">{{ $loop->iteration }}. {{ $label }}</span>
                            </span>
                        @endif

                        <div class="surat-lampiran-actions">
                            @if ((int) ($item['size_bytes'] ?? 0) > 0)
                                <span class="text-muted small mr-2">
                                    {{ $formatAttachmentBytes((int) $item['size_bytes']) }}
                                </span>
                            @endif
                            @if ($previewUrl)
                                <a href="{{ $previewUrl }}" target="_blank" rel="noopener noreferrer"
                                    class="btn btn-outline-primary btn-sm" title="Buka dokumen">
                                    <i class="fas fa-file-alt" aria-hidden="true"></i>
                                </a>
                            @endif
                            @if ($downloadUrl)
                                <a href="{{ $downloadUrl }}" class="btn btn-outline-secondary btn-sm"
                                    title="Download file">
                                    <i class="fas fa-download" aria-hidden="true"></i>
                                </a>
                            @endif
                            @if (! empty($item['delete_url']))
                                <form action="{{ $item['delete_url'] }}" method="POST"
                                    class="d-inline {{ $item['delete_form_class'] ?? '' }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm" title="Hapus file">
                                        <i class="fas fa-trash" aria-hidden="true"></i>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            @endif
        </div>

        <div class="surat-lampiran-note">
            <i class="fas fa-info-circle mr-1" aria-hidden="true"></i>
            Lampiran hanya dapat dilihat oleh pihak yang berwenang.
        </div>
    </div>
</div>
