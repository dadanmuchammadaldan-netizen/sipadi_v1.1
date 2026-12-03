<?php

namespace App\Http\Middleware;

use App\Models\Karyawan;
use App\Services\Monitoring\UserActivityLogService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class TrackUserActivityMiddleware
{
    public function __construct(private readonly UserActivityLogService $logService) {}

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Hanya catat request yang berhasil (status 2xx) dari user terotentikasi
        if ($response->getStatusCode() >= 200 && $response->getStatusCode() < 300) {
            $this->recordActivitySafely($request);
        }

        return $response;
    }

    private function recordActivitySafely(Request $request): void
    {
        try {
            // Hanya proses untuk user yang sudah login
            $user = Auth::user();
            if (! $user instanceof Karyawan) {
                return;
            }

            // Hanya proses untuk metode GET (kunjungan halaman)
            if (! $request->isMethod('GET')) {
                return;
            }

            // Abaikan AJAX / JSON / Livewire / Polling / Notifikasi suara / Search autocomplete
            if ($request->ajax() || $request->wantsJson()) {
                return;
            }

            // Abaikan aset statis dan rute utilitas
            if ($request->is([
                'livewire/*',
                'sanctum/*',
                '_debugbar/*',
                'storage/*',
                'master/*',
                'notifikasi/*',
                'up',
                'api/*',
                'assets/*',
                'build/*',
            ])) {
                return;
            }

            $routeName = $request->route()?->getName();
            $path = trim($request->path(), '/');

            $meta = $this->resolveActivityMeta($routeName, $path, $user);
            if ($meta === null) {
                return;
            }

            $this->logService->log(
                modul: $meta['modul'],
                aksi: $meta['aksi'],
                deskripsi: $meta['deskripsi'],
                karyawan: $user,
                isSuccess: true,
                subjectType: 'route',
                subjectId: $routeName ?: $path
            );
        } catch (Throwable) {
            // Abaikan kesalahan log agar tidak mengganggu operasional pengguna
        }
    }

    /**
     * Memetakan rute / URL ke dalam nama modul, aksi, dan deskripsi ramah baca.
     *
     * @return array{modul: string, aksi: string, deskripsi: string}|null
     */
    private function resolveActivityMeta(?string $routeName, string $path, Karyawan $user): ?array
    {
        $userName = $user->nama_karyawan ?: 'Pengguna';

        if (! $routeName) {
            if ($path === '' || $path === '/') {
                return [
                    'modul' => 'Dashboard',
                    'aksi' => 'Akses Dashboard',
                    'deskripsi' => "{$userName} membuka halaman Dashboard Utama SIPADI",
                ];
            }

            return null;
        }

        // 1. SURAT MASUK
        if ($routeName === 'surat.masuk') {
            return [
                'modul' => 'Surat Masuk',
                'aksi' => 'Buka Agenda',
                'deskripsi' => "{$userName} membuka halaman Agenda Surat Masuk",
            ];
        }
        if ($routeName === 'surat.masuk.show') {
            return [
                'modul' => 'Surat Masuk',
                'aksi' => 'Buka Rincian',
                'deskripsi' => "{$userName} membuka dan membaca rincian dokumen Surat Masuk",
            ];
        }

        // 2. DISPOSISI MASUK SURAT
        if ($routeName === 'surat.disposisi.masuk') {
            return [
                'modul' => 'Disposisi Masuk Surat',
                'aksi' => 'Buka Daftar Disposisi',
                'deskripsi' => "{$userName} membuka daftar Disposisi Masuk Surat",
            ];
        }
        if ($routeName === 'surat.disposisi.masuk.show') {
            return [
                'modul' => 'Disposisi Masuk Surat',
                'aksi' => 'Buka Lembar Disposisi',
                'deskripsi' => "{$userName} membuka lembar detail Disposisi Masuk Surat",
            ];
        }

        // 3. DISPOSISI KELUAR SURAT
        if ($routeName === 'surat.disposisi.keluar' || $routeName === 'surat.disposisi.keluar.show') {
            return [
                'modul' => 'Disposisi Keluar Surat',
                'aksi' => 'Buka Disposisi Keluar',
                'deskripsi' => "{$userName} membuka arsip Disposisi Keluar Surat",
            ];
        }

        // 4. MEMORANDUM MASUK
        if ($routeName === 'memorandum.masuk') {
            return [
                'modul' => 'Memorandum Masuk',
                'aksi' => 'Buka Agenda',
                'deskripsi' => "{$userName} membuka halaman Agenda Memorandum Masuk",
            ];
        }
        if ($routeName === 'memorandum.masuk.show') {
            return [
                'modul' => 'Memorandum Masuk',
                'aksi' => 'Buka Rincian',
                'deskripsi' => "{$userName} membuka dan membaca rincian naskah Memorandum Masuk",
            ];
        }

        // 5. DISPOSISI MASUK MEMORANDUM
        if ($routeName === 'memorandum.disposisi.masuk') {
            return [
                'modul' => 'Disposisi Masuk Memorandum',
                'aksi' => 'Buka Daftar Disposisi',
                'deskripsi' => "{$userName} membuka daftar Disposisi Masuk Memorandum",
            ];
        }
        if ($routeName === 'memorandum.disposisi.detail.show') {
            return [
                'modul' => 'Disposisi Masuk Memorandum',
                'aksi' => 'Buka Lembar Disposisi',
                'deskripsi' => "{$userName} membuka lembar detail Disposisi Memorandum",
            ];
        }

        // 6. DISPOSISI KELUAR MEMORANDUM
        if ($routeName === 'memorandum.disposisi.keluar' || $routeName === 'memorandum.disposisi.keluar.show') {
            return [
                'modul' => 'Disposisi Keluar Memorandum',
                'aksi' => 'Buka Disposisi Keluar',
                'deskripsi' => "{$userName} membuka arsip Disposisi Keluar Memorandum",
            ];
        }

        // 7. SURAT KELUAR & MEMORANDUM KELUAR (AGENDA)
        if ($routeName === 'surat.keluar') {
            return [
                'modul' => 'Surat Keluar',
                'aksi' => 'Buka Agenda',
                'deskripsi' => "{$userName} membuka Agenda Surat Keluar",
            ];
        }
        if ($routeName === 'surat.keluar.show') {
            return [
                'modul' => 'Surat Keluar',
                'aksi' => 'Buka Rincian',
                'deskripsi' => "{$userName} membuka rincian naskah Surat Keluar",
            ];
        }
        if ($routeName === 'memorandum.keluar') {
            return [
                'modul' => 'Memorandum Keluar',
                'aksi' => 'Buka Agenda',
                'deskripsi' => "{$userName} membuka Agenda Memorandum Keluar",
            ];
        }
        if ($routeName === 'memorandum.keluar.show') {
            return [
                'modul' => 'Memorandum Keluar',
                'aksi' => 'Buka Rincian',
                'deskripsi' => "{$userName} membuka rincian naskah Memorandum Keluar",
            ];
        }

        // 8. TEMBUSAN SURAT & MEMO
        if (str_starts_with($routeName, 'surat.tembusan.')) {
            return [
                'modul' => 'Tembusan Surat',
                'aksi' => 'Buka Tembusan',
                'deskripsi' => "{$userName} membuka daftar Tembusan Dokumen Surat",
            ];
        }
        if (str_starts_with($routeName, 'memorandum.tembusan.')) {
            return [
                'modul' => 'Tembusan Memorandum',
                'aksi' => 'Buka Tembusan',
                'deskripsi' => "{$userName} membuka daftar Tembusan Dokumen Memorandum",
            ];
        }

        // 9. KOTAK PROSES
        if (str_starts_with($routeName, 'kotakproses.memorandum.')) {
            $stage = str_replace('kotakproses.memorandum.', '', $routeName);
            return [
                'modul' => 'Kotak Proses Memorandum',
                'aksi' => 'Akses Kotak Proses',
                'deskripsi' => "{$userName} membuka Kotak Proses Memorandum tahap " . ucfirst($stage),
            ];
        }
        if (str_starts_with($routeName, 'kotakproses.suratkeluar.')) {
            $stage = str_replace('kotakproses.suratkeluar.', '', $routeName);
            return [
                'modul' => 'Kotak Proses Surat Keluar',
                'aksi' => 'Akses Kotak Proses',
                'deskripsi' => "{$userName} membuka Kotak Proses Surat Keluar tahap " . ucfirst($stage),
            ];
        }
        if (str_starts_with($routeName, 'kotakproses.surattugas.')) {
            return [
                'modul' => 'Kotak Proses Surat Tugas',
                'aksi' => 'Akses Kotak Proses',
                'deskripsi' => "{$userName} membuka Kotak Proses Surat Tugas",
            ];
        }
        if ($routeName === 'memorandum.pemeriksa') {
            return [
                'modul' => 'Kotak Proses Memorandum',
                'aksi' => 'Akses Persetujuan',
                'deskripsi' => "{$userName} membuka daftar persetujuan pemeriksa Memorandum",
            ];
        }

        // 10. REKAM NASKAH BARU
        if (str_starts_with($routeName, 'rekam.memorandum.')) {
            return [
                'modul' => 'Rekam Naskah',
                'aksi' => 'Perekaman Memorandum',
                'deskripsi' => "{$userName} membuka form pembuatan Memorandum baru",
            ];
        }
        if (str_starts_with($routeName, 'rekam.suratkeluar.')) {
            return [
                'modul' => 'Rekam Naskah',
                'aksi' => 'Perekaman Surat Keluar',
                'deskripsi' => "{$userName} membuka form pembuatan Surat Keluar baru",
            ];
        }

        // 11. ARSIP SIPADI
        if (str_starts_with($routeName, 'arsip.')) {
            return [
                'modul' => 'Arsip SiPadi',
                'aksi' => 'Akses Kearsipan',
                'deskripsi' => "{$userName} membuka halaman Kearsipan Digital SIPADI",
            ];
        }

        // 12. PEMBATALAN DOKUMEN (MENU BATAL)
        if (str_starts_with($routeName, 'batal.')) {
            return [
                'modul' => 'Pembatalan Dokumen',
                'aksi' => 'Akses Arsip Batal',
                'deskripsi' => "{$userName} membuka daftar dokumen yang dibatalkan",
            ];
        }

        // 13. DASHBOARD UTAMA
        if ($routeName === 'dashboard') {
            return [
                'modul' => 'Dashboard',
                'aksi' => 'Akses Dashboard',
                'deskripsi' => "{$userName} membuka Dashboard Utama SIPADI",
            ];
        }

        // 14. SUPERADMIN PAGES (KECUALI ACTIVITY LOG SENDIRI AGAR TIDAK LOG-LOOP)
        if ($routeName === 'superadmin.activity-log.index') {
            return null; // Sudah di-handle controller
        }
        if ($routeName === 'superadmin.monitoring-login.index') {
            return null; // Sudah di-handle controller
        }
        if ($routeName === 'superadmin.dashboard' || $routeName === 'superadmin.manage') {
            return [
                'modul' => 'Pengaturan Sistem',
                'aksi' => 'Akses Data Master',
                'deskripsi' => "{$userName} membuka halaman Kelola Data Master SIPADI",
            ];
        }
        if ($routeName === 'superadmin.konfigurasi-sistem.index') {
            return [
                'modul' => 'Pengaturan Sistem',
                'aksi' => 'Buka Konfigurasi Sistem',
                'deskripsi' => "{$userName} membuka halaman Konfigurasi Sistem & Versi Rilis",
            ];
        }
        if ($routeName === 'superadmin.suara-notifikasi.index') {
            return [
                'modul' => 'Pengaturan Sistem',
                'aksi' => 'Buka Suara Notifikasi',
                'deskripsi' => "{$userName} membuka pengaturan Suara Notifikasi",
            ];
        }
        if ($routeName === 'superadmin.pengkinian-kontak.index') {
            return [
                'modul' => 'Pengaturan Sistem',
                'aksi' => 'Buka Pengkinian Kontak',
                'deskripsi' => "{$userName} membuka pengaturan Pengkinian Kontak",
            ];
        }

        return null;
    }
}
