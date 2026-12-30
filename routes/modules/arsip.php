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

Route::middleware('auth')->prefix('batal')->group(function () {
    Route::get('memorandum', [BatalController::class, 'memorandum'])
        ->name('batal.memorandum');
    Route::get('surat-keluar', [BatalController::class, 'suratKeluar'])
        ->name('batal.suratkeluar');
    Route::get('surat-tugas', [BatalController::class, 'suratTugas'])
        ->name('batal.surattugas');
});

Route::middleware('auth')->prefix('arsip')->group(function () {
    Route::get('sipadi', [ArsipSipadiController::class, 'index'])
        ->name('arsip.sipadi');
    Route::get('sipadi/{direktorat}', [ArsipSipadiController::class, 'show'])
        ->name('arsip.sipadi.show');
    Route::post('sipadi/file/{file}/preview', [ArsipSipadiController::class, 'previewFile'])
        ->middleware('throttle:10,1')
        ->name('arsip.sipadi.file.preview');
    Route::post('sipadi/file/{file}/download', [ArsipSipadiController::class, 'downloadFile'])
        ->middleware('throttle:10,1')
        ->name('arsip.sipadi.file.download');
    Route::post('sipadi/file/{arsip}/download-zip', [ArsipSipadiController::class, 'downloadZip'])
        ->middleware('throttle:10,1')
        ->name('arsip.sipadi.file.download-zip');
    Route::get('memorandum', fn () => redirect()->route('arsip.sipadi.show', ['direktorat' => 'utama']))
        ->name('arsip.memorandum');
    Route::get('surat-keluar', [ArsipController::class, 'suratKeluar'])
        ->name('arsip.suratkeluar');
    Route::get('surat-masuk', [ArsipController::class, 'suratMasuk'])
        ->name('arsip.suratmasuk');
    Route::get('surat-tugas', [ArsipController::class, 'suratTugas'])
        ->name('arsip.surattugas');
});

Route::middleware('auth')->prefix('arsip-tes')->name('arsip-tes.')->group(function () {
    Route::get('/sipadi', [ArsipSipadiController::class, 'index'])
        ->name('sipadi');
    Route::get('/sipadi/{direktorat}', [ArsipSipadiController::class, 'show'])
        ->name('sipadi.show');
    Route::post('/sipadi/file/{file}/preview', [ArsipSipadiController::class, 'previewFile'])
        ->middleware('throttle:10,1')
        ->name('sipadi.file.preview');
    Route::post('/sipadi/file/{file}/download', [ArsipSipadiController::class, 'downloadFile'])
        ->middleware('throttle:10,1')
        ->name('sipadi.file.download');
    Route::post('/sipadi/file/{arsip}/download-zip', [ArsipSipadiController::class, 'downloadZip'])
        ->middleware('throttle:10,1')
        ->name('sipadi.file.download-zip');
    Route::get('/legacy-nadira', [ArsipTesController::class, 'indexLegacyNadira'])
        ->name('legacy-nadira');
    Route::get('/legacy-nadira/{direktorat}', [ArsipTesController::class, 'showLegacyNadira'])
        ->name('legacy-nadira.show');
});
