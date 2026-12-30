<?php

use App\Http\Controllers\Arsip\ArsipSipadiController;
use App\Http\Controllers\ArsipController;
use App\Http\Controllers\ArsipTes\ArsipTesController;
use App\Http\Controllers\AssignmentSelectionController;
use App\Http\Controllers\BatalController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Dev\PagedPreviewController;
use App\Http\Controllers\Direktorat\DirektoratController;
use App\Http\Controllers\DokumenFinalVerificationController;
use App\Http\Controllers\Jabatan\JabatanController;
use App\Http\Controllers\KlasifikasiArsip\KlasifikasiArsipController;
use App\Http\Controllers\KodeJabatan\KodeJabatanController;
use App\Http\Controllers\KodeNaskah\KodeNaskahController;
use App\Http\Controllers\Kotakproses\Memorandum\MemoApprovalController;
use App\Http\Controllers\Kotakproses\MemorandumController as KotakMemoController;
use App\Http\Controllers\Kotakproses\SuratKeluarController as KotakSuratController;
use App\Http\Controllers\Kotakproses\SuratMasukController as KotakSuratMasukController;
use App\Http\Controllers\Kotakproses\SuratTugasController as KotakSuratTugasController;
use App\Http\Controllers\KuotaBackdate\HistoryKuotaBackdateController;
use App\Http\Controllers\KuotaBackdate\KuotaMemorandumController;
use App\Http\Controllers\KuotaBackdate\KuotaSuratKeluarController;
use App\Http\Controllers\KuotaBackdate\KuotaSuratMasukController;
use App\Http\Controllers\LevelJabatan\LevelJabatanController;
use App\Http\Controllers\Memorandum\DisposisiMemoController;
use App\Http\Controllers\Memorandum\MemorandumController as MemoController;
use App\Http\Controllers\Mobile\NotificationFeedController;
use App\Http\Controllers\Mobile\RegisterFcmController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PerintahDisposisi\PerintahDisposisiController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Rekam\RekamMemorandumController;
use App\Http\Controllers\Rekam\RekamSuratKeluarController;
use App\Http\Controllers\Rekam\RekamSuratMasukController;
use App\Http\Controllers\Rekam\RekamSuratTugasController;
use App\Http\Controllers\SifatAgenda\SifatAgendaController;
use App\Http\Controllers\Superadmin\AssignmentTypeController;
use App\Http\Controllers\Superadmin\DashboardAlertController;
use App\Http\Controllers\Superadmin\JabatanAssignmentController;
use App\Http\Controllers\Superadmin\KopSuratController;
use App\Http\Controllers\Superadmin\MonitoringLoginController;
use App\Http\Controllers\Superadmin\UserActivityLogController;
use App\Http\Controllers\Superadmin\WorkflowController;
use App\Http\Controllers\SuperAdminController;
use App\Http\Controllers\Surat\DisposisiController as SuratDisposisiController;
use App\Http\Controllers\Surat\SuratController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

Route::get('verifikasi/dokumen-final/{jenis}/{id}', DokumenFinalVerificationController::class)
    ->middleware('signed')
    ->where('jenis', 'surat-keluar|memorandum|surat-tugas|nota-dinas')
    ->whereNumber('id')
    ->name('verifikasi.dokumen-final');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/pilih-assignment', [AssignmentSelectionController::class, 'index'])
        ->name('assignment.select');
    Route::post('/pilih-assignment', [AssignmentSelectionController::class, 'store'])
        ->name('assignment.select.store');

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    Route::post('/dashboard/dismiss-verifikasi-kontak', [DashboardController::class, 'dismissVerifikasiKontak'])
        ->name('dashboard.dismiss-verifikasi-kontak');

    Route::get('/dashboard-old', [DashboardController::class, 'oldIndex'])
        ->name('dashboard.old');

    Route::get('/search/global', [\App\Http\Controllers\GlobalSearchController::class, 'search'])
        ->name('search.global');
});

