<?php

namespace App\Http\Controllers;

use App\Models\Memo;
use App\Models\MemoApproval;
use App\Models\DocumentActor;
use App\Models\DocumentRecipient;
use App\Models\NotaDinas\NotaDinas;
use App\Models\SuratKeluar;
use App\Models\SuratTugas;
use App\Support\Surat\SuratKeluarDocumentPresenter;
use App\Support\TimeAwareAssignmentResolver;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;

class DokumenFinalVerificationController extends Controller
{
    public function __invoke(Request $request, string $jenis, int $id): View
    {
        return match ($jenis) {
            'surat-keluar' => $this->suratKeluar($id),
            'memorandum' => $this->memorandum($id),
            'nota-dinas' => $this->dokumenNaskah($id),
            'surat-tugas' => $this->suratTugas($id),
            default => abort(404),
        };
    }

    private function dokumenNaskah(int $id): View
    {
        $document = \App\Models\DokumenNaskah\DokumenNaskah::with([
            'penandatangan',
            'penandatanganAssignment.assignmentType',
            'penandatanganAssignment.jabatan',
            'approvals.karyawan',
            'approvals.assignment.jabatan',
        ])->whereKey($id)->firstOrFail();

        $pemeriksa = $document->approvals
            ->where('role', \App\Models\DokumenNaskah\DokumenNaskahApproval::ROLE_PEMERIKSA)
            ->sortBy('urutan')
            ->map(static fn ($a): string => trim((string) (
                $a->assignment?->displayJabatanLabel() ?: $a->karyawan?->nama_karyawan ?: '-'
            )))
            ->filter()
            ->values()
            ->all();

        return view('verifikasi.dokumen-final.surat-keluar', $this->verificationData(
            document: $document,
            isCancelled: $document->status === \App\Models\DokumenNaskah\DokumenNaskah::STATUS_BATAL,
            status: (string) $document->status,
            values: [
                'jenisLabel' => 'Nota Dinas',
                'cardTitle' => 'Informasi Nota Dinas',
                'nomorLabel' => 'Nomor Nota Dinas',
                'nomorDokumen' => $document->nomor_dokumen,
                'tanggalLabel' => 'Tanggal Nota Dinas',
                'tanggalDokumen' => $document->tanggal_dokumen,
                'pemeriksa' => $pemeriksa,
                'penandatangan' => $document->penandatanganAssignment?->displayJabatanLabel()
                    ?: $document->penandatangan?->nama_karyawan
                    ?: '-',
            ],
        ));
    }

    private function suratTugas(int $id): View
    {
        $document = SuratTugas::with([
            'pemeriksaAssignment.assignmentType',
            'pemeriksaAssignment.jabatan',
            'penandatanganAssignment.assignmentType',
            'penandatanganAssignment.jabatan',
        ])->whereKey($id)->firstOrFail();

        return view('verifikasi.dokumen-final.surat-keluar', $this->verificationData(
            document: $document,
            isCancelled: $document->status_surat === SuratTugas::STATUS_BATAL,
            status: (string) $document->status_surat,
            values: [
                'jenisLabel' => 'Surat Tugas',
                'cardTitle' => 'Informasi Surat Tugas',
                'nomorLabel' => 'Nomor Surat',
                'nomorDokumen' => $document->nomor_surat,
                'tanggalLabel' => 'Tanggal Surat',
                'tanggalDokumen' => $document->tanggal_surat,
                'pemeriksa' => [],
                'penandatangan' => $document->penandatanganAssignment?->displayJabatanLabel()
                    ?: $document->penandatangan?->jabatan?->nama_jabatan
                    ?: '-',
            ],
        ));
    }

