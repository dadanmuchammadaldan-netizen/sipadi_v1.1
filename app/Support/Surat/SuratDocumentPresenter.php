<?php

namespace App\Support\Surat;

use App\Models\DocumentRecipient;
use App\Models\SuratMasuk;
use Illuminate\Support\Arr;

final class SuratDocumentPresenter
{
    public function forSuratMasuk(SuratMasuk $surat): array
    {
        $source = $this->sourceType($surat);
        $profile = $source === DocumentSourceType::INTERNAL
            ? DocumentDisplayProfile::INFORMATION_CONTENT_NOTES
            : DocumentDisplayProfile::INFORMATION_ONLY;

        return [
            'source_type' => $source,
            'source_label' => $this->sourceLabel($surat, $source),
            'profile' => $profile,
            'tabs' => $profile->tabs(),
            'fields' => $this->fields($surat, $source),
        ];
    }

    private function sourceLabel(SuratMasuk $surat, DocumentSourceType $source): string
    {
        if ((string) ($surat->asal ?? '') === SuratMasuk::ASAL_SURAT_TUGAS
            || filled($surat->surat_tugas_id)) {
            return 'Surat Tugas';
        }

        if ($source === DocumentSourceType::INTERNAL
            && $surat->relationLoaded('suratKeluar')
            && $surat->suratKeluar?->isExternalFormat()) {
            return 'Surat Keluar External';
        }

        return $source === DocumentSourceType::INTERNAL
            ? 'Surat Keluar Internal'
            : 'Surat Masuk External';
    }

    public function sourceType(SuratMasuk $surat): DocumentSourceType
    {
        return ((string) ($surat->asal ?? '') === SuratMasuk::ASAL_SURAT_KELUAR
            || (string) ($surat->asal ?? '') === SuratMasuk::ASAL_SURAT_TUGAS
            || filled($surat->surat_tugas_id)
            || filled($surat->surat_keluar_id))
            ? DocumentSourceType::INTERNAL
            : DocumentSourceType::EXTERNAL;
    }

    /**
     * @return array<string, mixed>
     */
    private function fields(SuratMasuk $surat, DocumentSourceType $source): array
    {
        if ($source === DocumentSourceType::INTERNAL
            && (string) ($surat->asal ?? '') === SuratMasuk::ASAL_SURAT_TUGAS
            && $surat->relationLoaded('suratTugas')
            && $surat->suratTugas) {
            $suratTugas = $surat->suratTugas;
            $pengirim = $this->assignmentDisplayLabel(
                $suratTugas->penandatanganAssignment?->displayJabatanLabel(),
                null,
                $suratTugas->penandatangan?->jabatan?->nama_jabatan
                    ?? $surat->pengirim_display_label
                    ?? $surat->pengirim
            );

            return [
                'nomor_agenda' => $this->value($surat->nomor_agenda),
                'nomor_surat' => $this->value($suratTugas->nomor_surat ?? $surat->nomor_surat),
                'perihal' => $this->value($suratTugas->perihal ?? $surat->perihal),
                'tanggal_surat' => $this->value($suratTugas->tanggal_surat ?? $surat->tanggal_surat),
                'tanggal_diterima' => $this->value($surat->tanggal_diterima),
                'dari' => $pengirim,
                'kepada' => $suratTugas->personil
                    ->sortBy('id')
                    ->map(fn ($personil): ?string => $personil->assignment?->displayJabatanLabel()
                        ?? $personil->karyawan?->currentValidAssignment?->displayJabatanLabel()
                        ?? $personil->karyawan?->jabatan?->alias_jabatan
                        ?? $personil->karyawan?->jabatan?->nama_jabatan)
                    ->filter()
                    ->values()
                    ->all(),
                'tembusan' => $this->splitLabels($suratTugas->tembusan),
                'penandatangan' => $pengirim,
                'sekretaris' => null,
            ];
        }

        $rawPengirim = $surat->pengirim;
        if ($rawPengirim && str_contains($rawPengirim, ' - ')) {
            $rawPengirim = trim(explode(' - ', $rawPengirim)[0]);
        }

        $dari = $this->assignmentDisplayLabel(
            $surat->pengirim_display_label,
            $surat->pengirim_assignment_snapshot,
            $source === DocumentSourceType::EXTERNAL
                ? $rawPengirim
                : ($surat->pengirim_jabatan_snapshot
                    ?: ($surat->suratKeluar?->penandatangan?->currentValidAssignment?->displayJabatanLabel()
                        ?: ($surat->suratKeluar?->penandatangan?->jabatan?->nama_jabatan
                            ?: ($surat->suratKeluar?->pembuat?->currentValidAssignment?->displayJabatanLabel()
                                ?: ($surat->suratKeluar?->pembuat?->jabatan?->nama_jabatan
                                    ?: $rawPengirim))))),
        );

        if ($source === DocumentSourceType::INTERNAL && $dari === null) {
            $dari = $surat->suratKeluar?->penandatangan?->currentValidAssignment?->displayJabatanLabel()
                ?? $surat->suratKeluar?->penandatangan?->jabatan?->nama_jabatan
                ?? $surat->suratKeluar?->pembuat?->currentValidAssignment?->displayJabatanLabel()
                ?? $surat->suratKeluar?->pembuat?->jabatan?->nama_jabatan
                ?? $rawPengirim;
        }

        $fields = [
            'nomor_agenda' => $this->value($surat->nomor_agenda),
            'nomor_surat' => $this->value($surat->nomor_surat),
            'perihal' => $this->value($surat->perihal),
            'tanggal_surat' => $this->value($surat->tanggal_surat),
            'tanggal_diterima' => $this->value($surat->tanggal_diterima),
            'dari' => $dari,
            'kepada' => $this->kepadaLabels($surat, $source),
            'tembusan' => $this->tembusanLabels($surat, $source),
            'penandatangan' => $source === DocumentSourceType::INTERNAL ? $dari : null,
            'sekretaris' => $this->sekretarisLabel($surat),
        ];

        if ($source === DocumentSourceType::EXTERNAL) {
            $fields['tanggal_tertera_dalam_surat'] = $this->value(
                $this->attribute($surat, 'tanggal_tertera_dalam_surat')
                    ?? $this->attribute($surat, 'tanggal_surat')
            );
        }

        if ($source === DocumentSourceType::INTERNAL
            && $surat->relationLoaded('suratKeluar')
            && $surat->suratKeluar?->isExternalFormat()) {
            $fields['alamat_tujuan'] = $this->value($surat->suratKeluar->alamat_tujuan);
            $fields['nama_tempat_tujuan'] = $this->value($surat->suratKeluar->nama_tempat_tujuan);
            $fields['kota_tujuan'] = $this->value($surat->suratKeluar->kota_tujuan);
        }

        return $fields;
    }

