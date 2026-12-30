<?php

namespace App\Http\Controllers\KuotaBackdate;

use App\Http\Controllers\Controller;
use App\Models\Jabatan;
use App\Models\KuotaBackdate\KuotaNotaDinas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class KuotaNotaDinasController extends Controller
{
    public function index(): View
    {
        $rows = KuotaNotaDinas::query()
            ->with(['jabatan', 'creator', 'updater'])
            ->latest('id')
            ->get();

        $usedJabatanIds = $rows->pluck('jabatan_id')->all();

        $jabatans = \App\Models\JabatanAssignment::query()
            ->with(['jabatan', 'karyawan'])
            ->where('status', \App\Models\JabatanAssignment::STATUS_AKTIF)
            ->when(! empty($usedJabatanIds), static fn ($q) => $q->whereNotIn('jabatan_id', $usedJabatanIds))
            ->whereHas('karyawan', static fn ($q) => $q->where('status_id', 1))
            ->get()
            ->sortBy(static fn (\App\Models\JabatanAssignment $a): array => \App\Support\JabatanOrder::sortKey(
                $a->displayJabatanLabel(),
                (string) ($a->karyawan?->nama_karyawan ?? '')
            ))
            ->values();

        return view('kuota-backdate.nota-dinas.index', compact('rows', 'jabatans'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'jabatan_id' => ['required', 'integer', 'exists:tb_jabatan,id_jabatan'],
            'kuota' => ['required', 'integer', 'min:0', 'max:9999'],
        ]);

        $userId = (int) Auth::id();
        $existing = KuotaNotaDinas::where('jabatan_id', $validated['jabatan_id'])->first();

        if ($existing) {
            $existing->update([
                'kuota' => $validated['kuota'],
                'updated_by' => $userId,
            ]);
        } else {
            KuotaNotaDinas::create([
                'jabatan_id' => $validated['jabatan_id'],
                'kuota' => $validated['kuota'],
                'created_by' => $userId,
                'updated_by' => $userId,
            ]);
        }

        return back()->with('success', 'Kuota Backdate Nota Dinas berhasil disimpan.');
    }

    public function adjust(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'delta' => ['required', 'integer', 'in:-1,1'],
        ]);

        $row = KuotaNotaDinas::findOrFail($id);
        $newKuota = max(0, (int) $row->kuota + (int) $validated['delta']);
        $row->update([
            'kuota' => $newKuota,
            'updated_by' => (int) Auth::id(),
        ]);

        return back()->with('success', 'Kuota Backdate Nota Dinas berhasil diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $row = KuotaNotaDinas::findOrFail($id);
        $row->delete();

        return back()->with('success', 'Kuota Backdate Nota Dinas berhasil dihapus.');
    }

    public function exportExcel()
    {
        $rows = KuotaNotaDinas::query()
            ->with('jabatan')
            ->latest('id')
            ->get()
            ->values()
            ->map(static fn (KuotaNotaDinas $row, int $idx): array => [
                $idx + 1,
                $row->jabatan?->nama_jabatan ?? '-',
                (int) $row->kuota,
                optional($row->updated_at)->format('d-m-Y H:i') ?? '-',
            ])
            ->all();

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\ArrayExport($rows, ['No', 'Jabatan', 'Kuota', 'Diperbarui']),
            'kuota-backdate-nota-dinas-'.now()->format('Ymd-His').'.xlsx'
        );
    }

    public function exportPdf()
    {
        $rows = KuotaNotaDinas::query()
            ->with('jabatan')
            ->latest('id')
            ->get();

        $html = view('kuota-backdate.nota-dinas.export-pdf', compact('rows'))->render();
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadHTML($html)->setPaper('A4', 'portrait');

        return $pdf->stream('kuota-backdate-nota-dinas-'.now()->format('Ymd-His').'.pdf');
    }
}