    private function suratKeluar(int $id): View
    {
        $document = SuratKeluar::with([
            'pembatalFinal',
            'pembuat.jabatan',
            'pembuat.activeAssignment.assignmentType',
            'pembuat.activeAssignment.jabatan',
            'penandatangan.jabatan',
            'penandatangan.activeAssignment.assignmentType',
            'penandatangan.activeAssignment.jabatan',
            'documentActors',
            'documentActors.assignment.assignmentType',
            'documentActors.assignment.jabatan',
            'documentActors.assignmentSnapshot',
            'documentRecipients',
            'documentRecipients.assignment.assignmentType',
            'documentRecipients.assignment.jabatan',
            'documentRecipients.assignmentSnapshot',
            'penerima.karyawan',
            'penerima.assignment.assignmentType',
            'penerima.assignment.jabatan',
            'tembusanSuratKeluar.karyawan',
            'tembusanSuratKeluar.assignment.assignmentType',
            'tembusanSuratKeluar.assignment.jabatan',
            'pemeriksaRelasi.assignment.assignmentType',
            'pemeriksaRelasi.assignment.jabatan',
        ])->whereKey($id)->firstOrFail();

        $fields = app(SuratKeluarDocumentPresenter::class)->present($document)['fields'];
        $status = (string) $document->status_surat;
        $isCancelled = $status === SuratKeluar::STATUS_FINAL_DIBATALKAN;
        $signerLabel = $this->suratActorAssignmentLabel(
            $document,
            DocumentActor::ROLE_SIGNER,
            'penandatangan'
        );

        return view('verifikasi.dokumen-final.surat-keluar', $this->verificationData(
            document: $document,
            isCancelled: $isCancelled,
            status: $status,
            values: [
                'jenisLabel' => 'Surat Keluar',
                'cardTitle' => 'Informasi Surat Keluar',
                'nomorLabel' => 'Nomor Surat',
                'nomorDokumen' => $document->nomor_surat,
                'tanggalLabel' => 'Tanggal Surat',
                'tanggalDokumen' => $document->tanggal_surat,
                'dari' => $this->suratActorAssignmentLabel(
                    $document,
                    DocumentActor::ROLE_CREATOR,
                    'pembuat'
                ),
                'kepada' => $this->suratRecipientAssignmentLabels($document, DocumentRecipient::GROUP_KEPADA),
                'tembusan' => $this->suratRecipientAssignmentLabels($document, DocumentRecipient::GROUP_TEMBUSAN),
                'alamatTujuan' => array_filter([
                    $fields['alamat_tujuan'] ?? null,
                    $fields['nama_tempat_tujuan'] ?? null,
                    $fields['kota_tujuan'] ?? null,
                ]),
                'pemeriksa' => $this->suratReviewerAssignmentLabels($document),
                'penandatangan' => $signerLabel,
            ],
        ));
    }

    /**
     * Verification must expose the assignment role, never the employee name
     * that may still exist in legacy display labels.
     */
    private function suratActorAssignmentLabel(
        SuratKeluar $document,
        string $role,
        string $legacyRelation
    ): ?string {
        $actor = $document->documentActors
            ->firstWhere('actor_role', $role);

        if ($actor instanceof DocumentActor) {
            $snapshot = $actor->assignment_snapshot
                ?: $actor->assignmentSnapshot?->payload_json;
            $snapshotLabel = $this->assignmentLabelFromSnapshot($snapshot);

            if ($snapshotLabel !== null) {
                return $snapshotLabel;
            }

            $actor->loadMissing('assignment.assignmentType', 'assignment.jabatan');
            $assignmentLabel = $actor->assignment?->displayJabatanLabel();

            if (filled($assignmentLabel)) {
                return trim((string) $assignmentLabel);
            }

            $actorLabel = $this->withoutEmployeeName(
                $actor->display_label,
                data_get($snapshot, 'karyawan_nama_snapshot')
            );

            if ($actorLabel !== null) {
                return $actorLabel;
            }
        }

        $legacy = $document->getRelationValue($legacyRelation);

        if (! $legacy) {
            return null;
        }

        $legacyPrefix = match ($legacyRelation) {
            'pembuat' => 'pembuat',
            'penandatangan' => 'penandatangan',
            default => null,
        };

        $legacy->loadMissing(
            'activeAssignment.assignmentType',
            'activeAssignment.jabatan',
            'jabatan'
        );

        $legacyLabel = $legacyPrefix !== null
            ? $document->getAttribute($legacyPrefix . '_display_label')
            : null;
        $legacySnapshot = $legacyPrefix !== null
            ? $document->getAttribute($legacyPrefix . '_assignment_snapshot')
            : null;
        $legacyJabatanSnapshot = $legacyPrefix !== null
            ? $document->getAttribute($legacyPrefix . '_jabatan_snapshot')
            : null;
        $legacyJabatanLabel = $this->withoutEmployeeName(
            $legacyJabatanSnapshot,
            data_get($legacySnapshot, 'karyawan_nama_snapshot') ?: $legacy->nama_karyawan
        );
        $legacyAssignmentLabel = trim((string) (
            $legacy->activeAssignment?->displayJabatanLabel()
            ?: $legacy->jabatan?->nama_jabatan
            ?: $legacyJabatanLabel
        ));

        return $legacyAssignmentLabel !== ''
            ? $legacyAssignmentLabel
            : $this->withoutEmployeeName(
                $legacyLabel,
                data_get($legacySnapshot, 'karyawan_nama_snapshot') ?: $legacy->nama_karyawan
            );
    }