    /**
     * @return array<int, string>
     */
    private function kepadaLabels(SuratMasuk $surat, DocumentSourceType $source): array
    {
        if ($source === DocumentSourceType::INTERNAL && filled($surat->surat_keluar_id)) {
            $canonicalRecipients = DocumentRecipient::query()
                ->where('document_type', 'surat_keluar')
                ->where('document_id', (int) $surat->surat_keluar_id)
                ->where('recipient_group', DocumentRecipient::GROUP_KEPADA)
                ->orderBy('sequence')
                ->get();

            if ($canonicalRecipients->isNotEmpty()) {
                return $canonicalRecipients
                    ->map(fn ($recipient): string => trim((string) $this->assignmentDisplayLabel(
                        $recipient->display_label,
                        $recipient->assignment_snapshot,
                        $recipient->manual_label
                    )))
                    ->filter()
                    ->values()
                    ->all();
            }
        }

        if (
            $source === DocumentSourceType::INTERNAL
            && $surat->relationLoaded('suratKeluar')
            && $surat->suratKeluar?->relationLoaded('penerima')
        ) {
            return $surat->suratKeluar->penerima
                ->sortBy('id')
                ->map(function ($recipient): string {
                    $isExternal = (string) ($recipient->recipient_type ?? '') === 'external'
                        || empty($recipient->id_karyawan);

                    if ($isExternal) {
                        return trim((string) ($recipient->manual_label ?: $recipient->nama_penerima));
                    }

                    $assignmentLabel = method_exists($recipient, 'assignment')
                        ? $recipient->assignment?->displayJabatanLabel()
                        : null;

                    $fallbackJabatan = $assignmentLabel
                        ?? $recipient->karyawan?->currentValidAssignment?->displayJabatanLabel()
                        ?? $recipient->jabatan_snapshot
                        ?? $recipient->karyawan?->jabatan?->nama_jabatan
                        ?? $recipient->karyawan?->nama_karyawan
                        ?? $recipient->manual_label;

                    return trim((string) $this->assignmentDisplayLabel(
                        $recipient->display_label,
                        $recipient->assignment_snapshot,
                        $fallbackJabatan
                    ));
                })
                ->filter()
                ->values()
                ->all();
        }

        $tujuanAssignmentLabel = method_exists($surat, 'tujuanAssignment')
            ? $surat->tujuanAssignment?->displayJabatanLabel()
            : null;

        $label = $this->assignmentDisplayLabel(
            $surat->tujuan_display_label,
            $surat->tujuan_assignment_snapshot,
            $surat->tujuan_jabatan_snapshot
                ?: ($tujuanAssignmentLabel
                    ?? $surat->tujuan?->currentValidAssignment?->displayJabatanLabel()
                    ?? $surat->tujuan?->jabatan?->nama_jabatan
                    ?? $surat->tujuan?->nama_karyawan),
        );

        return $label !== null ? [$label] : [];
    }

    private function sekretarisLabel(SuratMasuk $surat): ?string
    {
        if (! $surat->relationLoaded('ccSuratMasuk')) {
            return null;
        }

        $secretary = $surat->ccSuratMasuk->first();

        return $secretary
            ? $this->assignmentDisplayLabel(
                $secretary->getAttribute('display_label'),
                $secretary->assignment_snapshot,
                $secretary->jabatan_snapshot
            )
            : null;
    }

