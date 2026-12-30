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

Route::middleware(['auth', 'jabatan.aktif'])->prefix('rekam')->group(function () {
    Route::middleware('module.access:surat_tugas,create')->group(function () {
        Route::get('surat-tugas', [RekamSuratTugasController::class, 'create'])
            ->name('rekam.surattugas.create');
        Route::post('surat-tugas', [RekamSuratTugasController::class, 'store'])
            ->name('rekam.surattugas.store');
    });
});

Route::middleware('auth')->prefix('kotakproses')->group(function () {
    Route::get('surattugas/draft', [KotakSuratTugasController::class, 'draft'])
        ->name('kotakproses.surattugas.draft');
    Route::post('surattugas/draft/{id}/kirim', [KotakSuratTugasController::class, 'kirim'])
        ->name('kotakproses.surattugas.kirim');

    Route::get('surattugas/persetujuan', [KotakSuratTugasController::class, 'persetujuan'])
        ->name('kotakproses.surattugas.persetujuan');
    Route::post('surattugas/persetujuan/{id}/approve', [KotakSuratTugasController::class, 'approvePemeriksa'])
        ->name('kotakproses.surattugas.persetujuan.approve');
    Route::post('surattugas/persetujuan/{id}/return', [KotakSuratTugasController::class, 'returnKonseptor'])
        ->name('kotakproses.surattugas.persetujuan.return');

    Route::get('surattugas/finalisasi', [KotakSuratTugasController::class, 'finalisasi'])
        ->name('kotakproses.surattugas.finalisasi');
    Route::post('surattugas/finalisasi/{id}/approve', [KotakSuratTugasController::class, 'approvePenandatangan'])
        ->name('kotakproses.surattugas.finalisasi.approve');
    Route::post('surattugas/finalisasi/{id}/return', [KotakSuratTugasController::class, 'returnKonseptor'])
        ->name('kotakproses.surattugas.finalisasi.return');
    Route::get('surattugas/{id}/cetak', [KotakSuratTugasController::class, 'cetak'])
        ->name('kotakproses.surattugas.cetak');
    Route::get('surattugas/{id}/{nomor}/cetak', [KotakSuratTugasController::class, 'cetak'])
        ->whereNumber('id')
        ->where('nomor', '[A-Za-z0-9._-]+')
        ->name('kotakproses.surattugas.cetak.slug');
    Route::get('surattugas/{id}/edit-isi', [KotakSuratTugasController::class, 'editIsi'])
        ->name('kotakproses.surattugas.editIsi');

    Route::put('surattugas/draft/{id}/perihal', [KotakSuratTugasController::class, 'updatePerihal'])
        ->name('kotakproses.surattugas.updatePerihal');
    Route::put('surattugas/draft/{id}/isi-surat', [KotakSuratTugasController::class, 'updateIsiSurat'])
        ->name('kotakproses.surattugas.updateIsiSurat');
    Route::put('surattugas/draft/{id}/kode-arsip', [KotakSuratTugasController::class, 'updateKodeArsip'])
        ->name('kotakproses.surattugas.updateKodeArsip');
    Route::put('surattugas/draft/{id}/pemeriksa', [KotakSuratTugasController::class, 'updatePemeriksa'])
        ->name('kotakproses.surattugas.updatePemeriksa');
    Route::put('surattugas/draft/{id}/penandatangan', [KotakSuratTugasController::class, 'updatePenandatangan'])
        ->name('kotakproses.surattugas.updatePenandatangan');
    Route::put('surattugas/draft/{id}/tanggal', [KotakSuratTugasController::class, 'updateTanggal'])
        ->name('kotakproses.surattugas.updateTanggal');
    Route::put('surattugas/draft/{id}/tembusan', [KotakSuratTugasController::class, 'updateTembusan'])
        ->name('kotakproses.surattugas.updateTembusan');
    Route::put('surattugas/draft/{id}/lokasi-surat', [KotakSuratTugasController::class, 'updateLokasiSurat'])
        ->name('kotakproses.surattugas.updateLokasiSurat');
    Route::put('surattugas/draft/{id}/personil', [KotakSuratTugasController::class, 'updatePersonil'])
        ->name('kotakproses.surattugas.updatePersonil');
    Route::put('surattugas/draft/{id}/lampiran-jumlah', [KotakSuratTugasController::class, 'updateLampiranJumlah'])
        ->name('kotakproses.surattugas.updateLampiranJumlah');
    Route::post('surattugas/draft/{id}/lampiran-file', [KotakSuratTugasController::class, 'storeLampiranFile'])
        ->name('kotakproses.surattugas.lampiran.store');
    Route::delete('surattugas/draft/{id}/lampiran/{filename}', [KotakSuratTugasController::class, 'destroyLampiranFile'])
        ->name('kotakproses.surattugas.lampiran.destroy');

    Route::post('surattugas/{id}/batalkan', [KotakSuratTugasController::class, 'batalkan'])
        ->name('kotakproses.surattugas.batalkan');
    Route::get('surattugas/status', [KotakSuratTugasController::class, 'status'])
        ->name('kotakproses.surattugas.status');
    Route::get('surattugas/status/export/excel', [KotakSuratTugasController::class, 'exportStatusExcel'])
        ->name('kotakproses.surattugas.status.export.excel');
    Route::get('surattugas/status/export/zip', [KotakSuratTugasController::class, 'exportStatusZip'])
        ->name('kotakproses.surattugas.status.export.zip');
    Route::get('surattugas/{id}/lampiran-zip', [KotakSuratTugasController::class, 'downloadLampiranZip'])
        ->name('kotakproses.surattugas.lampiran.zip');
    Route::get('surattugas/{id}', [KotakSuratTugasController::class, 'show'])
        ->name('kotakproses.surattugas.show');
});