    /**
     * Assignment recipients use snapshot/assignment data. Manual recipients
     * remain unchanged so external destination labels are still readable.
     *
     * @return array<int, string>
     */
    private function suratRecipientAssignmentLabels(SuratKeluar $document, string $group): array
    {
        $rows = $document->documentRecipients
            ->where('recipient_group', $group)
            ->sortBy('sequence');

        if ($rows->isNotEmpty()) {
            return $rows
                ->map(fn (DocumentRecipient $row): ?string => $this->suratRecipientAssignmentLabel($row))
                ->filter()
                ->values()
                ->all();
        }

        if ($group === DocumentRecipient::GROUP_KEPADA && $document->relationLoaded('penerima')) {
            return $document->penerima
                ->sortBy('id')
                ->map(fn ($row): ?string => $this->legacySuratRecipientLabel($row))
                ->filter()
                ->values()
                ->all();
        }

        if ($group === DocumentRecipient::GROUP_TEMBUSAN && $document->relationLoaded('tembusanSuratKeluar')) {
            return $document->tembusanSuratKeluar
                ->sortBy(fn ($row) => [
                    optional($row->created_at)->timestamp ?? 0,
                    (int) ($row->id_tembusan_suratkeluar ?? 0),
                ])
                ->map(fn ($row): ?string => $this->legacySuratRecipientLabel($row))
                ->filter()
                ->values()
                ->all();
        }

        return [];
    }

    private function suratRecipientAssignmentLabel(DocumentRecipient $recipient): ?string
    {
        $snapshot = $recipient->assignment_snapshot
            ?: $recipient->assignmentSnapshot?->payload_json;
        $snapshotLabel = $this->assignmentLabelFromSnapshot($snapshot);

        if ($snapshotLabel !== null) {
            return $snapshotLabel;
        }

        if ((int) ($recipient->assignment_id ?? 0) > 0) {
            $recipient->loadMissing('assignment.assignmentType', 'assignment.jabatan');

            return filled($recipient->assignment?->displayJabatanLabel())
                ? trim((string) $recipient->assignment->displayJabatanLabel())
                : null;
        }

        $jabatanSnapshot = $recipient->getAttribute('jabatan_snapshot');

        if (filled($jabatanSnapshot)) {
            return $this->withoutEmployeeName($jabatanSnapshot, $recipient->getAttribute('nama_snapshot'));
        }

        return $this->withoutEmployeeName(
            $recipient->manual_label ?: $recipient->display_label,
            data_get($snapshot, 'karyawan_nama_snapshot')
        );
    }

    private function legacySuratRecipientLabel(mixed $recipient): ?string
    {
        $snapshot = $recipient->assignment_snapshot
            ?: null;
        $snapshotLabel = $this->assignmentLabelFromSnapshot($snapshot);

        if ($snapshotLabel !== null) {
            return $snapshotLabel;
        }

        if ((int) ($recipient->assignment_id ?? 0) > 0) {
            $recipient->loadMissing('assignment.assignmentType', 'assignment.jabatan');

            return filled($recipient->assignment?->displayJabatanLabel())
                ? trim((string) $recipient->assignment->displayJabatanLabel())
                : null;
        }

        $jabatanSnapshot = $recipient->getAttribute('jabatan_snapshot');

        if (filled($jabatanSnapshot)) {
            return $this->withoutEmployeeName($jabatanSnapshot, $recipient->getAttribute('nama_snapshot'));
        }

        return $this->withoutEmployeeName(
            $recipient->manual_label ?: $recipient->display_label,
            data_get($snapshot, 'karyawan_nama_snapshot')
                ?: $recipient->nama_snapshot
        );
    }

