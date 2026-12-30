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

Route::middleware('auth')->prefix('kuota-backdate')->name('kuota-backdate.')->group(function () {
    Route::get('history/data', [HistoryKuotaBackdateController::class, 'data'])
        ->name('history.data');
    Route::get('history/export', [HistoryKuotaBackdateController::class, 'export'])
        ->name('history.export');
    Route::get('history', [HistoryKuotaBackdateController::class, 'index'])
        ->name('history.index');

    Route::get('memorandum/export', [KuotaMemorandumController::class, 'export'])
        ->name('memorandum.export');
    Route::get('memorandum', [KuotaMemorandumController::class, 'index'])
        ->name('memorandum.index');
    Route::post('memorandum/tambah', [KuotaMemorandumController::class, 'tambah'])
        ->name('memorandum.tambah');
    Route::post('memorandum/kurang', [KuotaMemorandumController::class, 'kurang'])
        ->name('memorandum.kurang');
    Route::post('memorandum/reset', [KuotaMemorandumController::class, 'reset'])
        ->name('memorandum.reset');

    Route::get('surat-keluar/export', [KuotaSuratKeluarController::class, 'export'])
        ->name('surat-keluar.export');
    Route::get('surat-keluar', [KuotaSuratKeluarController::class, 'index'])
        ->name('surat-keluar.index');
    Route::post('surat-keluar/tambah', [KuotaSuratKeluarController::class, 'tambah'])
        ->name('surat-keluar.tambah');
    Route::post('surat-keluar/kurang', [KuotaSuratKeluarController::class, 'kurang'])
        ->name('surat-keluar.kurang');
    Route::post('surat-keluar/reset', [KuotaSuratKeluarController::class, 'reset'])
        ->name('surat-keluar.reset');

    Route::get('surat-masuk/export', [KuotaSuratMasukController::class, 'export'])
        ->name('surat-masuk.export');
    Route::get('surat-masuk', [KuotaSuratMasukController::class, 'index'])
        ->name('surat-masuk.index');
    Route::post('surat-masuk/tambah', [KuotaSuratMasukController::class, 'tambah'])
        ->name('surat-masuk.tambah');
    Route::post('surat-masuk/kurang', [KuotaSuratMasukController::class, 'kurang'])
        ->name('surat-masuk.kurang');
    Route::post('surat-masuk/reset', [KuotaSuratMasukController::class, 'reset'])
        ->name('surat-masuk.reset');
});

Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/superadmin', [SuperAdminController::class, 'index'])
        ->name('superadmin.dashboard');
    Route::get('/superadmin/chart-tren', [SuperAdminController::class, 'chartTren'])
        ->name('superadmin.chart-tren');
    Route::get('/superadmin/chart-jenis', [SuperAdminController::class, 'chartJenis'])
        ->name('superadmin.chart-jenis');
    Route::get('/superadmin/manage', [SuperAdminController::class, 'manage'])
        ->name('superadmin.manage');
    Route::get('/superadmin/pengkinian-kontak', [SuperAdminController::class, 'pengkinianKontakIndex'])
        ->name('superadmin.pengkinian-kontak.index');
    Route::post('/superadmin/pengkinian-kontak/toggle', [SuperAdminController::class, 'pengkinianKontakToggle'])
        ->name('superadmin.pengkinian-kontak.toggle');
    Route::get('/superadmin/suara-notifikasi', [SuperAdminController::class, 'suaraNotifikasiIndex'])
        ->name('superadmin.suara-notifikasi.index');
    Route::post('/superadmin/suara-notifikasi', [SuperAdminController::class, 'suaraNotifikasiUpdate'])
        ->name('superadmin.suara-notifikasi.update');
    Route::get('/superadmin/perlu-perhatian', [SuperAdminController::class, 'perluPerhatian'])
        ->name('superadmin.perlu-perhatian.index');
    Route::get('/superadmin/monitoring-login', [MonitoringLoginController::class, 'index'])
        ->name('superadmin.monitoring-login.index');
    Route::get('/superadmin/activity-log', [UserActivityLogController::class, 'index'])
        ->name('superadmin.activity-log.index');

    Route::middleware('superadmin')->group(function () {
        Route::post('/superadmin/monitoring-login/unlock', [MonitoringLoginController::class, 'unlock'])
            ->name('superadmin.monitoring-login.unlock');
        Route::get('/superadmin/konfigurasi-sistem', [\App\Http\Controllers\Superadmin\SystemVersionController::class, 'index'])
            ->name('superadmin.konfigurasi-sistem.index');
        Route::post('/superadmin/konfigurasi-sistem', [\App\Http\Controllers\Superadmin\SystemVersionController::class, 'update'])
            ->name('superadmin.konfigurasi-sistem.update');
        Route::get('/superadmin/konfigurasi-sistem/manajemen-modul', [\App\Http\Controllers\Superadmin\ModuleLifecycleController::class, 'index'])
            ->name('superadmin.manajemen-modul.index');
        Route::post('/superadmin/konfigurasi-sistem/manajemen-modul', [\App\Http\Controllers\Superadmin\ModuleLifecycleController::class, 'update'])
            ->name('superadmin.manajemen-modul.update');
        Route::post('/superadmin/activity-log/prune', [UserActivityLogController::class, 'prune'])
            ->name('superadmin.activity-log.prune');
    });

    Route::prefix('dashboard-alerts')->name('superadmin.dashboard-alerts.')->group(function () {
        Route::get('/', [DashboardAlertController::class, 'index'])
            ->name('index');
        Route::get('/create', [DashboardAlertController::class, 'create'])
            ->name('create');
        Route::post('/', [DashboardAlertController::class, 'store'])
            ->name('store');
        Route::get('/{dashboardAlert}/edit', [DashboardAlertController::class, 'edit'])
            ->name('edit');
        Route::put('/{dashboardAlert}', [DashboardAlertController::class, 'update'])
            ->name('update');
        Route::delete('/{dashboardAlert}', [DashboardAlertController::class, 'destroy'])
            ->middleware('superadmin')
            ->name('destroy');
    });

    Route::prefix('direktorat')->name('direktorat.')->group(function () {
        Route::get('/export', [DirektoratController::class, 'export'])
            ->name('export');
        Route::get('/', [DirektoratController::class, 'index'])
            ->name('index');
        Route::get('/create', [DirektoratController::class, 'create'])
            ->name('create');
        Route::post('/', [DirektoratController::class, 'store'])
            ->name('store');
        Route::get('/{direktorat}/edit', [DirektoratController::class, 'edit'])
            ->name('edit');
        Route::put('/{direktorat}', [DirektoratController::class, 'update'])
            ->name('update');
    });

    Route::prefix('level-jabatan')->name('level-jabatan.')->group(function () {
        Route::get('/export', [LevelJabatanController::class, 'export'])
            ->name('export');
        Route::get('/', [LevelJabatanController::class, 'index'])
            ->name('index');
        Route::get('/create', [LevelJabatanController::class, 'create'])
            ->name('create');
        Route::post('/', [LevelJabatanController::class, 'store'])
            ->name('store');
        Route::get('/{levelJabatan}/edit', [LevelJabatanController::class, 'edit'])
            ->name('edit');
        Route::put('/{levelJabatan}', [LevelJabatanController::class, 'update'])
            ->name('update');
    });

    Route::prefix('jabatan')->name('jabatan.')->group(function () {
        Route::get('/export', [JabatanController::class, 'export'])
            ->name('export');
        Route::get('/', [JabatanController::class, 'index'])
            ->name('index');
        Route::get('/create', [JabatanController::class, 'create'])
            ->name('create');
        Route::post('/', [JabatanController::class, 'store'])
            ->name('store');
        Route::get('/{jabatan}/edit', [JabatanController::class, 'edit'])
            ->name('edit');
        Route::put('/{jabatan}', [JabatanController::class, 'update'])
            ->name('update');
        Route::patch('/{jabatan}/status', [JabatanController::class, 'updateStatus'])
            ->name('update-status');
    });

    Route::prefix('assignment-type')->name('superadmin.assignment-type.')->group(function () {
        Route::get('/export', [AssignmentTypeController::class, 'export'])
            ->name('export');
        Route::get('/', [AssignmentTypeController::class, 'index'])
            ->name('index');
        Route::get('/create', [AssignmentTypeController::class, 'create'])
            ->name('create');
        Route::post('/', [AssignmentTypeController::class, 'store'])
            ->name('store');
        Route::get('/{assignmentType}/edit', [AssignmentTypeController::class, 'edit'])
            ->name('edit');
        Route::put('/{assignmentType}', [AssignmentTypeController::class, 'update'])
            ->name('update');
    });

    Route::redirect('/superadmin/jabatan-assignment', '/jabatan-assignment');

    Route::prefix('jabatan-assignment')->name('superadmin.jabatan-assignment.')->group(function () {
        Route::get('/export', [JabatanAssignmentController::class, 'export'])
            ->name('export');
        Route::get('/', [JabatanAssignmentController::class, 'index'])
            ->name('index');
        Route::get('/create', [JabatanAssignmentController::class, 'create'])
            ->name('create');
        Route::get('/current-holders', [JabatanAssignmentController::class, 'currentHolders'])
            ->name('current-holders');
        Route::post('/', [JabatanAssignmentController::class, 'store'])
            ->name('store');
        Route::get('/{jabatanAssignment}', [JabatanAssignmentController::class, 'show'])
            ->name('show');
        Route::get('/{jabatanAssignment}/edit', [JabatanAssignmentController::class, 'edit'])
            ->name('edit');
        Route::get('/{jabatanAssignment}/sk/preview', [JabatanAssignmentController::class, 'previewSk'])
            ->name('sk.preview');
        Route::get('/{jabatanAssignment}/sk/download', [JabatanAssignmentController::class, 'downloadSk'])
            ->name('sk.download');
        Route::put('/{jabatanAssignment}', [JabatanAssignmentController::class, 'update'])
            ->name('update');
    });

    Route::prefix('kode-jabatan')->name('kode-jabatan.')->group(function () {
        Route::get('/', [KodeJabatanController::class, 'index'])
            ->name('index');
        Route::get('/export/excel', [KodeJabatanController::class, 'exportExcel'])
            ->name('export.excel');
        Route::get('/create', [KodeJabatanController::class, 'create'])
            ->name('create');
        Route::post('/', [KodeJabatanController::class, 'store'])
            ->name('store');
        Route::get('/{kodeJabatan}/edit', [KodeJabatanController::class, 'edit'])
            ->name('edit');
        Route::put('/{kodeJabatan}', [KodeJabatanController::class, 'update'])
            ->name('update');
        Route::patch('/{kodeJabatan}/status', [KodeJabatanController::class, 'updateStatus'])
            ->name('update-status');
        Route::delete('/{kodeJabatan}', [KodeJabatanController::class, 'destroy'])
            ->middleware('superadmin')
            ->name('destroy');
    });

    Route::prefix('hirarki')->name('superadmin.hirarki.')->group(function () {
        Route::get('/export', [\App\Http\Controllers\Superadmin\HirarkiController::class, 'export'])->name('export');
        Route::get('/', [\App\Http\Controllers\Superadmin\HirarkiController::class, 'index'])->name('index');
        Route::get('/create', [\App\Http\Controllers\Superadmin\HirarkiController::class, 'create'])->name('create');
        Route::post('/', [\App\Http\Controllers\Superadmin\HirarkiController::class, 'store'])->name('store');
        Route::get('/{id}/edit', [\App\Http\Controllers\Superadmin\HirarkiController::class, 'edit'])->name('edit');
        Route::put('/{id}', [\App\Http\Controllers\Superadmin\HirarkiController::class, 'update'])->name('update');
        Route::delete('/{id}', [\App\Http\Controllers\Superadmin\HirarkiController::class, 'destroy'])
            ->middleware('superadmin')
            ->name('destroy');
    });

    Route::prefix('format-surat')->name('superadmin.format-surat.')->group(function () {
        Route::get('/export', [\App\Http\Controllers\Superadmin\FormatSuratController::class, 'export'])->name('export');
        Route::get('/', [\App\Http\Controllers\Superadmin\FormatSuratController::class, 'index'])->name('index');
        Route::get('/create', [\App\Http\Controllers\Superadmin\FormatSuratController::class, 'create'])->name('create');
        Route::post('/', [\App\Http\Controllers\Superadmin\FormatSuratController::class, 'store'])->name('store');
        Route::get('/{id}/edit', [\App\Http\Controllers\Superadmin\FormatSuratController::class, 'edit'])->name('edit');
        Route::put('/{id}', [\App\Http\Controllers\Superadmin\FormatSuratController::class, 'update'])->name('update');
        Route::delete('/{id}', [\App\Http\Controllers\Superadmin\FormatSuratController::class, 'destroy'])
            ->middleware('superadmin')
            ->name('destroy');
    });

    Route::prefix('kop-surat')->name('superadmin.kop-surat.')->group(function () {
        Route::get('/', [KopSuratController::class, 'index'])->name('index');
        Route::post('/', [KopSuratController::class, 'store'])->name('store');
        Route::patch('/{id}/activate', [KopSuratController::class, 'activate'])->name('activate');
        Route::get('/preview/{id?}', [KopSuratController::class, 'preview'])->name('preview');
    });

    Route::prefix('hak-akses')->name('superadmin.hak-akses.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Superadmin\HakAksesController::class, 'index'])->name('index');
        Route::get('/{id}/edit', [\App\Http\Controllers\Superadmin\HakAksesController::class, 'edit'])->name('edit');
        Route::put('/{id}', [\App\Http\Controllers\Superadmin\HakAksesController::class, 'update'])->name('update');
    });

    Route::prefix('workflow')->name('superadmin.workflow.')->group(function () {
        Route::get('/', [WorkflowController::class, 'index'])->name('index');
    });

    Route::prefix('akses-menu')->name('superadmin.akses-menu.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Superadmin\AksesMenuConceptController::class, 'index'])->name('index');
        Route::get('/{id}', [\App\Http\Controllers\Superadmin\AksesMenuConceptController::class, 'show'])->name('show');
    });

    Route::prefix('karyawan')->name('superadmin.karyawan.')->group(function () {
        Route::get('/export', [\App\Http\Controllers\Superadmin\KaryawanController::class, 'export'])->name('export');
        Route::get('/', [\App\Http\Controllers\Superadmin\KaryawanController::class, 'index'])->name('index');
        Route::get('/create', [\App\Http\Controllers\Superadmin\KaryawanController::class, 'create'])->name('create');
        Route::post('/', [\App\Http\Controllers\Superadmin\KaryawanController::class, 'store'])->name('store');
        Route::get('/{id}', [\App\Http\Controllers\Superadmin\KaryawanController::class, 'show'])->name('show');
        Route::get('/{id}/edit', [\App\Http\Controllers\Superadmin\KaryawanController::class, 'edit'])->name('edit');
        Route::put('/{id}', [\App\Http\Controllers\Superadmin\KaryawanController::class, 'update'])->name('update');
        Route::delete('/{id}', [\App\Http\Controllers\Superadmin\KaryawanController::class, 'destroy'])
            ->middleware('superadmin')
            ->name('destroy');
    });

    Route::prefix('perintah-disposisi')->name('perintah-disposisi.')->group(function () {
        Route::get('/', [PerintahDisposisiController::class, 'index'])
            ->name('index');
        Route::get('/export/excel', [PerintahDisposisiController::class, 'exportExcel'])
            ->name('export.excel');
        Route::get('/create', [PerintahDisposisiController::class, 'create'])
            ->name('create');
        Route::post('/', [PerintahDisposisiController::class, 'store'])
            ->name('store');
        Route::get('/{perintahDisposisi}/edit', [PerintahDisposisiController::class, 'edit'])
            ->name('edit');
        Route::put('/{perintahDisposisi}', [PerintahDisposisiController::class, 'update'])
            ->name('update');
        Route::patch('/{perintahDisposisi}/status', [PerintahDisposisiController::class, 'updateStatus'])
            ->name('update-status');
    });

    Route::prefix('kode-naskah')->name('kode-naskah.')->group(function () {
        Route::get('/', [KodeNaskahController::class, 'index'])
            ->name('index');
        Route::get('/export/excel', [KodeNaskahController::class, 'exportExcel'])
            ->name('export.excel');
        Route::get('/create', [KodeNaskahController::class, 'create'])
            ->name('create');
        Route::post('/', [KodeNaskahController::class, 'store'])
            ->name('store');
        Route::get('/{kodeNaskah}/edit', [KodeNaskahController::class, 'edit'])
            ->name('edit');
        Route::put('/{kodeNaskah}', [KodeNaskahController::class, 'update'])
            ->name('update');
        Route::patch('/{kodeNaskah}/status', [KodeNaskahController::class, 'updateStatus'])
            ->name('update-status');
    });

    Route::prefix('klasifikasi-arsip')->name('klasifikasi-arsip.')->group(function () {
        Route::get('/', [KlasifikasiArsipController::class, 'index'])
            ->name('index');
        Route::get('/export/excel', [KlasifikasiArsipController::class, 'exportExcel'])
            ->name('export.excel');
        Route::get('/create', [KlasifikasiArsipController::class, 'create'])
            ->name('create');
        Route::post('/', [KlasifikasiArsipController::class, 'store'])
            ->name('store');
        Route::get('/{klasifikasiArsip}/edit', [KlasifikasiArsipController::class, 'edit'])
            ->name('edit');
        Route::put('/{klasifikasiArsip}', [KlasifikasiArsipController::class, 'update'])
            ->name('update');
        Route::patch('/{klasifikasiArsip}/status', [KlasifikasiArsipController::class, 'updateStatus'])
            ->name('update-status');
    });

    Route::prefix('sifat-agenda')->name('sifat-agenda.')->group(function () {
        Route::get('/export', [SifatAgendaController::class, 'export'])
            ->name('export');
        Route::get('/', [SifatAgendaController::class, 'index'])
            ->name('index');
        Route::get('/create', [SifatAgendaController::class, 'create'])
            ->name('create');
        Route::post('/', [SifatAgendaController::class, 'store'])
            ->name('store');
        Route::get('/{sifatAgenda}/edit', [SifatAgendaController::class, 'edit'])
            ->name('edit');
        Route::put('/{sifatAgenda}', [SifatAgendaController::class, 'update'])
            ->name('update');
        Route::patch('/{sifatAgenda}/status', [SifatAgendaController::class, 'updateStatus'])
            ->name('update-status');
    });
});
