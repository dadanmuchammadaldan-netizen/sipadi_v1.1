<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Rekam\RekamMemorandumController;
use App\Http\Controllers\Rekam\RekamSuratKeluarController;
use App\Http\Controllers\Rekam\RekamSuratMasukController;
use App\Http\Controllers\Rekam\RekamSuratTugasController;
use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use App\Models\KodeArsip;
use App\Models\KodeNaskah;
use App\Models\SifatAgenda\SifatAgenda;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class MobileRekamController extends Controller
{
    public function referensi(): JsonResponse
    {
        $user = Auth::user();
        if (! ($user instanceof Karyawan)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $assignments = JabatanAssignment::query()
            ->with(['karyawan.level', 'karyawan.lvjabatan', 'jabatan.lvjabatan'])
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->whereHas('karyawan', fn (Builder $q) => $q->where('status_id', 1))
            ->whereHas('jabatan', function (Builder $q): void {
                $q->where('status_id', 1)
                    ->whereRaw('LOWER(nama_jabatan) NOT LIKE ?', ['%non%aktif%'])
                    ->whereRaw('LOWER(nama_jabatan) NOT LIKE ?', ['%tidak%aktif%']);
            })
            ->orderBy('id')
            ->get()
            ->reject(function (JabatanAssignment $a): bool {
                $karyawan = $a->karyawan;
                if (! $karyawan) {
                    return true;
                }
                if ($karyawan->isSuperAdmin()) {
                    return true;
                }
                if (method_exists($karyawan, 'hasAdminPrivileges') && $karyawan->hasAdminPrivileges()) {
                    return true;
                }
                $jabatanName = strtolower((string) ($a->jabatan?->nama_jabatan ?? ''));

                return str_contains($jabatanName, 'superadmin') || $jabatanName === 'admin';
            })
            ->map(function (JabatanAssignment $a) use ($user): array {
                $jabatanLabel = $a->displayJabatanLabel() ?: ($a->jabatan?->nama_jabatan ?? '-');
                $nama = $a->karyawan?->nama_karyawan ?? '-';
                $lvNama = strtolower((string) ($a->karyawan?->lvjabatan?->nama_lvjabatan ?? ''));
                $lvJabatan = $a->jabatan?->lvjabatan;
                $kelLv = strtoupper(trim((string) ($lvJabatan?->kel_lvjabatan ?? '')));
                $sequence = (int) ($lvJabatan?->squence_lvjabatan ?? 999);
                $rank = match ($kelLv) {
                    'BOD' => 1,
                    'BOD-1' => 2,
                    'BOD-2' => 3,
                    'BOD-3' => 4,
                    'BOD-4' => 5,
                    default => 100 + $sequence,
                };

                return [
                    'id' => (int) $a->id,
                    'karyawan_id' => (int) $a->karyawan_id,
                    'jabatan_id' => (int) $a->jabatan_id,
                    'nama_karyawan' => $nama,
                    'nama_jabatan' => $jabatanLabel,
                    'kel_lvjabatan' => $kelLv,
                    'sort_rank' => $rank,
                    'sort_seq' => $sequence,
                    'is_self' => (int) $a->karyawan_id === (int) $user->id_karyawan,
                    'is_sekretaris' => $lvNama === 'sekretaris',
                    'label' => "{$jabatanLabel} — {$nama}",
                ];
            })
            ->sortBy(fn (array $item): string => sprintf('%04d-%04d-%s', $item['sort_rank'], $item['sort_seq'], strtolower($item['label'])))
            ->values();

        $tujuanSuratMasuk = $assignments
            ->filter(fn (array $item): bool => in_array($item['kel_lvjabatan'], ['BOD', 'BOD-1'], true))
            ->values();

        $kodeNaskah = KodeNaskah::query()
            ->where('status_id', 1)
            ->orderBy('kode_naskah')
            ->get(['id_kodenaskah', 'kode_naskah', 'nama_kodenaskah']);

        $kodeArsip = KodeArsip::query()
            ->where('status_id', 1)
            ->orderBy('kode_arsip')
            ->get(['id_kodearsip', 'kode_arsip', 'nama_kodearsip'])
            ->map(fn (KodeArsip $ka) => [
                'id_kodearsip' => (int) $ka->id_kodearsip,
                'kode_arsip' => $ka->kode_arsip,
                'nama_kodearsip' => $ka->nama_kodearsip_display,
            ]);

        $sifatAgenda = SifatAgenda::query()
            ->where('status_id', 1)
            ->orderBy('id_sifatagenda')
            ->pluck('nama_sifatagenda')
            ->values();

        if ($sifatAgenda->isEmpty()) {
            $sifatAgenda = collect(['Biasa', 'Penting', 'Segera', 'Rahasia']);
        }

        return response()->json([
            'assignments' => $assignments,
            'tujuan_surat_masuk' => $tujuanSuratMasuk,
            'kodenaskah' => $kodeNaskah,
            'kodearsip' => $kodeArsip,
            'sifat_agenda' => $sifatAgenda,
        ]);
    }

    public function sekretarisByTujuan(int $tujuanAssignmentId): JsonResponse
    {
        $user = Auth::user();
        if (! ($user instanceof Karyawan)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $tujuan = JabatanAssignment::query()
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->find($tujuanAssignmentId);

        if (! $tujuan) {
            return response()->json(['sekretaris' => []]);
        }

        $bawahanIds = DB::table('tb_hirarki')
            ->where('id_atas', (int) $tujuan->jabatan_id)
            ->pluck('id_bawah')
            ->map(fn ($v): int => (int) $v)
            ->filter(fn (int $v): bool => $v > 0)
            ->values()
            ->all();

        if ($bawahanIds === []) {
            return response()->json(['sekretaris' => []]);
        }

        $sekretaris = JabatanAssignment::query()
            ->with(['karyawan', 'jabatan'])
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->whereIn('jabatan_id', $bawahanIds)
            ->whereHas('karyawan.lvjabatan', fn (Builder $q) => $q->where('nama_lvjabatan', 'Sekretaris'))
            ->get()
            ->map(fn (JabatanAssignment $a) => [
                'id' => (int) $a->id,
                'label' => ($a->displayJabatanLabel() ?: ($a->jabatan?->nama_jabatan ?? '-')) . ' — ' . ($a->karyawan?->nama_karyawan ?? '-'),
            ])
            ->values();

        return response()->json(['sekretaris' => $sekretaris]);
    }

    public function storeSuratMasuk(Request $request): JsonResponse
    {
        return $this->delegateStore(RekamSuratMasukController::class, $request, 'Surat masuk berhasil direkam.');
    }

    public function storeMemorandum(Request $request): JsonResponse
    {
        $request->merge([
            'isi_memo' => $this->plainTextToParagraphHtml((string) $request->input('isi_memo', '')),
            'tanggal_otomatis' => $request->input('tanggal_otomatis', 'ya'),
            'tombolsubmit' => $request->input('tombolsubmit', 'draft'),
        ]);

        return $this->delegateStore(RekamMemorandumController::class, $request, 'Memorandum berhasil disimpan.');
    }

    public function storeSuratKeluar(Request $request): JsonResponse
    {
        $request->merge([
            'isi_surat' => $this->plainTextToParagraphHtml((string) $request->input('isi_surat', '')),
            'tombolsubmit' => $request->input('tombolsubmit', 'draft'),
        ]);

        return $this->delegateStore(RekamSuratKeluarController::class, $request, 'Surat keluar berhasil disimpan.');
    }

    public function storeSuratTugas(Request $request): JsonResponse
    {
        $request->merge([
            'isi_surat' => $this->plainTextToParagraphHtml((string) $request->input('isi_surat', '')),
            'tombolsubmit' => $request->input('tombolsubmit', 'draft'),
        ]);

        return $this->delegateStore(RekamSuratTugasController::class, $request, 'Surat tugas berhasil disimpan.');
    }

    private function delegateStore(string $controllerClass, Request $request, string $defaultSuccess): JsonResponse
    {
        try {
            $result = app()->call([app($controllerClass), 'store'], ['request' => $request]);

            if ($result instanceof RedirectResponse) {
                $session = $result->getSession();
                $errors = $session?->get('errors');
                if ($errors && method_exists($errors, 'any') && $errors->any()) {
                    return response()->json([
                        'message' => $errors->first(),
                        'errors' => $errors->toArray(),
                    ], 422);
                }

                $error = $session?->get('error');
                if (is_string($error) && $error !== '') {
                    return response()->json(['message' => $error], 422);
                }

                $success = $session?->get('success');

                return response()->json([
                    'message' => is_string($success) && $success !== '' ? $success : $defaultSuccess,
                ], 201);
            }

            return response()->json(['message' => $defaultSuccess], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => collect($e->errors())->flatten()->first() ?: $e->getMessage(),
                'errors' => $e->errors(),
            ], 422);
        } catch (AuthorizationException $e) {
            return response()->json([
                'message' => $e->getMessage() ?: 'Anda tidak memiliki akses untuk merekam dokumen ini.',
            ], 403);
        } catch (HttpExceptionInterface $e) {
            return response()->json([
                'message' => $e->getMessage() ?: 'Gagal memproses permintaan rekam.',
            ], $e->getStatusCode());
        }
    }

    private function plainTextToParagraphHtml(string $value): string
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            return '';
        }

        if (str_contains($trimmed, '<p>') || str_contains($trimmed, '<br')) {
            return $trimmed;
        }

        $paragraphs = preg_split("/\r\n|\n|\r/", $trimmed) ?: [];
        $htmlParts = [];
        foreach ($paragraphs as $line) {
            $lineTrimmed = trim($line);
            if ($lineTrimmed !== '') {
                $htmlParts[] = '<p>' . e($lineTrimmed) . '</p>';
            }
        }

        return implode('', $htmlParts);
    }
}