    /**
     * @return array<int, string>
     */
    private function suratReviewerAssignmentLabels(SuratKeluar $document): array
    {
        $actors = $document->documentActors
            ->where('actor_role', DocumentActor::ROLE_REVIEWER);

        if ($actors->isNotEmpty()) {
            return $actors
                ->map(fn (DocumentActor $actor): ?string => $this->suratActorRowAssignmentLabel($actor))
                ->filter()
                ->values()
                ->all();
        }

        return $document->pemeriksaRelasi
            ->sortBy('urutan')
            ->map(function ($row): ?string {
                $snapshot = $row->assignment_snapshot;
                $snapshotLabel = $this->assignmentLabelFromSnapshot($snapshot);

                if ($snapshotLabel !== null) {
                    return $snapshotLabel;
                }

                $row->loadMissing('assignment.assignmentType', 'assignment.jabatan');

                return trim((string) (
                    $row->assignment?->displayJabatanLabel()
                    ?: $this->withoutEmployeeName($row->jabatan_snapshot, $row->nama_snapshot)
                )) ?: null;
            })
            ->filter()
            ->values()
            ->all();
    }

    private function suratActorRowAssignmentLabel(DocumentActor $actor): ?string
    {
        $snapshot = $actor->assignment_snapshot
            ?: $actor->assignmentSnapshot?->payload_json;
        $snapshotLabel = $this->assignmentLabelFromSnapshot($snapshot);

        if ($snapshotLabel !== null) {
            return $snapshotLabel;
        }

        $actor->loadMissing('assignment.assignmentType', 'assignment.jabatan');

        $assignmentLabel = trim((string) ($actor->assignment?->displayJabatanLabel() ?: ''));

        return $assignmentLabel !== ''
            ? $assignmentLabel
            : $this->withoutEmployeeName(
                $actor->display_label,
                data_get($snapshot, 'karyawan_nama_snapshot')
            );
    }

    private function withoutEmployeeName(mixed $label, mixed $employeeName): ?string
    {
        $label = trim((string) $label);
        $employeeName = trim((string) $employeeName);

        if ($label === '') {
            return null;
        }

        if ($employeeName !== '') {
            if (strcasecmp($label, $employeeName) === 0) {
                return null;
            }

            $label = preg_replace(
                '/\\s+[-\\x{2013}\\x{2014}]\\s+' . preg_quote($employeeName, '/') . '$/u',
                '',
                $label
            ) ?: $label;

            $suffixes = [
                ' - ' . $employeeName,
                ' – ' . $employeeName,
                ' — ' . $employeeName,
            ];

            foreach ($suffixes as $suffix) {
                if (str_ends_with($label, $suffix)) {
                    $label = trim(substr($label, 0, -strlen($suffix)));
                    break;
                }
            }
        }

        return $label !== '' ? $label : null;
    }

