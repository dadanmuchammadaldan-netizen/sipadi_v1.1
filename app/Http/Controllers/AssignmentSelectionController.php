<?php

namespace App\Http\Controllers;

use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AssignmentSelectionController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        abort_unless($user instanceof Karyawan, 403);

        $assignments = $this->activeAssignmentsFor($user);

        if ($assignments->isEmpty()) {
            return redirect()->route($user->isSuperAdmin() ? 'superadmin.dashboard' : 'dashboard');
        }

        if ($assignments->count() === 1) {
            $this->activateAssignment($user, $assignments->first());

            return redirect()->route($user->isSuperAdmin() ? 'superadmin.dashboard' : 'dashboard');
        }

        return view('auth.select-assignment', [
            'assignments' => $assignments,
            'currentAssignmentId' => (int) ($user->current_assignment_id ?? 0),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user instanceof Karyawan, 403);

        $validated = $request->validate([
            'assignment_id' => ['required', 'integer'],
            'redirect_to' => ['nullable', 'string', 'max:2048'],
        ]);

        $assignment = $this->activeAssignmentsFor($user)
            ->firstWhere('id', (int) $validated['assignment_id']);

        abort_unless($assignment instanceof JabatanAssignment, 403);

        $this->activateAssignment($user, $assignment);

        $targetRoute = $user->isSuperAdmin() ? 'superadmin.dashboard' : 'dashboard';
        $redirectTo = $this->safeRedirectUrl((string) ($validated['redirect_to'] ?? ''));

        $jabatanLabel = $assignment->displayJabatanLabel();

        return ($redirectTo !== ''
            ? redirect()->to($redirectTo)
            : redirect()->intended(route($targetRoute)))
            ->with('success', "Assignment aktif berhasil diganti ke {$jabatanLabel}.");
    }

    private function activeAssignmentsFor(Karyawan $user)
    {
        return JabatanAssignment::query()
            ->with(['jabatan.direktorat', 'assignmentType'])
            ->where('karyawan_id', (int) $user->id_karyawan)
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->orderByDesc('is_primary')
            ->orderByDesc('mulai_at')
            ->orderByDesc('id')
            ->get();
    }

    private function activateAssignment(Karyawan $user, JabatanAssignment $assignment): void
    {
        $jabatan = $assignment->jabatan;

        DB::transaction(function () use ($user, $assignment, $jabatan): void {
            $user->forceFill([
                'current_assignment_id' => $assignment->id,
                'jabatan_id' => $assignment->jabatan_id,
                'direktorat_id' => $jabatan?->direktorat_id ?? $user->direktorat_id,
                'lvjabatan_id' => $jabatan?->lvjabatan_id ?? $user->lvjabatan_id,
            ])->save();
        });

        session(['active_assignment_id' => (int) $assignment->id]);
    }

    private function safeRedirectUrl(string $url): string
    {
        $url = trim($url);

        if ($url === '') {
            return '';
        }

        // Hanya izinkan path relatif internal lokal (misal: /dashboard, /kotakproses)
        if (str_starts_with($url, '/') && ! str_starts_with($url, '//') && ! str_contains($url, '\\')) {
            return $url;
        }

        // Jika URL absolut, pastikan strict cocok dengan host aplikasi
        $baseUrl = rtrim(url('/'), '/') . '/';
        if (str_starts_with($url, $baseUrl) || $url === rtrim($baseUrl, '/')) {
            return $url;
        }

        return '';
    }
}
