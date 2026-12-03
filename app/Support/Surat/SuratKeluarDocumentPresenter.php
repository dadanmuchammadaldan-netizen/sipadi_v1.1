<?php

namespace App\Support\Surat;

use App\Models\DocumentActor;
use App\Models\DocumentRecipient;
use App\Models\SuratKeluar;

final class SuratKeluarDocumentPresenter
{
    public function __construct(
        private SuratDocumentPresenter $assignmentPresenter = new SuratDocumentPresenter()
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function present(SuratKeluar $surat): array
    {
        $isExternal = $surat->isExternalFormat();

        return [
            'source_type' => $isExternal ? DocumentSourceType::EXTERNAL : DocumentSourceType::INTERNAL,
            'source_label' => $isExternal ? 'Surat Keluar External' : 'Surat Keluar Internal',
            'profile' => DocumentDisplayProfile::INFORMATION_CONTENT_NOTES,
            'tabs' => DocumentDisplayProfile::INFORMATION_CONTENT_NOTES->tabs(),
            'fields' => [
                'nomor_surat' => $this->value($surat->nomor_surat),
                'tanggal_surat' => $surat->tanggal_surat,
                'perihal' => $this->value($surat->perihal),
                'dari' => $this->actorLabel($surat, DocumentActor::ROLE_CREATOR, 'pembuat'),
                'kepada' => $this->recipientLabels($surat, DocumentRecipient::GROUP_KEPADA),
                'tembusan' => $this->recipientLabels($surat, DocumentRecipient::GROUP_TEMBUSAN),
                'penandatangan' => $this->actorLabel($surat, DocumentActor::ROLE_SIGNER, 'penandatangan'),
                'pemeriksa' => $this->reviewerLabels($surat),
                'penandatangan_lain' => $this->actorLabel($surat, null, 'penandatanganLain'),
                'alamat_tujuan' => $isExternal ? $this->value($surat->alamat_tujuan) : null,
                'nama_tempat_tujuan' => $isExternal ? $this->value($surat->nama_tempat_tujuan) : null,
                'kota_tujuan' => $isExternal ? $this->value($surat->kota_tujuan) : null,
            ],
        ];
    }

    /**
     * @return array<int, string>
     */
    private function recipientLabels(SuratKeluar $surat, string $group): array
    {
        $rows = $surat->relationLoaded('documentRecipients')
            ? $surat->documentRecipients->where('recipient_group', $group)
            : DocumentRecipient::query()
                ->where('document_type', 'surat_keluar')
                ->where('document_id', (int) $surat->id_surat_keluar)
                ->where('recipient_group', $group)
                ->orderBy('sequence')
                ->get();

        if ($rows->isNotEmpty()) {
            return $rows
                ->map(fn (DocumentRecipient $row): ?string => $this->assignmentPresenter->assignmentDisplayLabel(
                    $row->display_label,
                    $row->assignment_snapshot,
                    $row->manual_label
                ))
                ->filter()
                ->values()
                ->all();
        }

        if ($group === DocumentRecipient::GROUP_KEPADA && $surat->relationLoaded('penerima')) {
            $penerimaLabels = $surat->penerima
                ->map(function ($row): ?string {
                    $isExternal = (string) ($row->recipient_type ?? '') === 'external'
                        || empty($row->id_karyawan);

                    if ($isExternal) {
                        $label = trim((string) ($row->manual_label ?: $row->nama_penerima ?? ''));
                        return trim(preg_replace('/^\s*(\d+[\.\)]\s*)+/', '', $label)) ?: null;
                    }

                    $assignmentLabel = method_exists($row, 'assignment')
                        ? $row->assignment?->displayJabatanLabel()
                        : null;

                    $karyawan = $row->karyawan;
                    $currentAssignment = $karyawan?->currentAssignment;
                    $isCurrentNonAktif = $currentAssignment 
                        && (stripos($currentAssignment->jabatan?->nama_jabatan ?? '', 'non aktif') !== false
                            || stripos($currentAssignment->jabatan?->nama_jabatan ?? '', 'tidak aktif') !== false);
                    
                    if (!$currentAssignment || $isCurrentNonAktif) {
                        $currentAssignment = $karyawan?->latestValidAssignment;
                    }

                    $fallbackJabatan = $assignmentLabel
                        ?? $currentAssignment?->displayJabatanLabel()
                        ?? $row->jabatan_snapshot
                        ?? $currentAssignment?->jabatan?->nama_jabatan
                        ?? $row->manual_label;

                    return trim((string) $this->assignmentPresenter->assignmentDisplayLabel(
                        null,
                        $row->assignment_snapshot,
                        $fallbackJabatan
                    )) ?: null;
                })
                ->filter()
                ->values()
                ->all();
                
            if (!empty($penerimaLabels)) {
                return $penerimaLabels;
            }
        }

        if ($group === DocumentRecipient::GROUP_TEMBUSAN && $surat->relationLoaded('tembusanSuratKeluar')) {
            $tembusanLabels = $surat->tembusanSuratKeluar
                ->sortBy(fn ($row) => [
                    optional($row->created_at)->timestamp ?? 0,
                    (int) ($row->id_tembusan_suratkeluar ?? 0),
                ])
                ->map(function ($row): ?string {
                    $isExternal = (string) ($row->recipient_type ?? '') === 'external'
                        || empty($row->id_karyawan);

                    if ($isExternal) {
                        $label = trim((string) ($row->manual_label ?: $row->nama_snapshot ?? ''));
                        return trim(preg_replace('/^\s*(\d+[\.\)]\s*)+/', '', $label)) ?: null;
                    }

                    $assignmentLabel = method_exists($row, 'assignment')
                        ? $row->assignment?->displayJabatanLabel()
                        : null;

                    $karyawan = $row->assignment?->karyawan ?? $row->karyawan;
                    $currentAssignment = $karyawan?->currentAssignment;
                    $isCurrentNonAktif = $currentAssignment 
                        && (stripos($currentAssignment->jabatan?->nama_jabatan ?? '', 'non aktif') !== false
                            || stripos($currentAssignment->jabatan?->nama_jabatan ?? '', 'tidak aktif') !== false);
                    
                    if (!$currentAssignment || $isCurrentNonAktif) {
                        $currentAssignment = $karyawan?->latestValidAssignment;
                    }

                    $fallbackJabatan = $row->jabatan_snapshot
                        ?? $assignmentLabel
                        ?? $currentAssignment?->displayJabatanLabel()
                        ?? $currentAssignment?->jabatan?->nama_jabatan
                        ?? $row->manual_label;

                    return trim((string) $this->assignmentPresenter->assignmentDisplayLabel(
                        null,
                        $row->assignment_snapshot,
                        $fallbackJabatan
                    )) ?: null;
                })
                ->filter()
                ->values()
                ->all();
                
            if (!empty($tembusanLabels)) {
                return $tembusanLabels;
            }
        }

        if ($group === DocumentRecipient::GROUP_KEPADA) {
            $fallback = trim((string) $surat->tujuan_surat);
            if ($fallback !== '') {
                $split = preg_split('/\r\n|\r|\n|(?<=[^0-9]),\s*(?=[0-9]+\.\s*)/', $fallback) ?: [$fallback];
                $cleaned = collect($split)
                    ->map(fn ($item) => trim(preg_replace('/^\s*(\d+[\.\)]\s*)+/', '', (string) $item)))
                    ->filter(fn ($item) => $item !== '')
                    ->values()
                    ->all();
                if (!empty($cleaned)) {
                    return $cleaned;
                }
            }
        }

        if ($group === DocumentRecipient::GROUP_TEMBUSAN) {
            $legacyTembusans = collect();
            if ($surat->relationLoaded('tembusanKaryawan') && $surat->tembusanKaryawan->isNotEmpty()) {
                $legacyTembusans = $surat->tembusanKaryawan->map(function ($karyawan) {
                    $currentAssignment = $karyawan->currentAssignment;
                    $isCurrentNonAktif = $currentAssignment 
                        && (stripos($currentAssignment->jabatan?->nama_jabatan ?? '', 'non aktif') !== false
                            || stripos($currentAssignment->jabatan?->nama_jabatan ?? '', 'tidak aktif') !== false);
                    
                    if (!$currentAssignment || $isCurrentNonAktif) {
                        $currentAssignment = $karyawan->latestValidAssignment;
                    }
                    return $currentAssignment?->displayJabatanLabel() ?? $karyawan->jabatan?->nama_jabatan ?? '';
                })->filter()->values();
            }

            $cleanFn = static fn ($item) => trim(preg_replace('/^\s*(\d+[\.\)]\s*)+/', '', (string) $item));

            $splitLinesFn = static function (?string $raw) use ($cleanFn): \Illuminate\Support\Collection {
                if ($raw === null || trim($raw) === '') {
                    return collect();
                }

                // Handle both literal string '\r\n' (from escaped SQL dumps) and actual CR/LF
                $normalized = str_replace(['\r\n', '\n', '\r'], "\n", $raw);
                $lines = preg_split('/\r\n|\r|\n/', $normalized) ?: [];

                return collect($lines)
                    ->map(fn ($line) => $cleanFn(trim($line)))
                    ->filter(fn ($line) => $line !== '');
            };

            $textLegacy = $splitLinesFn($surat->tembusan_internal ?: $surat->tembusan);
            if ($textLegacy->isNotEmpty()) {
                $legacyTembusans = $legacyTembusans->concat($textLegacy);
            }
            
            $textExternal = $splitLinesFn($surat->tembusan_eksternal);
            if ($textExternal->isNotEmpty()) {
                $legacyTembusans = $legacyTembusans->concat($textExternal);
            }

            if ($legacyTembusans->isNotEmpty()) {
                return $legacyTembusans->map($cleanFn)->filter()->values()->all();
            }
        }

        return [];
    }

    private function actorLabel(SuratKeluar $surat, ?string $role, string $legacyRelation): ?string
    {
        $actors = $surat->relationLoaded('documentActors')
            ? $surat->documentActors
            : DocumentActor::query()
                ->where('document_type', 'surat_keluar')
                ->where('document_id', (int) $surat->id_surat_keluar)
                ->orderBy('actor_sequence')
                ->get();

        $actor = $role !== null ? $actors->firstWhere('actor_role', $role) : null;

        if ($actor) {
            $assignmentLabel = $actor->assignment?->displayJabatanLabel();

            if ($assignmentLabel !== null && trim($assignmentLabel) !== '') {
                return $assignmentLabel;
            }

            return $this->assignmentPresenter->assignmentDisplayLabel(
                $actor->display_label,
                $actor->assignment_snapshot,
                null
            );
        }

        $legacy = $surat->getRelationValue($legacyRelation);
        $legacyPrefix = match ($legacyRelation) {
            'pembuat' => 'pembuat',
            'penandatangan' => 'penandatangan',
            'penandatanganLain' => 'penandatangan_lain',
            default => null,
        };

        if (!$legacy) {
            return null;
        }

        $suratRefDate = $surat->tanggal_surat ?? $surat->created_at;

        $timeAwareFallback = \App\Support\TimeAwareAssignmentResolver::resolveDisplayLabel(
            karyawan: $legacy,
            assignment: null,
            snapshotLabel: $legacyPrefix ? $surat->getAttribute($legacyPrefix . '_jabatan_snapshot') : null,
            legacyLabel: $legacy->jabatan?->nama_jabatan,
            referenceDate: $suratRefDate
        );

        return $this->assignmentPresenter->assignmentDisplayLabel(
            $legacyPrefix ? $surat->getAttribute($legacyPrefix . '_display_label') : null,
            $legacyPrefix ? $surat->getAttribute($legacyPrefix . '_assignment_snapshot') : null,
            $timeAwareFallback
        );
    }

    /**
     * @return array<int, string>
     */
    private function reviewerLabels(SuratKeluar $surat): array
    {
        $actors = $surat->relationLoaded('documentActors')
            ? $surat->documentActors->where('actor_role', DocumentActor::ROLE_REVIEWER)
            : collect();

        if ($actors->isNotEmpty()) {
            return $actors
                ->map(fn (DocumentActor $actor): ?string => $this->assignmentPresenter->assignmentDisplayLabel(
                    $actor->display_label,
                    $actor->assignment_snapshot,
                    null
                ))
                ->filter()
                ->values()
                ->all();
        }

        if ($surat->relationLoaded('pemeriksaRelasi')) {
            return $surat->pemeriksaRelasi
                ->sortBy('urutan')
                ->map(fn ($row): ?string => $this->assignmentPresenter->assignmentDisplayLabel(
                    $row->jabatan_snapshot,
                    $row->assignment_snapshot,
                    $row->assignment?->displayJabatanLabel()
                ))
                ->filter()
                ->values()
                ->all();
        }

        return [];
    }

    private function value(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value !== '' ? $value : null;
    }
}