    private function memorandum(int $id): View
    {
        $document = Memo::with([
            'pembatalFinal',
            'documentActors',
            'documentActors.assignment.assignmentType',
            'documentActors.assignment.jabatan',
            'documentRecipients.assignment.assignmentType',
            'documentRecipients.assignment.jabatan',
            'documentRecipients.assignment.karyawan',
            'pemeriksaApprovals.karyawan.jabatan',
            'pemeriksaApprovals.karyawan.activeAssignment.assignmentType',
            'pemeriksaApprovals.karyawan.activeAssignment.jabatan',
            'penandatanganKaryawan.jabatan',
            'penandatanganKaryawan.activeAssignment.assignmentType',
            'penandatanganKaryawan.activeAssignment.jabatan',
            'penerima.karyawan.jabatan',
            'penerima.karyawan.activeAssignment.assignmentType',
            'penerima.karyawan.activeAssignment.jabatan',
            'tembusanMemo.karyawan.jabatan',
            'tembusanMemo.karyawan.activeAssignment.assignmentType',
            'tembusanMemo.karyawan.activeAssignment.jabatan',
        ])->whereKey($id)->firstOrFail();

        $status = (string) $document->status_memo;
        $isCancelled = $status === Memo::STATUS_FINAL_DIBATALKAN;
        $reviewers = $document->pemeriksaApprovals
            ->sortBy('urutan')
            ->map(fn (MemoApproval $approval): string => $this->memoApprovalAssignmentLabel($document, $approval))
            ->filter()
            ->values()
            ->all();
        $canonicalKepada = $document->documentRecipients
            ->where('recipient_group', DocumentRecipient::GROUP_KEPADA)
            ->sortBy('sequence')
            ->values();
        $canonicalTembusan = $document->documentRecipients
            ->where('recipient_group', DocumentRecipient::GROUP_TEMBUSAN)
            ->sortBy('sequence')
            ->values();

        $refDate = $document->tanggal_memo ?? $document->created_at;

        $legacyKepada = $document->penerima->where('tipe', 'kepada')
            ->map(fn ($recipient): ?string => $recipient->nama_custom
                ?: TimeAwareAssignmentResolver::resolveDisplayLabel(
                    karyawan: $recipient->karyawan,
                    assignment: $recipient->karyawan?->activeAssignment,
                    referenceDate: $refDate
                )
                ?: $recipient->karyawan?->jabatan?->nama_jabatan)
            ->values();

        $legacyTembusanPenerima = $document->penerima->where('tipe', 'tembusan')
            ->map(fn ($recipient): ?string => $recipient->nama_custom
                ?: TimeAwareAssignmentResolver::resolveDisplayLabel(
                    karyawan: $recipient->karyawan,
                    assignment: $recipient->karyawan?->activeAssignment,
                    referenceDate: $refDate
                )
                ?: $recipient->karyawan?->jabatan?->nama_jabatan)
            ->values();

        $legacyTembusanMemo = $document->tembusanMemo
            ->map(fn ($recipient): ?string =>
                TimeAwareAssignmentResolver::resolveDisplayLabel(
                    karyawan: $recipient->karyawan,
                    assignment: $recipient->karyawan?->activeAssignment,
                    referenceDate: $refDate
                )
                ?: $recipient->karyawan?->jabatan?->nama_jabatan)
            ->values();

        return view('verifikasi.dokumen-final.memorandum', $this->verificationData(
            document: $document,
            isCancelled: $isCancelled,
            status: $status,
            values: [
                'jenisLabel' => 'Memorandum',
                'cardTitle' => 'Informasi Memorandum',
                'nomorLabel' => 'Nomor Memorandum',
                'nomorDokumen' => $document->nomor_memo,
                'tanggalLabel' => 'Tanggal Memorandum',
                'tanggalDokumen' => $document->tanggal_memo,
                'kepada' => ($canonicalKepada->isNotEmpty()
                    ? $canonicalKepada->map(fn (DocumentRecipient $recipient): ?string => $this->documentRecipientAssignmentDisplay($recipient, $refDate))
                    : $legacyKepada)
                    ->filter()
                    ->values()
                    ->all(),
                'tembusan' => ($canonicalTembusan->isNotEmpty()
                    ? $canonicalTembusan->map(fn (DocumentRecipient $recipient): ?string => $this->documentRecipientAssignmentDisplay($recipient, $refDate))
                    : collect($legacyTembusanPenerima)->concat($legacyTembusanMemo))
                    ->filter()
                    ->values()
                    ->all(),
                'pemeriksa' => $reviewers,
                'penandatangan' => $this->memoSignerAssignmentLabel($document),
            ],
        ));
    }

