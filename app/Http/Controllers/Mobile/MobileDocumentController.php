<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Models\DisposisiDetail;
use App\Models\DisposisiSuratMasukDetail;
use App\Models\DisposisiSuratMasukLampiran;
use App\Models\FileMemo;
use App\Models\FileSurat;
use App\Models\Karyawan;
use App\Models\Memo;
use App\Models\MemoLampiran;
use App\Models\SuratKeluar;
use App\Models\SuratKeluarLampiran;
use App\Models\SuratMasuk;
use App\Models\SuratMasukLampiran;
use App\Models\SuratTugas;
use App\Services\StoragePathService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MobileDocumentController extends Controller
{
    /**
     * Show detailed information for any supported mobile document type.
     */
    public function show(Request $request, string $jenis, int $id): JsonResponse
    {
        $user = Auth::user();
        if (! ($user instanceof Karyawan)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        return match ($jenis) {
            'surat-masuk' => $this->showSuratMasuk($user, $id),
            'surat-keluar' => $this->showSuratKeluar($user, $id),
            'memorandum' => $this->showMemorandum($user, $id),
            'surat-tugas' => $this->showSuratTugas($user, $id),
            'disposisi-surat' => $this->showDisposisiSurat($user, $id),
            'disposisi-memo' => $this->showDisposisiMemo($user, $id),
            default => response()->json(['message' => 'Jenis dokumen tidak dikenali.'], 404),
        };
    }

    /**
     * Stream an attachment file safely via StoragePathService.
     */
    public function streamAttachment(string $source, int $id): BinaryFileResponse|JsonResponse
    {
        $user = Auth::user();
        if (! ($user instanceof Karyawan)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $relativePath = match ($source) {
            'surat-masuk' => SuratMasukLampiran::query()->find($id)?->path_file,
            'surat-keluar' => SuratKeluarLampiran::query()->find($id)?->path_file,
            'file-surat' => FileSurat::query()->find($id)?->path_file,
            'memo' => MemoLampiran::query()->find($id)?->path_file,
            'file-memo' => FileMemo::query()->find($id)?->path_file,
            'disposisi-surat' => DisposisiSuratMasukLampiran::query()->find($id)?->path_file,
            default => null,
        };

        if (! is_string($relativePath) || trim($relativePath) === '') {
            return response()->json(['message' => 'Lampiran tidak ditemukan.'], 404);
        }

        $absolutePath = StoragePathService::resolveExistingAbsolutePath($relativePath);
        if ($absolutePath === null || ! is_file($absolutePath)) {
            return response()->json(['message' => 'Berkas fisik lampiran tidak ditemukan di server.'], 404);
        }

        return response()->file($absolutePath);
    }

    private function showSuratMasuk(Karyawan $user, int $id): JsonResponse
    {
        $surat = SuratMasuk::query()
            ->with([
                'lampiranFile',
                'tembusanSuratMasuk',
                'suratKeluar.pembuat',
                'suratKeluar.pemeriksa',
                'suratKeluar.penandatangan',
                'suratKeluar.lampiranFile',
                'suratKeluar.fileSurat',
                'suratTugas.pembuat',
                'suratTugas.pemeriksa',
                'suratTugas.penandatangan',
            ])
            ->withExists('disposisiSuratMasuk')
            ->find($id);

        if (! $surat) {
            return response()->json(['message' => 'Surat masuk tidak ditemukan.'], 404);
        }

        $sk = $surat->suratKeluar;
        $st = $surat->suratTugas;
        $isInternal = in_array($surat->asal, [SuratMasuk::ASAL_SURAT_KELUAR, SuratMasuk::ASAL_SURAT_TUGAS], true)
            || $sk !== null
            || $st !== null;

        $attachments = collect(
            $surat->lampiranFile->map(fn (SuratMasukLampiran $item) => $this->formatAttachment(
                'surat-masuk',
                (int) $item->id_lampiran,
                $item->nama_file ?? basename((string) $item->path_file),
            ))
        );

        $isiHtml = '';
        $isiText = '';
        $catatan = '';
        $actors = null;
        $tujuan = $surat->tujuan_display_label ?: '-';

        if ($sk !== null) {
            $isiHtml = (string) ($sk->isi_surat ?? '');
            $isiText = $this->cleanHtmlToText($sk->isi_surat);
            $catatan = (string) ($sk->catatan_pemeriksa ?? '');
            if ($tujuan === '-' && filled($sk->tujuan_surat)) {
                $tujuan = (string) $sk->tujuan_surat;
            }
            $actors = [
                'pembuat' => $sk->pembuat?->nama_karyawan ?? '-',
                'pemeriksa' => $sk->pemeriksa?->nama_karyawan ?? '-',
                'penandatangan' => $sk->penandatangan?->nama_karyawan ?? '-',
            ];
            $attachments = $attachments
                ->merge($sk->fileSurat->map(fn (FileSurat $f) => $this->formatAttachment('file-surat', (int) $f->id_file, $f->nama_file ?? 'Naskah Surat.pdf')))
                ->merge($sk->lampiranFile->map(fn (SuratKeluarLampiran $l) => $this->formatAttachment('surat-keluar', (int) $l->id_lampiran, $l->nama_file ?? basename((string) $l->path_file))));
        } elseif ($st !== null) {
            $isiHtml = (string) ($st->isi_surat ?? '');
            $isiText = $this->cleanHtmlToText($st->isi_surat);
            $actors = [
                'pembuat' => $st->pembuat?->nama_karyawan ?? '-',
                'pemeriksa' => $st->pemeriksa?->nama_karyawan ?? '-',
                'penandatangan' => $st->penandatangan?->nama_karyawan ?? '-',
            ];
        }

        return response()->json([
            'data' => [
                'id' => (int) $surat->id_surat_masuk,
                'jenis' => 'surat-masuk',
                'is_internal' => $isInternal,
                'is_disposed' => (bool) ($surat->disposisi_surat_masuk_exists ?? false),
                'nomor' => $surat->nomor_surat ?? '-',
                'nomor_agenda' => $surat->nomor_agenda ?? '-',
                'perihal' => $surat->perihal ?? '-',
                'tanggal' => $surat->tanggal_surat?->format('d M Y') ?? '-',
                'tanggal_diterima' => $surat->tanggal_diterima?->format('d M Y') ?? '-',
                'sifat' => $surat->sifat_surat ?? 'Umum',
                'status' => $surat->dilihat_tujuan_at ? 'Dibaca' : 'Belum Dibaca',
                'pengirim' => $surat->pengirim_display_label ?: ($surat->pengirim ?? '-'),
                'tujuan' => $tujuan,
                'isi_text' => $isiText,
                'isi_html' => $isiHtml,
                'catatan' => $catatan,
                'tembusan' => $surat->tembusan ?? '',
                'actors' => $actors,
                'attachments' => $attachments->values()->all(),
                'actions' => [
                    'can_approve' => false,
                    'can_reject' => false,
                    'can_sign' => false,
                    'can_mark_read' => $surat->dilihat_tujuan_at === null,
                    'can_dispose' => true,
                ],
            ],
        ]);
    }

    private function showSuratKeluar(Karyawan $user, int $id): JsonResponse
    {
        $sk = SuratKeluar::query()
            ->with(['pembuat', 'pemeriksa', 'penandatangan', 'pemeriksaRelasi.karyawan', 'lampiranFile', 'fileSurat'])
            ->find($id);

        if (! $sk) {
            return response()->json(['message' => 'Surat keluar tidak ditemukan.'], 404);
        }

        $attachments = collect()
            ->merge($sk->fileSurat->map(fn (FileSurat $f) => $this->formatAttachment('file-surat', (int) $f->id_file, $f->nama_file ?? 'Naskah Surat.pdf')))
            ->merge($sk->lampiranFile->map(fn (SuratKeluarLampiran $l) => $this->formatAttachment('surat-keluar', (int) $l->id_lampiran, $l->nama_file ?? basename((string) $l->path_file))))
            ->values()
            ->all();

        $userId = (int) $user->id_karyawan;
        $status = (string) ($sk->status_surat ?? '');
        $isPendingPemeriksa = $status === SuratKeluar::STATUS_MENUNGGU_PERSETUJUAN
            && ((int) $sk->pemeriksa_id === $userId || $sk->pemeriksaRelasi->contains(fn ($r) => (int) $r->karyawan_id === $userId && empty($r->approved_at)));
        $isPendingSigner = in_array($status, [SuratKeluar::STATUS_MENUNGGU_TTD, SuratKeluar::STATUS_MENUNGGU_TTD_ASLI], true)
            && (int) $sk->penandatangan_id === $userId;

        return response()->json([
            'data' => [
                'id' => (int) $sk->id_surat_keluar,
                'jenis' => 'surat-keluar',
                'nomor' => $sk->nomor_surat ?? 'Draf Surat Keluar',
                'perihal' => $sk->perihal ?? '-',
                'tanggal' => $sk->tanggal_surat?->format('d M Y') ?? ($sk->created_at?->format('d M Y') ?? '-'),
                'sifat' => $sk->sifat_surat ?? 'Umum',
                'status' => $status,
                'pengirim' => $sk->pembuat?->nama_karyawan ?? '-',
                'tujuan' => $sk->tujuan_surat ?? '-',
                'isi_text' => $this->cleanHtmlToText($sk->isi_surat),
                'isi_html' => (string) ($sk->isi_surat ?? ''),
                'catatan' => (string) ($sk->catatan_pemeriksa ?? ''),
                'actors' => [
                    'pembuat' => $sk->pembuat?->nama_karyawan ?? '-',
                    'pemeriksa' => $sk->pemeriksa?->nama_karyawan ?? '-',
                    'penandatangan' => $sk->penandatangan?->nama_karyawan ?? '-',
                ],
                'attachments' => $attachments,
                'actions' => [
                    'can_approve' => $isPendingPemeriksa || $user->isSuperAdmin() && $status === SuratKeluar::STATUS_MENUNGGU_PERSETUJUAN,
                    'can_reject' => $isPendingPemeriksa || $isPendingSigner,
                    'can_sign' => $isPendingSigner || $user->isSuperAdmin() && in_array($status, [SuratKeluar::STATUS_MENUNGGU_TTD, SuratKeluar::STATUS_MENUNGGU_TTD_ASLI], true),
                    'can_mark_read' => false,
                    'can_dispose' => false,
                ],
            ],
        ]);
    }

    private function showMemorandum(Karyawan $user, int $id): JsonResponse
    {
        $memo = Memo::query()
            ->with(['pembuat', 'pemeriksaKaryawan', 'penandatanganKaryawan', 'lampiran', 'fileMemo', 'approval.karyawan'])
            ->find($id);

        if (! $memo) {
            return response()->json(['message' => 'Memorandum tidak ditemukan.'], 404);
        }

        $attachments = collect()
            ->merge($memo->fileMemo->map(fn (FileMemo $f) => $this->formatAttachment('file-memo', (int) $f->id_file, $f->nama_file ?? 'Naskah Memo.pdf')))
            ->merge($memo->lampiran->map(fn (MemoLampiran $l) => $this->formatAttachment('memo', (int) $l->id_lampiran, $l->nama_file ?? basename((string) $l->path_file))))
            ->values()
            ->all();

        $userId = (int) $user->id_karyawan;
        $status = (string) ($memo->status_memo ?? '');
        $isPendingPemeriksa = $status === Memo::STATUS_MENUNGGU_PERSETUJUAN
            && ((int) $memo->pemeriksa_id === $userId || $memo->approval->contains(fn ($a) => (int) $a->karyawan_id === $userId && ($a->status ?? '') === 'pending'));
        $isPendingSigner = $status === Memo::STATUS_MENUNGGU_TTD && (int) $memo->penandatangan_id === $userId;

        return response()->json([
            'data' => [
                'id' => (int) $memo->id_memo,
                'jenis' => 'memorandum',
                'nomor' => $memo->nomor_memo ?? 'Draf Memorandum',
                'perihal' => $memo->perihal ?? '-',
                'tanggal' => $memo->tanggal_memo?->format('d M Y') ?? ($memo->created_at?->format('d M Y') ?? '-'),
                'sifat' => $memo->sifat_memo ?? 'Umum',
                'status' => $status,
                'pengirim' => $memo->pembuat?->nama_karyawan ?? '-',
                'tujuan' => $memo->kepada_label ?? '-',
                'isi_text' => $this->cleanHtmlToText($memo->isi_memo),
                'isi_html' => (string) ($memo->isi_memo ?? ''),
                'catatan' => (string) ($memo->catatan_pemeriksa ?? ''),
                'actors' => [
                    'pembuat' => $memo->pembuat?->nama_karyawan ?? '-',
                    'pemeriksa' => $memo->pemeriksaKaryawan?->nama_karyawan ?? '-',
                    'penandatangan' => $memo->penandatanganKaryawan?->nama_karyawan ?? '-',
                ],
                'attachments' => $attachments,
                'actions' => [
                    'can_approve' => $isPendingPemeriksa,
                    'can_reject' => $isPendingPemeriksa || $isPendingSigner,
                    'can_sign' => $isPendingSigner,
                    'can_mark_read' => false,
                    'can_dispose' => $status === Memo::STATUS_SELESAI,
                ],
            ],
        ]);
    }

    private function showSuratTugas(Karyawan $user, int $id): JsonResponse
    {
        $st = SuratTugas::query()
            ->with(['pembuat', 'pemeriksa', 'penandatangan', 'personil.karyawan', 'pemeriksaRelasi.karyawan'])
            ->find($id);

        if (! $st) {
            return response()->json(['message' => 'Surat tugas tidak ditemukan.'], 404);
        }

        $userId = (int) $user->id_karyawan;
        $status = (string) ($st->status_surat ?? '');
        $isPendingPemeriksa = $status === SuratTugas::STATUS_MENUNGGU_PERSETUJUAN
            && ((int) $st->pemeriksa_id === $userId || $st->pemeriksaRelasi->contains(fn ($r) => (int) $r->karyawan_id === $userId && empty($r->approved_at)));
        $isPendingSigner = $status === SuratTugas::STATUS_MENUNGGU_TTD && (int) $st->penandatangan_id === $userId;

        $personilNames = $st->personil
            ->map(fn ($p) => $p->karyawan?->nama_karyawan ?? ($p->nama_personil ?? '-'))
            ->filter()
            ->implode(', ');

        return response()->json([
            'data' => [
                'id' => (int) $st->id_surat_tugas,
                'jenis' => 'surat-tugas',
                'nomor' => $st->nomor_surat ?? 'Draf Surat Tugas',
                'perihal' => $st->perihal ?? '-',
                'tanggal' => $st->tanggal_surat?->format('d M Y') ?? ($st->created_at?->format('d M Y') ?? '-'),
                'sifat' => $st->sifat_surat ?? 'Umum',
                'status' => $status,
                'pengirim' => $st->pembuat?->nama_karyawan ?? '-',
                'tujuan' => $personilNames !== '' ? $personilNames : ($st->tempat_tugas ?? '-'),
                'isi_text' => $this->cleanHtmlToText($st->isi_surat),
                'isi_html' => (string) ($st->isi_surat ?? ''),
                'catatan' => '',
                'actors' => [
                    'pembuat' => $st->pembuat?->nama_karyawan ?? '-',
                    'pemeriksa' => $st->pemeriksa?->nama_karyawan ?? '-',
                    'penandatangan' => $st->penandatangan?->nama_karyawan ?? '-',
                ],
                'attachments' => [],
                'actions' => [
                    'can_approve' => $isPendingPemeriksa,
                    'can_reject' => $isPendingPemeriksa || $isPendingSigner,
                    'can_sign' => $isPendingSigner,
                    'can_mark_read' => false,
                    'can_dispose' => false,
                ],
            ],
        ]);
    }

    private function showDisposisiSurat(Karyawan $user, int $id): JsonResponse
    {
        $detail = DisposisiSuratMasukDetail::query()
            ->with(['disposisiSuratMasuk.suratMasuk.lampiranFile', 'disposisiSuratMasuk.pembuat', 'disposisiSuratMasuk.lampiran', 'perintah'])
            ->find($id);

        if (! $detail) {
            return response()->json(['message' => 'Disposisi surat tidak ditemukan.'], 404);
        }

        $header = $detail->disposisiSuratMasuk;
        $suratMasuk = $header?->suratMasuk;

        $attachments = collect();
        if ($header) {
            $attachments = $attachments->merge(
                $header->lampiran->map(fn (DisposisiSuratMasukLampiran $l) => $this->formatAttachment('disposisi-surat', (int) $l->id_lampiran, $l->nama_file ?? basename((string) $l->path_file)))
            );
        }
        if ($suratMasuk) {
            $attachments = $attachments->merge(
                $suratMasuk->lampiranFile->map(fn (SuratMasukLampiran $l) => $this->formatAttachment('surat-masuk', (int) $l->id_lampiran, $l->nama_file ?? basename((string) $l->path_file)))
            );
        }

        $perintahList = $detail->perintahDisposisiItems();

        return response()->json([
            'data' => [
                'id' => (int) $detail->id_disposisi_suratmasuk_detail,
                'header_id' => (int) ($detail->disposisi_suratmasuk_id ?? 0),
                'surat_masuk_id' => (int) ($suratMasuk?->id_surat_masuk ?? 0),
                'jenis' => 'disposisi-surat',
                'nomor' => $suratMasuk?->nomor_surat ?? '-',
                'perihal' => $suratMasuk?->perihal ?? '-',
                'tanggal' => $detail->tanggal?->format('d M Y') ?? '-',
                'sifat' => $suratMasuk?->sifat_surat ?? 'Umum',
                'status' => $detail->status_detail ?? 'didisposisi',
                'pengirim' => $header?->pembuat?->nama_karyawan ?? $suratMasuk?->pengirim ?? '-',
                'tujuan' => $detail->kepada_jabatan_snapshot ?: ($detail->kepada_nama_snapshot ?? '-'),
                'isi_text' => trim(implode(', ', $perintahList)),
                'catatan' => $detail->catatanPayload()['catatan'] ?? (string) ($detail->catatan ?? ''),
                'tanggapan' => (string) ($detail->tanggapan ?? ''),
                'attachments' => $attachments->values()->all(),
                'actions' => [
                    'can_approve' => false,
                    'can_reject' => false,
                    'can_sign' => false,
                    'can_mark_read' => empty($detail->ditanggapi_pada) && ($detail->status_detail ?? '') !== 'dibaca',
                    'can_dispose' => $suratMasuk !== null,
                ],
            ],
        ]);
    }

    private function showDisposisiMemo(Karyawan $user, int $id): JsonResponse
    {
        $detail = DisposisiDetail::query()
            ->with(['disposisiMemo.memo.lampiran', 'disposisiMemo.memo.fileMemo', 'dari', 'kepada', 'perintah'])
            ->find($id);

        if (! $detail) {
            return response()->json(['message' => 'Disposisi memorandum tidak ditemukan.'], 404);
        }

        $memo = $detail->disposisiMemo?->memo;
        $attachments = collect();
        if ($memo) {
            $attachments = $attachments
                ->merge($memo->fileMemo->map(fn (FileMemo $f) => $this->formatAttachment('file-memo', (int) $f->id_file, $f->nama_file ?? 'Naskah Memo.pdf')))
                ->merge($memo->lampiran->map(fn (MemoLampiran $l) => $this->formatAttachment('memo', (int) $l->id_lampiran, $l->nama_file ?? basename((string) $l->path_file))));
        }

        $perintahList = $detail->perintahDisposisiItems();

        return response()->json([
            'data' => [
                'id' => (int) $detail->id_detail,
                'header_id' => (int) ($detail->disposisi_memo_id ?? 0),
                'memo_id' => (int) ($memo?->id_memo ?? 0),
                'jenis' => 'disposisi-memo',
                'nomor' => $memo?->nomor_memo ?? '-',
                'perihal' => $memo?->perihal ?? '-',
                'tanggal' => $detail->tanggal?->format('d M Y') ?? '-',
                'sifat' => $memo?->sifat_memo ?? 'Umum',
                'status' => $detail->status ?? 'didisposisi',
                'pengirim' => $detail->dari_jabatan_snapshot ?: ($detail->dari?->nama_karyawan ?? '-'),
                'tujuan' => $detail->kepada_jabatan_snapshot ?: ($detail->kepada?->nama_karyawan ?? '-'),
                'isi_text' => trim(implode(', ', $perintahList)),
                'catatan' => $detail->catatanPayload()['catatan'] ?? (string) ($detail->catatan ?? ''),
                'tanggapan' => (string) ($detail->tanggapan ?? ''),
                'attachments' => $attachments->values()->all(),
                'actions' => [
                    'can_approve' => false,
                    'can_reject' => false,
                    'can_sign' => false,
                    'can_mark_read' => $detail->dilihat_penerima_at === null,
                    'can_dispose' => $memo !== null,
                ],
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatAttachment(string $source, int $id, string $name): array
    {
        return [
            'id' => $id,
            'source' => $source,
            'nama_file' => $name,
            'url' => "/api/mobile/lampiran/{$source}/{$id}",
        ];
    }

    private function cleanHtmlToText(?string $html): string
    {
        if (! is_string($html) || trim($html) === '') {
            return '';
        }

        $decoded = html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>', '</div>', '</li>'], "\n", $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace("/\n{3,}/", "\n\n", $decoded));
    }
}
