<?php

namespace App\Http\Controllers\DokumenNaskah;

use App\Http\Controllers\Controller;
use App\Models\KuotaBackdate\KuotaNotaDinas;
use App\Models\DokumenNaskah\DokumenNaskah;
use App\Models\DokumenNaskah\DokumenNaskahApproval;
use App\Models\DokumenNaskah\DokumenNaskahFile;
use App\Models\DokumenNaskah\DokumenNaskahPenerima;
use App\Models\JabatanAssignment;
use App\Models\KodeArsip;
use App\Models\KodeNaskah;
use App\Models\SifatAgenda\SifatAgenda;
use App\Services\DokumenNaskah\NaskahHtmlSanitizer;
use App\Support\JabatanOrder;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class RekamNaskahDinasController extends Controller
{
    public function create()
    {
        $user = Auth::user();
        $activeAssignment = $user->resolveActiveJabatanAssignment();

        $kodeNaskahList = KodeNaskah::forRekamModule('nota_dinas')
            ->orderBy('kode_naskah')
            ->get();

        $kodeArsipList = KodeArsip::query()
            ->where('status_id', 1)
            ->orderBy('kode_arsip')
            ->get();

        $sifatList = SifatAgenda::query()
            ->where('status_id', 1)
            ->orderBy('id_sifatagenda')
            ->get();

        $assignmentCandidates = \Illuminate\Support\Facades\Cache::remember(
            'rekam_nd_assignment_candidates_v1',
            60,
            static fn () => JabatanAssignment::query()
                ->with(['karyawan', 'jabatan', 'assignmentType'])
                ->where('status', JabatanAssignment::STATUS_AKTIF)
                ->whereHas('karyawan', static fn ($q) => $q->where('status_id', 1))
                ->get()
                ->sortBy(static fn (JabatanAssignment $a): array => JabatanOrder::sortKey(
                    $a->displayJabatanLabel(),
                    (string) ($a->karyawan?->nama_karyawan ?? '')
                ))
                ->values()
        );

        $kuotaBackdate = $activeAssignment?->jabatan_id
            ? (int) (KuotaNotaDinas::where('jabatan_id', (int) $activeAssignment->jabatan_id)->value('kuota') ?? 0)
            : 0;

        return view('naskah_dinas.rekam.create', compact(
            'user',
            'activeAssignment',
            'kodeNaskahList',
            'kodeArsipList',
            'sifatList',
            'assignmentCandidates',
            'kuotaBackdate'
        ));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $activeAssignment = $user->resolveActiveJabatanAssignment();
        abort_unless($activeAssignment !== null, 403, 'Assignment jabatan aktif belum dipilih.');

        $validated = $request->validate([
            'kodenaskah_id' => ['required', 'integer', Rule::exists('tb_kodenaskah', 'id_kodenaskah')->where('status_id', 1)],
            'kodearsip_id' => ['required', 'integer', Rule::exists('tb_kodearsip', 'id_kodearsip')->where('status_id', 1)],
            'perihal' => ['required', 'string', 'max:500'],
            'jumlah_lampiran' => ['nullable', 'string', 'max:100'],
            'sifat' => ['required', 'string', 'max:50'],
            'isi_dokumen' => ['required', 'string'],
            'kepada_items' => ['required', 'array', 'min:1'],
            'kepada_items.*' => ['required', 'string', 'max:255'],
            'tembusan_items' => ['nullable', 'array'],
            'tembusan_items.*' => ['string', 'max:255'],
            'pemeriksa_assignment_ids' => ['required', 'array', 'min:1'],
            'pemeriksa_assignment_ids.*' => ['integer', Rule::exists('tb_jabatan_assignment', 'id')->where('status', JabatanAssignment::STATUS_AKTIF)],
            'penandatangan_assignment_id' => ['required', 'integer', Rule::exists('tb_jabatan_assignment', 'id')->where('status', JabatanAssignment::STATUS_AKTIF)],
            'is_backdate' => ['nullable', 'boolean'],
            'tanggal_dokumen' => ['nullable', 'date'],
            'action' => ['required', Rule::in(['draft', 'kirim'])],
            'lampiran.*' => ['nullable', 'file', 'max:10240'],
        ]);

        $isBackdate = (bool) ($validated['is_backdate'] ?? false);
        $today = Carbon::today()->toDateString();
        $tanggalDokumen = $isBackdate && filled($validated['tanggal_dokumen'] ?? null)
            ? Carbon::parse($validated['tanggal_dokumen'])->toDateString()
            : $today;

        if ($isBackdate && $tanggalDokumen >= $today) {
            return back()->withErrors(['tanggal_dokumen' => 'Tanggal backdate harus lebih kecil dari hari ini.'])->withInput();
        }

        $status = $validated['action'] === 'kirim'
            ? DokumenNaskah::STATUS_MENUNGGU_PERSETUJUAN
            : DokumenNaskah::STATUS_DRAFT;

        $dokumen = DB::transaction(function () use ($validated, $user, $activeAssignment, $isBackdate, $today, $tanggalDokumen, $status, $request) {
            if ($isBackdate) {
                $quota = KuotaNotaDinas::query()
                    ->where('jabatan_id', (int) $activeAssignment->jabatan_id)
                    ->lockForUpdate()
                    ->first();

                if (! $quota || (int) $quota->kuota <= 0) {
                    abort(422, 'Kuota backdate jabatan Anda tidak mencukupi.');
                }

                $quota->decrement('kuota');
            }

            $penandatangan = JabatanAssignment::findOrFail((int) $validated['penandatangan_assignment_id']);

            $dokumen = DokumenNaskah::create([
                'kodenaskah_id' => (int) $validated['kodenaskah_id'],
                'kodearsip_id' => (int) $validated['kodearsip_id'],
                'tanggal_draft' => $today,
                'tanggal_dokumen' => $tanggalDokumen,
                'perihal' => trim($validated['perihal']),
                'lampiran' => filled($validated['jumlah_lampiran'] ?? null) ? trim((string) $validated['jumlah_lampiran']) : null,
                'isi_dokumen' => NaskahHtmlSanitizer::clean($validated['isi_dokumen']),
                'sifat' => $validated['sifat'],
                'status' => $status,
                'pembuat_id' => (int) $user->id_karyawan,
                'pembuat_assignment_id' => (int) $activeAssignment->id,
                'penandatangan_id' => (int) $penandatangan->karyawan_id,
                'penandatangan_assignment_id' => (int) $penandatangan->id,
                'is_backdate' => $isBackdate,
            ]);

            $this->syncPenerima($dokumen, $validated['kepada_items'], DokumenNaskahPenerima::TIPE_KEPADA);
            $this->syncPenerima($dokumen, $validated['tembusan_items'] ?? [], DokumenNaskahPenerima::TIPE_TEMBUSAN);

            $urutan = 1;
            foreach (array_values(array_unique(array_map('intval', $validated['pemeriksa_assignment_ids']))) as $pemeriksaAssignId) {
                $assign = JabatanAssignment::findOrFail($pemeriksaAssignId);
                DokumenNaskahApproval::create([
                    'dokumen_id' => $dokumen->id_dokumen,
                    'role' => DokumenNaskahApproval::ROLE_PEMERIKSA,
                    'urutan' => $urutan,
                    'karyawan_id' => (int) $assign->karyawan_id,
                    'assignment_id' => (int) $assign->id,
                    'status' => ($status === DokumenNaskah::STATUS_MENUNGGU_PERSETUJUAN && $urutan === 1)
                        ? DokumenNaskahApproval::STATUS_PENDING
                        : DokumenNaskahApproval::STATUS_MENUNGGU_GILIRAN,
                ]);
                $urutan++;
            }

            DokumenNaskahApproval::create([
                'dokumen_id' => $dokumen->id_dokumen,
                'role' => DokumenNaskahApproval::ROLE_PENANDATANGAN,
                'urutan' => $urutan,
                'karyawan_id' => (int) $penandatangan->karyawan_id,
                'assignment_id' => (int) $penandatangan->id,
                'status' => DokumenNaskahApproval::STATUS_MENUNGGU_GILIRAN,
            ]);

            if ($request->hasFile('lampiran')) {
                foreach ($request->file('lampiran') as $file) {
                    if (! $file->isValid()) {
                        continue;
                    }
                    $path = $file->store($dokumen->storageLampiranDir(), 'public');
                    DokumenNaskahFile::create([
                        'dokumen_id' => $dokumen->id_dokumen,
                        'jenis' => DokumenNaskahFile::JENIS_LAMPIRAN,
                        'nama_file' => $file->getClientOriginalName(),
                        'path_file' => $path,
                        'mime_type' => $file->getMimeType(),
                        'ukuran_file' => $file->getSize(),
                        'created_by' => (int) $user->id_karyawan,
                    ]);
                }
            }

            return $dokumen;
        });

        return redirect()
            ->route('naskah-dinas.kotakproses.show', $dokumen->id_dokumen)
            ->with('success', $status === DokumenNaskah::STATUS_DRAFT
                ? 'Draft Naskah Dinas berhasil disimpan.'
                : 'Naskah Dinas berhasil dikirim ke pemeriksa.');
    }

    private function syncPenerima(DokumenNaskah $dokumen, array $items, string $tipe): void
    {
        $seenAssignmentIds = [];

        foreach ($items as $raw) {
            $val = trim((string) $raw);
            if ($val === '') {
                continue;
            }

            if ($val === 'broadcast:all' || strcasecmp($val, 'Seluruh Pegawai PT Sang Hyang Seri') === 0) {
                $allActive = JabatanAssignment::query()
                    ->with(['karyawan', 'jabatan', 'assignmentType'])
                    ->where('status', JabatanAssignment::STATUS_AKTIF)
                    ->whereHas('karyawan', static fn ($q) => $q->where('status_id', 1))
                    ->get();

                foreach ($allActive as $assign) {
                    if (isset($seenAssignmentIds[(int) $assign->id])) {
                        continue;
                    }
                    $seenAssignmentIds[(int) $assign->id] = true;
                    DokumenNaskahPenerima::create([
                        'dokumen_id' => $dokumen->id_dokumen,
                        'tipe' => $tipe,
                        'karyawan_id' => (int) $assign->karyawan_id,
                        'assignment_id' => (int) $assign->id,
                        'jabatan_snapshot' => $assign->displayJabatanLabel(),
                    ]);
                }
                continue;
            }

            if (str_starts_with($val, 'assignment:')) {
                $assignId = (int) substr($val, 11);
                if (isset($seenAssignmentIds[$assignId])) {
                    continue;
                }
                $assign = JabatanAssignment::with(['jabatan', 'assignmentType'])->find($assignId);
                if ($assign) {
                    $seenAssignmentIds[$assignId] = true;
                    DokumenNaskahPenerima::create([
                        'dokumen_id' => $dokumen->id_dokumen,
                        'tipe' => $tipe,
                        'karyawan_id' => (int) $assign->karyawan_id,
                        'assignment_id' => (int) $assign->id,
                        'jabatan_snapshot' => $assign->displayJabatanLabel(),
                    ]);
                }
            } else {
                DokumenNaskahPenerima::create([
                    'dokumen_id' => $dokumen->id_dokumen,
                    'tipe' => $tipe,
                    'nama_custom' => $val,
                ]);
            }
        }
    }
}