Route::middleware('auth')->group(function () {

    Route::get('/dev/paged-preview', PagedPreviewController::class)
        ->name('dev.paged-preview');

    Route::get('/realtime-config', function () {
        request()->session()->reflash();

        $scheme = request()->isSecure() ? 'https' : 'http';
        $realtimeEnabled = (bool) config('sipadi.realtime_enabled', false);
        $reverbKey = (string) config('broadcasting.connections.reverb.key', '');

        $reverbHost = (string) config('broadcasting.connections.reverb.options.host', '');
        $reverbPort = (int) config('broadcasting.connections.reverb.options.port', 443);
        // For browser, use Reverb port directly (assumes no nginx WebSocket proxy)
        $port = $reverbPort;
        $healthTimeoutSeconds = 0.3;
        $isReverbReachable = false;

        if ($realtimeEnabled && $reverbKey !== '' && $reverbHost !== '' && $reverbPort > 0) {
            try {
                $connection = @fsockopen($reverbHost, $reverbPort, $errno, $errstr, $healthTimeoutSeconds);

                if (is_resource($connection)) {
                    fclose($connection);
                    $isReverbReachable = true;
                }
            } catch (\Throwable $e) {
                $isReverbReachable = false;
            }
        }

        return response()->json([
            'enabled' => $realtimeEnabled && $reverbKey !== '' && $isReverbReachable,
            'key' => $reverbKey,
            'host' => request()->getHost(),
            'scheme' => $scheme,
            'port' => $port,
        ]);
    })->name('realtime-config');

    Route::post('/mobile/register-fcm', RegisterFcmController::class)
        ->name('mobile.register-fcm');

    Route::post('/mobile/device-token', [RegisterFcmController::class, 'store'])
        ->name('mobile.device-token.store');

    Route::delete('/mobile/device-token', [RegisterFcmController::class, 'destroy'])
        ->name('mobile.device-token.destroy');

    Route::get('/notifications', NotificationFeedController::class)
        ->name('notifications.index');

    Route::get('/mobile/notifications', NotificationFeedController::class)
        ->name('mobile.notifications.index');

    Route::get('/notifications/count', NotificationController::class)
        ->name('notifications.count');

    Route::get('/mobile/notifications/count', NotificationController::class)
        ->name('mobile.notifications.count');

    Route::get('/mobile/dashboard-summary', [\App\Http\Controllers\Mobile\MobileApiController::class, 'dashboardSummary'])
        ->name('mobile.dashboard-summary');

    Route::get('/mobile/profile', [\App\Http\Controllers\Mobile\MobileApiController::class, 'profile'])
        ->name('mobile.profile');

    Route::post('/mobile/profile/photo', [\App\Http\Controllers\Mobile\MobileApiController::class, 'updateFotoProfil'])
        ->name('mobile.profile.photo');

    Route::post('/mobile/profile/password', [\App\Http\Controllers\Mobile\MobileApiController::class, 'updatePassword'])
        ->name('mobile.profile.password');

    Route::post('/mobile/profile/phone', [\App\Http\Controllers\Mobile\MobileApiController::class, 'updateNoHp'])
        ->name('mobile.profile.phone');

    Route::get('/mobile/assignments', [\App\Http\Controllers\Mobile\MobileApiController::class, 'assignments'])
        ->name('mobile.assignments');

    Route::post('/mobile/assignments/select', [\App\Http\Controllers\Mobile\MobileApiController::class, 'selectAssignment'])
        ->name('mobile.assignments.select');

    Route::get('/mobile/surat-masuk', [\App\Http\Controllers\Mobile\MobileApiController::class, 'indexSuratMasuk'])
        ->name('mobile.surat-masuk.index');

    Route::get('/mobile/surat-keluar', [\App\Http\Controllers\Mobile\MobileApiController::class, 'indexSuratKeluar'])
        ->name('mobile.surat-keluar.index');

    Route::get('/mobile/disposisi', [\App\Http\Controllers\Mobile\MobileApiController::class, 'indexDisposisi'])
        ->name('mobile.disposisi.index');

    Route::get('/mobile/memorandum', [\App\Http\Controllers\Mobile\MobileApiController::class, 'indexMemorandum'])
        ->name('mobile.memorandum.index');

    Route::get('suratkeluar/{id}', [KotakSuratController::class, 'show'])
        ->name('suratkeluar.show');

    Route::get('suratkeluar/{id}/edit-isi', [KotakSuratController::class, 'editIsi'])
        ->name('suratkeluar.edit.isi');

    Route::post('suratkeluar/{id}/update-isi', [KotakSuratController::class, 'updateIsi'])
        ->name('suratkeluar.update.isi');

    Route::post('suratkeluar/{id}/upload-signed', [KotakSuratController::class, 'uploadSigned'])
        ->name('suratkeluar.upload.signed');

    Route::get('suratkeluar/{id}/upload-signed', [KotakSuratController::class, 'uploadSignedForm'])
        ->name('suratkeluar.upload.signed.form');

    Route::get('suratkeluar/{id}/signed-file', [KotakSuratController::class, 'previewSigned'])
        ->name('suratkeluar.signed.preview');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::put('/profil/password', [ProfilController::class, 'updatePassword'])->name('profil.updatePassword');
    Route::put('/profil/no-hp', [ProfilController::class, 'updateNoHp'])->name('profil.updateNoHp');
    Route::post('/profil/suara-notifikasi', [ProfilController::class, 'updateSuaraNotifikasi'])->name('profil.updateSuara');
    Route::get('/profil/foto', [ProfilController::class, 'editFotoProfil'])->name('profil.foto.edit');
    Route::post('/profil/foto', [ProfilController::class, 'updateFotoProfil'])->name('profil.foto.update');
});

require __DIR__.'/modules/surat.php';
require __DIR__.'/modules/surat_tugas.php';
require __DIR__.'/modules/memorandum.php';
require __DIR__.'/modules/nota_dinas.php';
require __DIR__.'/modules/naskah_dinas.php';
require __DIR__.'/modules/arsip.php';
require __DIR__.'/modules/admin.php';
require __DIR__.'/auth.php';
