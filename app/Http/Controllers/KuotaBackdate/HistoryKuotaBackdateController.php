<?php

namespace App\Http\Controllers\KuotaBackdate;

use App\Exports\ArrayExport;
use App\Http\Controllers\Controller;
use App\Models\Karyawan;
use App\Models\KuotaBackdate\HistoryKuotaBackdate;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class HistoryKuotaBackdateController extends Controller
{
    private const ALLOWED_MODULS = ['memorandum', 'surat_keluar', 'surat_masuk'];

    public function index(Request $request): View
    {
        $this->authorizeSuperAdmin($request);

        $modul = $this->normalizeModul((string) $request->query('modul', ''));
        $search = trim((string) $request->input('q', ''));

        return view('kuota-backdate.history.index', compact('modul', 'search'));
    }

    public function data(Request $request): JsonResponse
    {
        $this->authorizeSuperAdmin($request);

        $draw = (int) $request->input('draw', 1);
        $start = max(0, (int) $request->input('start', 0));
        $length = (int) $request->input('length', 10);
        if ($length < 1 || $length > 100) {
            $length = 10;
        }

        $search = trim((string) ($request->input('search.value') ?? $request->input('q', '')));
        $modul = $this->normalizeModul((string) $request->input('modul', ''));

        $recordsTotal = HistoryKuotaBackdate::query()->count();
        $query = $this->buildHistoryQuery($search, $modul);
        $recordsFiltered = (clone $query)->count();

        $sortableColumns = [
            0 => 'tb_history_kuota_backdate.created_at',
            1 => 'tb_history_kuota_backdate.modul',
            2 => 'tb_history_kuota_backdate.aksi',
            3 => 'tb_jabatan.alias_jabatan',
            4 => 'tb_history_kuota_backdate.kuota_sebelum',
            5 => 'tb_history_kuota_backdate.jumlah_perubahan',
            6 => 'tb_history_kuota_backdate.kuota_sesudah',
            7 => 'pelaku.nama_karyawan',
        ];

        $orderColIndex = (int) $request->input('order.0.column', 0);
        $orderDir = strtolower((string) $request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        $orderColumn = $sortableColumns[$orderColIndex] ?? 'tb_history_kuota_backdate.created_at';

        $rows = $query
            ->orderBy($orderColumn, $orderDir)
            ->orderByDesc('tb_history_kuota_backdate.id')
            ->skip($start)
            ->take($length)
            ->get()
            ->map(function ($row): array {
                $jabatanFull = (string) ($row->alias_jabatan ?? '-');

                return [
                    'tanggal' => $row->created_at ? $row->created_at->format('d-m-Y H:i') : '-',
                    'modul' => (string) ($row->modul ?? '-'),
                    'aksi' => (string) ($row->aksi ?? '-'),
                    'jabatan_short' => Str::limit($jabatanFull, 30),
                    'jabatan_full' => $jabatanFull,
                    'kuota_sebelum' => (int) ($row->kuota_sebelum ?? 0),
                    'jumlah_perubahan' => (int) ($row->jumlah_perubahan ?? 0),
                    'kuota_sesudah' => (int) ($row->kuota_sesudah ?? 0),
                    'pengguna' => (string) ($row->nama_karyawan ?? '-'),
                ];
            })
            ->values();

        return response()->json([
            'draw' => $draw,
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $rows,
        ]);
    }

    public function export(Request $request)
    {
        $this->authorizeSuperAdmin($request);

        $format = strtolower((string) $request->query('format', 'xlsx'));
        $scope = strtolower((string) $request->query('scope', 'filtered'));
        $search = $scope === 'all' ? '' : trim((string) $request->input('q', ''));
        $modul = $scope === 'all' ? '' : $this->normalizeModul((string) $request->query('modul', ''));

        $histories = $this->buildHistoryQuery($search, $modul)
            ->orderByDesc('tb_history_kuota_backdate.created_at')
            ->limit(5000)
            ->get();

        $rows = [];
        foreach ($histories as $i => $row) {
            $rows[] = [
                $i + 1,
                $row->created_at ? $row->created_at->format('d-m-Y H:i') : '-',
                $row->modul ?? '-',
                $row->aksi ?? '-',
                $row->alias_jabatan ?? '-',
                $row->kuota_sebelum ?? 0,
                ($row->jumlah_perubahan > 0 ? '+' : '') . ($row->jumlah_perubahan ?? 0),
                $row->kuota_sesudah ?? 0,
                $row->nama_karyawan ?? '-',
                $row->nomor_dokumen ?? '-',
                $row->perihal ?? '-',
            ];
        }

        $headings = [
            'No',
            'Tanggal',
            'Modul',
            'Aksi',
            'Jabatan',
            'Kuota Sebelum',
            'Perubahan',
            'Kuota Sesudah',
            'Pengguna',
            'Nomor Dokumen',
            'Perihal',
        ];

        $suffix = $modul !== '' ? "_{$modul}" : '';
        $filename = 'riwayat_kuota_backdate' . $suffix . '_' . now()->format('Ymd_His') . '.' . ($format === 'csv' ? 'csv' : 'xlsx');

        if ($format === 'csv') {
            return Excel::download(new ArrayExport($rows, $headings), $filename, \Maatwebsite\Excel\Excel::CSV);
        }

        return Excel::download(new ArrayExport($rows, $headings), $filename);
    }

    private function buildHistoryQuery(string $search, string $modul): Builder
    {
        return HistoryKuotaBackdate::query()
            ->leftJoin('tb_jabatan', 'tb_jabatan.id_jabatan', '=', 'tb_history_kuota_backdate.jabatan_id')
            ->leftJoin('tb_karyawan as pelaku', 'pelaku.id_karyawan', '=', 'tb_history_kuota_backdate.pelaku_id')
            ->select([
                'tb_history_kuota_backdate.*',
                'tb_jabatan.alias_jabatan',
                'pelaku.nama_karyawan',
            ])
            ->when($modul !== '', function (Builder $query) use ($modul): void {
                $query->where('tb_history_kuota_backdate.modul', $modul);
            })
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $searchQuery) use ($search): void {
                    $searchQuery->where('tb_history_kuota_backdate.modul', 'like', '%' . $search . '%')
                        ->orWhere('tb_history_kuota_backdate.aksi', 'like', '%' . $search . '%')
                        ->orWhere('tb_jabatan.alias_jabatan', 'like', '%' . $search . '%')
                        ->orWhere('pelaku.nama_karyawan', 'like', '%' . $search . '%')
                        ->orWhere('tb_history_kuota_backdate.nomor_dokumen', 'like', '%' . $search . '%')
                        ->orWhere('tb_history_kuota_backdate.perihal', 'like', '%' . $search . '%')
                        ->orWhere('tb_history_kuota_backdate.penandatangan_nama', 'like', '%' . $search . '%');
                });
            });
    }

    private function normalizeModul(string $modul): string
    {
        $normalized = strtolower(trim($modul));

        return in_array($normalized, self::ALLOWED_MODULS, true) ? $normalized : '';
    }

    private function authorizeSuperAdmin(Request $request): void
    {
        $user = $request->user();

        if (! $user instanceof Karyawan || ! $user->isSuperAdmin()) {
            abort(403, 'Anda tidak memiliki akses ke halaman history Kuota Backdate.');
        }
    }
}