    private function notaDinas(int $id): View
    {
        $document = NotaDinas::with([
            'pembatalFinal',
            'documentActors.assignment.assignmentType',
            'documentActors.assignment.jabatan',
            'documentRecipients.assignment.assignmentType',
            'documentRecipients.assignment.jabatan',
            'documentRecipients.assignment.karyawan',
            'pemeriksaApprovals.assignment.assignmentType',
            'pemeriksaApprovals.assignment.jabatan',
            'penandatanganAssignment.assignmentType',
            'penandatanganAssignment.jabatan',
            'penerima.assignment.assignmentType',
            'penerima.assignment.jabatan',
            'tembusanMemo.assignment.assignmentType',
            'tembusanMemo.assignment.jabatan',
        ])->whereKey($id)->firstOrFail();

        $status = (string) $document->status_memo;
        $isCancelled = $status === NotaDinas::STATUS_FINAL_DIBATALKAN;
        $refDate = $document->tanggal_memo ?? $document->created_at;

        $reviewers = $document->pemeriksaApprovals
            ->sortBy('urutan')
            ->map(fn (MemoApproval $approval): string => $this->memoApprovalAssignmentLabel($document, $approval))
            ->filter()
            ->values()
            ->all();

        $canonicalKepada = $document->documentRecipients
            ->where('recipient_group', DocumentRecipient::GROUP_KEPADA)
            ->sortBy('sequence')
            ->values();
        $canonicalTembusan = $document->documentRecipients
            ->where('recipient_group', DocumentRecipient::GROUP_TEMBUSAN)
            ->sortBy('sequence')
            ->values();

        return view('verifikasi.dokumen-final.nota-dinas', $this->verificationData(
            document: $document,
            isCancelled: $isCancelled,
            status: $status,
            values: [
                'jenisLabel' => 'Nota Dinas',
                'cardTitle' => 'Informasi Nota Dinas',
                'nomorLabel' => 'Nomor Nota Dinas',
                'nomorDokumen' => $document->nomor_memo,
                'tanggalLabel' => 'Tanggal Nota Dinas',
                'tanggalDokumen' => $document->tanggal_memo,
                'kepada' => $canonicalKepada
                    ->map(fn (DocumentRecipient $recipient): ?string => $this->documentRecipientAssignmentDisplay($recipient, $refDate))
                    ->filter()
                    ->values()
                    ->all(),
                'tembusan' => $canonicalTembusan
                    ->map(fn (DocumentRecipient $recipient): ?string => $this->documentRecipientAssignmentDisplay($recipient, $refDate))
                    ->filter()
                    ->values()
                    ->all(),
                'pemeriksa' => $reviewers,
                'penandatangan' => $this->memoSignerAssignmentLabel($document),
            ],
        ));
    }

    private function verificationData(object $document, bool $isCancelled, string $status, array $values): array
    {
        return [
            'document' => $document,
            'jenisLabel' => $values['jenisLabel'],
            'cardTitle' => $values['cardTitle'],
            'nomorLabel' => $values['nomorLabel'],
            'nomorDokumen' => $this->displayValue($values['nomorDokumen'] ?? null),
            'tanggalLabel' => $values['tanggalLabel'],
            'tanggalDokumen' => $this->formatDate($values['tanggalDokumen'] ?? null),
            'perihal' => $this->displayValue($document->perihal ?? null),
            'dari' => $this->displayValue($values['dari'] ?? null),
            'kepada' => $this->displayList($values['kepada'] ?? []),
            'tembusan' => $this->displayList($values['tembusan'] ?? []),
            'alamatTujuan' => $this->displayList($values['alamatTujuan'] ?? []),
            'pemeriksa' => $this->displayList($values['pemeriksa'] ?? []),
            'penandatangan' => $this->displayValue($values['penandatangan'] ?? null),
            'statusLabel' => $isCancelled
                ? 'DIBATALKAN'
                : ($status === 'selesai' ? 'SELESAI' : strtoupper(str_replace('_', ' ', $status))),
            'isCancelled' => $isCancelled,
            'dibatalkanOleh' => method_exists($document, 'pembatalFinal')
                ? ($document->pembatalFinal?->nama_karyawan ?? '-')
                : '-',
            'dibatalkanPada' => $document->dibatalkan_pada?->format('d-m-Y H:i') ?? '-',
            'alasanPembatalan' => $document->alasan_pembatalan ?? $document->alasan_batal ?? '-',
        ];
    }