    public function assignmentDisplayLabel(mixed $displayLabel, mixed $snapshot, mixed $fallback): ?string
    {
        $fallbackStr = trim((string) $fallback);
        if ($fallbackStr !== '') {
            return $fallbackStr;
        }

        $snapshotLabel = $this->snapshotAssignmentLabel($snapshot);
        if ($snapshotLabel !== null) {
            return $snapshotLabel;
        }

        $label = trim((string) $displayLabel);
        return $label !== '' ? $label : null;
    }

    private function snapshotAssignmentLabel(mixed $snapshot): ?string
    {
        if (! is_array($snapshot)) {
            return null;
        }

        $jabatan = trim((string) (
            Arr::get($snapshot, 'jabatan_nama_snapshot')
            ?: Arr::get($snapshot, 'jabatan_alias_snapshot')
            ?: Arr::get($snapshot, 'jabatan_snapshot')
            ?: ''
        ));

        if ($jabatan === '') {
            return null;
        }

        $typeCode = strtoupper(trim((string) Arr::get($snapshot, 'assignment_type_code_snapshot')));
        $typeLabel = trim((string) (
            Arr::get($snapshot, 'assignment_type_name_snapshot')
            ?: Arr::get($snapshot, 'assignment_type_label')
            ?: ''
        ));
        $hiddenTypeCodes = ['DEFINITIF', 'NONAKTIF', 'NON AKTIF', 'TIDAK_AKTIF', 'TIDAK AKTIF'];
        $normalizedJabatan = strtoupper(str_replace(['.', '-', ' '], '', $jabatan));
        $normalizedTypeLabel = strtoupper(str_replace(['.', '-', ' '], '', $typeLabel));

        if (
            $typeLabel !== ''
            && ! in_array($typeCode, $hiddenTypeCodes, true)
            && ! str_starts_with($normalizedJabatan, $normalizedTypeLabel)
        ) {
            return trim($typeLabel . ' ' . $jabatan);
        }

        return $jabatan;
    }

    private function tembusanLabels(SuratMasuk $surat, DocumentSourceType $source): array
    {
        if ($source === DocumentSourceType::INTERNAL && filled($surat->surat_keluar_id)) {
            $canonicalRecipients = DocumentRecipient::query()
                ->where('document_type', 'surat_keluar')
                ->where('document_id', (int) $surat->surat_keluar_id)
                ->where('recipient_group', DocumentRecipient::GROUP_TEMBUSAN)
                ->orderBy('sequence')
                ->get();

            if ($canonicalRecipients->isNotEmpty()) {
                return $canonicalRecipients
                    ->map(function ($recipient): string {
                        $fallbackJabatan = $recipient->manual_label
                            ?: ($recipient->jabatan_snapshot
                                ?: $recipient->assignment?->karyawan?->currentValidAssignment?->displayJabatanLabel()
                                ?: $recipient->assignment?->karyawan?->jabatan?->nama_jabatan);
                        
                        return trim((string) $this->assignmentDisplayLabel(
                            $recipient->display_label,
                            $recipient->assignment_snapshot,
                            $fallbackJabatan
                        ));
                    })
                    ->filter()
                    ->values()
                    ->all();
            }
        }

        $rows = $source === DocumentSourceType::INTERNAL
            ? ($surat->relationLoaded('suratKeluar')
                && $surat->suratKeluar?->relationLoaded('tembusanSuratKeluar')
                ? $surat->suratKeluar->tembusanSuratKeluar
                : null)
            : ($surat->relationLoaded('tembusanSuratMasuk') ? $surat->tembusanSuratMasuk : null);

        if ($rows && $rows->isNotEmpty()) {
            return $rows
                    ->map(function ($row): string {
                        $assignmentLabel = method_exists($row, 'assignment')
                            ? $row->assignment?->displayJabatanLabel()
                            : null;

                        $fallbackJabatan = $row->jabatan_snapshot
                            ?: ($assignmentLabel
                                ?? ($row->assignment?->karyawan ?? $row->karyawan)?->currentValidAssignment?->displayJabatanLabel()
                                ?? ($row->assignment?->karyawan ?? $row->karyawan)?->jabatan?->nama_jabatan);

                        return trim((string) $this->assignmentDisplayLabel(
                            $row->display_label,
                            $row->assignment_snapshot,
                            $fallbackJabatan
                        ));
                    })
                ->filter()
                ->values()
                ->all();
        }

        $legacy = $this->value($surat->getAttribute('tembusan'));

        return $legacy !== null
            ? array_values(array_filter(
                preg_split('/\R+/', $legacy) ?: [],
                static fn (string $label): bool => trim($label) !== ''
            ))
            : [];
    }

    /**
     * @return array<int, string>
     */
    private function splitLabels(mixed $value): array
    {
        return collect(preg_split('/\R+/', (string) $value) ?: [])
            ->map(static fn ($label): string => trim((string) $label))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function value(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value !== '' ? $value : null;
    }

    private function attribute(SuratMasuk $surat, string $key): mixed
    {
        return array_key_exists($key, $surat->getAttributes())
            ? $surat->getAttribute($key)
            : null;
    }
}