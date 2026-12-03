<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\DashboardAlert;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardAlertController extends Controller
{
    public function index(): View
    {
        $alerts = DashboardAlert::query()
            ->with('creator.jabatan')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return view('superadmin.dashboard-alerts.index', compact('alerts'));
    }

    public function create(): View
    {
        return view('superadmin.dashboard-alerts.create', [
            'alert' => new DashboardAlert([
                'tipe' => 'info',
                'is_active' => true,
                'start_at' => now()->format('Y-m-d\TH:i'),
                'end_at' => now()->addDays(7)->format('Y-m-d\TH:i'),
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateAlert($request);

        DashboardAlert::create([
            ...$validated,
            'created_by' => (int) $request->user()->id_karyawan,
        ]);

        return redirect()
            ->route('superadmin.dashboard-alerts.index')
            ->with('success', 'Alert dashboard berhasil ditambahkan.');
    }

    public function edit(DashboardAlert $dashboardAlert): View
    {
        return view('superadmin.dashboard-alerts.edit', [
            'alert' => $dashboardAlert,
        ]);
    }

    public function update(Request $request, DashboardAlert $dashboardAlert): RedirectResponse
    {
        $validated = $this->validateAlert($request);

        $dashboardAlert->update($validated);

        return redirect()
            ->route('superadmin.dashboard-alerts.index')
            ->with('success', 'Alert dashboard berhasil diperbarui.');
    }

    public function destroy(DashboardAlert $dashboardAlert): RedirectResponse
    {
        $dashboardAlert->delete();

        return redirect()
            ->route('superadmin.dashboard-alerts.index')
            ->with('success', 'Alert dashboard berhasil dihapus.');
    }

    private function validateAlert(Request $request): array
    {
        return $request->validate([
            'judul' => ['required', 'string', 'max:150'],
            'pesan' => ['required', 'string', 'max:5000'],
            'tipe' => ['required', 'in:info,warning,maintenance'],
            'is_active' => ['nullable', 'boolean'],
            'start_at' => ['required', 'date'],
            'end_at' => ['required', 'date', 'after_or_equal:start_at'],
        ], [
            'judul.required' => 'Judul alert wajib diisi.',
            'pesan.required' => 'Isi pesan wajib diisi.',
            'tipe.required' => 'Tipe alert wajib dipilih.',
            'tipe.in' => 'Tipe alert tidak valid.',
            'start_at.required' => 'Tanggal mulai tampil wajib diisi.',
            'end_at.required' => 'Tanggal selesai tampil wajib diisi.',
            'end_at.after_or_equal' => 'Tanggal selesai tampil harus sama atau setelah tanggal mulai tampil.',
        ]) + [
            'is_active' => $request->boolean('is_active'),
        ];
    }
}