    private function memoSignerAssignmentLabel(Memo $document): string
    {
        $actor = $document->documentActors
            ->firstWhere('actor_role', DocumentActor::ROLE_SIGNER);
        $snapshotLabel = $this->assignmentLabelFromSnapshot($actor?->assignment_snapshot);

        if ($snapshotLabel) {
            return $snapshotLabel;
        }

        $refDate = $document->tanggal_memo ?? $document->created_at;

        $assignmentLabel = TimeAwareAssignmentResolver::resolveDisplayLabel(
            karyawan: $document->penandatanganKaryawan,
            assignment: $actor?->assignment ?? $document->penandatanganKaryawan?->activeAssignment,
            referenceDate: $refDate
        ) ?: $document->penandatanganKaryawan?->jabatan?->nama_jabatan;

        return trim((string) $assignmentLabel) ?: '-';
    }

    private function memoApprovalAssignmentLabel(Memo $document, MemoApproval $approval): string
    {
        $actor = $document->documentActorForApproval($approval);
        $snapshotLabel = $this->assignmentLabelFromSnapshot($actor?->assignment_snapshot);

        if ($snapshotLabel) {
            return $snapshotLabel;
        }

        $refDate = $document->tanggal_memo ?? $document->created_at;

        return trim((string) (
            TimeAwareAssignmentResolver::resolveDisplayLabel(
                karyawan: $approval->karyawan,
                assignment: $actor?->assignment ?? $approval->karyawan?->activeAssignment,
                referenceDate: $refDate
            )
            ?: $approval->karyawan?->jabatan?->nama_jabatan
            ?: $actor?->assignment?->displayJabatanLabel()
        )) ?: '-';
    }

    private function assignmentLabelFromSnapshot(mixed $snapshot): ?string
    {
        $snapshot = is_array($snapshot) ? $snapshot : [];
        $displayLabel = trim((string) ($snapshot['display_label'] ?? ''));
        $jabatan = trim((string) ($snapshot['jabatan_nama_snapshot'] ?? ''));

        if ($jabatan === '') {
            $employeeName = trim((string) ($snapshot['karyawan_nama_snapshot'] ?? ''));

            return $this->withoutEmployeeName($displayLabel, $employeeName);
        }

        $typeCode = strtoupper(trim((string) ($snapshot['assignment_type_code_snapshot'] ?? '')));
        $typeName = trim((string) ($snapshot['assignment_type_name_snapshot'] ?? ''));
        $hiddenTypeCodes = ['DEFINITIF', 'NONAKTIF', 'NON AKTIF', 'TIDAK_AKTIF', 'TIDAK AKTIF'];
        $normalizedTypeName = strtoupper(str_replace(['.', '-'], '', $typeName));
        $showPrefix = $typeName !== ''
            && ! in_array($typeCode, $hiddenTypeCodes, true)
            && ! in_array($normalizedTypeName, $hiddenTypeCodes, true)
            && in_array($typeCode, ['PLH', 'PLT', 'PJS'], true);

        return trim(($showPrefix ? $typeName . ' ' : '') . $jabatan);
    }

    private function documentRecipientAssignmentDisplay(DocumentRecipient $recipient, mixed $referenceDate = null): ?string
    {
        $snapshotLabel = $this->assignmentLabelFromSnapshot($recipient->assignment_snapshot);
        $assignmentLabel = trim((string) ($snapshotLabel
            ?: TimeAwareAssignmentResolver::resolveDisplayLabel(
                karyawan: $recipient->karyawan ?? $recipient->assignment?->karyawan,
                assignment: $recipient->assignment,
                snapshotLabel: $snapshotLabel,
                legacyLabel: $recipient->display_label ?? $recipient->manual_label,
                referenceDate: $referenceDate
            )
            ?: $recipient->assignment?->displayJabatanLabel()
            ?: ''));

        if ($assignmentLabel !== '') {
            return $assignmentLabel;
        }

        return trim((string) ($recipient->manual_label ?: $recipient->display_label ?: '')) ?: null;
    }

    private function displayValue(mixed $value): string
    {
        $value = trim((string) $value);

        return $value !== '' ? $value : '-';
    }

    private function displayList(mixed $values): array
    {
        return collect(Arr::wrap($values))
            ->map(fn ($value): string => trim((string) $value))
            ->filter()
            ->values()
            ->all();
    }

    private function formatDate(mixed $date): string
    {
        return blank($date) ? '-' : Carbon::parse($date)->format('d-m-Y');
    }
}
