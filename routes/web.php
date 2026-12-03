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
    ->where('jenis', 'surat-keluar|memorandum|surat-tugas')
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

Route::middleware(['auth', 'jabatan.aktif'])->prefix('rekam')->group(function () {
    Route::get('memorandum', [RekamMemorandumController::class, 'create'])
        ->name('rekam.memorandum.create');
    Route::post('memorandum', [RekamMemorandumController::class, 'store'])
        ->name('rekam.memorandum.store');

    Route::get('surat-tugas', [RekamSuratTugasController::class, 'create'])
        ->name('rekam.surattugas.create');
    Route::post('surat-tugas', [RekamSuratTugasController::class, 'store'])
        ->name('rekam.surattugas.store');

    Route::get('surat-keluar', [RekamSuratKeluarController::class, 'create'])
        ->name('rekam.suratkeluar.create');
    Route::post('surat-keluar', [RekamSuratKeluarController::class, 'store'])
        ->name('rekam.suratkeluar.store');

    Route::get('surat-masuk', [RekamSuratMasukController::class, 'create'])
        ->name('rekam.suratmasuk.create');
    Route::post('surat-masuk', [RekamSuratMasukController::class, 'store'])
        ->name('rekam.suratmasuk.store');
});

Route::middleware('auth')->prefix('surat')->group(function () {
    Route::get('masuk/{suratMasuk}/lampiran/{lampiran}', [SuratController::class, 'previewLampiranMasuk'])
        ->name('surat.masuk.lampiran.preview');
    Route::get('masuk/{suratMasuk}/lampiran-zip', [SuratController::class, 'downloadLampiranZip'])
        ->name('surat.masuk.lampiran.zip');
    Route::get('tembusan/masuk/{suratMasuk}/lampiran-zip', [SuratController::class, 'downloadLampiranZip'])
        ->name('surat.tembusan.masuk.lampiran.zip');
    Route::get('keluar/{id}/lampiran-zip', [SuratController::class, 'downloadKeluarLampiranZip'])
        ->name('surat.keluar.lampiran.zip');
    Route::get('tembusan/keluar/{id}/lampiran-zip', [SuratController::class, 'downloadKeluarLampiranZip'])
        ->name('surat.tembusan.keluar.lampiran.zip');
});

Route::middleware('auth')->prefix('kotakproses')->group(function () {

    Route::get('surat-masuk/status', [KotakSuratMasukController::class, 'status'])
        ->name('kotakproses.suratmasuk.status');

    Route::get('surat-masuk/{suratMasuk}', [KotakSuratMasukController::class, 'show'])
        ->name('kotakproses.suratmasuk.show');
    Route::get('surat-masuk/{suratMasuk}/surat-tugas-lampiran/{filename}', [KotakSuratMasukController::class, 'previewSuratTugasLampiran'])
        ->where('filename', '.*')
        ->name('kotakproses.suratmasuk.surat-tugas-lampiran');

    Route::get('suratkeluar/draft', [KotakSuratController::class, 'draft'])
        ->name('kotakproses.suratkeluar.draft');

    Route::get('suratkeluar/revisi', [KotakSuratController::class, 'revisi'])
        ->name('kotakproses.suratkeluar.revisi');

    Route::get('suratkeluar/draft/{id}', [KotakSuratController::class, 'show'])
        ->name('kotakproses.suratkeluar.show');

    Route::get('suratkeluar/draft/{id}/candidates', [KotakSuratController::class, 'candidates'])
        ->name('kotakproses.suratkeluar.candidates');

    Route::get('suratkeluar/draft/{id}/edit', [KotakSuratController::class, 'edit'])
        ->name('kotakproses.suratkeluar.edit');

    Route::put('suratkeluar/draft/{id}', [KotakSuratController::class, 'update'])
        ->name('kotakproses.suratkeluar.update');

    Route::put('suratkeluar/draft/{id}/tujuan', [KotakSuratController::class, 'updateTujuan'])
        ->name('kotakproses.suratkeluar.updateTujuan');

    Route::put('suratkeluar/draft/{id}/tujuan-urutan', [KotakSuratController::class, 'updateTujuanUrutan'])
        ->name('kotakproses.suratkeluar.updateTujuanUrutan');

    Route::put('suratkeluar/draft/{id}/tembusan', [KotakSuratController::class, 'updateTembusan'])
        ->name('kotakproses.suratkeluar.updateTembusan');

    Route::put('suratkeluar/draft/{id}/tembusan-urutan', [KotakSuratController::class, 'updateTembusanUrutan'])
        ->name('kotakproses.suratkeluar.updateTembusanUrutan');

    Route::put('suratkeluar/draft/{id}/sifat', [KotakSuratController::class, 'updateSifat'])
        ->name('kotakproses.suratkeluar.updateSifat');

    Route::put('suratkeluar/draft/{id}/perihal', [KotakSuratController::class, 'updatePerihal'])
        ->name('kotakproses.suratkeluar.updatePerihal');

    Route::put('suratkeluar/draft/{id}/pemeriksa', [KotakSuratController::class, 'updatePemeriksa'])
        ->name('kotakproses.suratkeluar.updatePemeriksa');

    Route::put('suratkeluar/draft/{id}/pemeriksa-urutan', [KotakSuratController::class, 'updatePemeriksaUrutan'])
        ->name('kotakproses.suratkeluar.updatePemeriksaUrutan');

    Route::put('suratkeluar/draft/{id}/penandatangan', [KotakSuratController::class, 'updatePenandatangan'])
        ->name('kotakproses.suratkeluar.updatePenandatangan');

    Route::put('suratkeluar/draft/{id}/kodenaskah', [KotakSuratController::class, 'updateKodenaskah'])
        ->name('kotakproses.suratkeluar.updateKodenaskah');

    Route::put('suratkeluar/draft/{id}/penandatangan-lain', [KotakSuratController::class, 'updatePenandatanganLain'])
        ->name('kotakproses.suratkeluar.updatePenandatanganLain');

    Route::put('suratkeluar/draft/{id}/alamat-tujuan', [KotakSuratController::class, 'updateAlamatTujuan'])
        ->name('kotakproses.suratkeluar.updateAlamatTujuan');

    Route::put('suratkeluar/draft/{id}/nama-tempat', [KotakSuratController::class, 'updateNamaTempatTujuan'])
        ->name('kotakproses.suratkeluar.updateNamaTempatTujuan');

    Route::put('suratkeluar/draft/{id}/kota-tujuan', [KotakSuratController::class, 'updateKotaTujuan'])
        ->name('kotakproses.suratkeluar.updateKotaTujuan');

    Route::post('suratkeluar/draft/{id}/catatan', [KotakSuratController::class, 'storeCatatan'])
        ->name('kotakproses.suratkeluar.storeCatatan');

    Route::post('suratkeluar/draft/{id}/kirim', [KotakSuratController::class, 'kirim'])
        ->name('kotakproses.suratkeluar.kirim');

    Route::put('suratkeluar/draft/{id}/batalkan', [KotakSuratController::class, 'batalkan'])
        ->name('kotakproses.suratkeluar.batalkan');

    Route::put('suratkeluar/final/{id}/batalkan', [KotakSuratController::class, 'batalkanFinal'])
        ->name('kotakproses.suratkeluar.batalkanFinal');

    Route::get('suratkeluar/draft/{id}/cetak', [KotakSuratController::class, 'cetak'])
        ->name('kotakproses.suratkeluar.cetak');

    Route::get('suratkeluar/persetujuan', [KotakSuratController::class, 'persetujuan'])
        ->name('kotakproses.suratkeluar.persetujuan');

    Route::post('suratkeluar/persetujuan/{id}/approve', [KotakSuratController::class, 'approvePemeriksa'])
        ->name('kotakproses.suratkeluar.persetujuan.approve');

    Route::post('suratkeluar/persetujuan/{id}/return', [KotakSuratController::class, 'returnKonseptor'])
        ->name('kotakproses.suratkeluar.persetujuan.return');

    Route::get('suratkeluar/finalisasi', [KotakSuratController::class, 'finalisasi'])
        ->name('kotakproses.suratkeluar.finalisasi');

    Route::post('suratkeluar/finalisasi/{id}/approve', [KotakSuratController::class, 'approvePenandatangan'])
        ->name('kotakproses.suratkeluar.penandatangan.approve');

    Route::get('suratkeluar/status', [KotakSuratController::class, 'status'])
        ->name('kotakproses.suratkeluar.status');
    Route::get('suratkeluar/status/export/excel', [KotakSuratController::class, 'exportStatusExcel'])
        ->name('kotakproses.suratkeluar.status.export.excel');

    Route::get('suratkeluar/draft/{id}/lampiran/{lampiranId}', [KotakSuratController::class, 'previewLampiran'])
        ->name('kotakproses.suratkeluar.lampiran.preview');

    Route::get('suratkeluar/draft/{id}/lampiran/{lampiranId}/file', [KotakSuratController::class, 'previewLampiranFile'])
        ->name('kotakproses.suratkeluar.lampiran.file');

    Route::get('suratkeluar/draft/{id}/lampiran/{lampiranId}/download', [KotakSuratController::class, 'downloadLampiran'])
        ->name('kotakproses.suratkeluar.lampiran.download');

    Route::post('suratkeluar/draft/{id}/lampiran/{lampiranId}/convert', [KotakSuratController::class, 'convertLampiranToPdf'])
        ->name('kotakproses.suratkeluar.lampiran.convert');

    Route::get('memorandum/draft', [KotakMemoController::class, 'draft'])
        ->name('kotakproses.memorandum.draft');

    Route::get('memorandum/draft/{id}', [KotakMemoController::class, 'show'])
        ->defaults('memo_context', 'draft')
        ->name('kotakproses.memorandum.show');

    Route::post('memorandum/draft/{id}/kirim', [KotakMemoController::class, 'kirim'])
        ->middleware('jabatan.aktif')
        ->name('kotakproses.memorandum.kirim');

    Route::put('memorandum/draft/{id}/pemeriksa', [KotakMemoController::class, 'updatePemeriksa'])
        ->name('kotakproses.memorandum.updatePemeriksa');

    Route::put('memorandum/draft/{id}/pemeriksa-urutan', [KotakMemoController::class, 'updatePemeriksaUrutan'])
        ->name('kotakproses.memorandum.updatePemeriksaUrutan');

    Route::put('memorandum/draft/{id}/penandatangan', [KotakMemoController::class, 'updatePenandatangan'])
        ->name('kotakproses.memorandum.updatePenandatangan');

    Route::put('memorandum/draft/{id}/sifat', [KotakMemoController::class, 'updateSifat'])
        ->name('kotakproses.memorandum.updateSifat');

    Route::put('memorandum/draft/{id}/perihal', [KotakMemoController::class, 'updatePerihal'])
        ->name('kotakproses.memorandum.updatePerihal');

    Route::put('memorandum/draft/{id}/kepada', [KotakMemoController::class, 'updateKepada'])
        ->name('kotakproses.memorandum.updateKepada');

    Route::put('memorandum/draft/{id}/kepada-custom', [KotakMemoController::class, 'updateKepadaCustom'])
        ->name('kotakproses.memorandum.updateKepadaCustom');

    Route::put('memorandum/draft/{id}/tembusan', [KotakMemoController::class, 'updateTembusan'])
        ->name('kotakproses.memorandum.updateTembusan');

    Route::get('memorandum/draft/{id}/isi/edit', [KotakMemoController::class, 'editIsi'])
        ->name('kotakproses.memorandum.edit-isi');

    Route::put('memorandum/draft/{id}/isi', [KotakMemoController::class, 'updateIsi'])
        ->name('kotakproses.memorandum.updateIsi');

    Route::post('memorandum/draft/{id}/catatan', [KotakMemoController::class, 'storeCatatan'])
        ->name('kotakproses.memorandum.storeCatatan');

    Route::post('memorandum/draft/{id}/lampiran', [KotakMemoController::class, 'storeLampiran'])
        ->name('kotakproses.memorandum.lampiran.store');

    Route::get('memorandum/draft/{id}/lampiran/{lampiranId}', [KotakMemoController::class, 'previewLampiran'])
        ->name('kotakproses.memorandum.lampiran.preview');

    Route::get('memorandum/draft/{id}/lampiran-zip', [KotakMemoController::class, 'downloadLampiranZip'])
        ->name('kotakproses.memorandum.lampiran.zip');

    Route::delete('memorandum/draft/{id}/lampiran/{lampiranId}', [KotakMemoController::class, 'destroyLampiran'])
        ->name('kotakproses.memorandum.lampiran.destroy');

    Route::put('memorandum/draft/{id}/batalkan', [KotakMemoController::class, 'batalkan'])
        ->name('kotakproses.memorandum.batalkan');

    Route::put('memorandum/final/{id}/batalkan', [KotakMemoController::class, 'batalkanFinal'])
        ->name('kotakproses.memorandum.batalkanFinal');

    Route::get('memorandum/draft/{id}/cetak', [KotakMemoController::class, 'cetakPdf'])
        ->name('kotakproses.memorandum.cetak');

    Route::get('memorandum/draft/{id}/history-disposisi/cetak', [KotakMemoController::class, 'cetakHistoryDisposisi'])
        ->name('kotakproses.memorandum.history.cetak');

    Route::get('memorandum/proses-saya', [KotakMemoController::class, 'kotakProsesKonseptor'])
        ->name('kotakproses.memorandum.kotakproses_konseptor');

    Route::put('suratkeluar/draft/{id}/lampiran-jumlah', [KotakSuratController::class, 'updateLampiranJumlah'])
        ->name('kotakproses.suratkeluar.updateLampiranJumlah');

    Route::post('suratkeluar/draft/{id}/lampiran-file', [KotakSuratController::class, 'storeLampiranFile'])
        ->name('kotakproses.suratkeluar.lampiran.store');

    Route::delete('suratkeluar/draft/{id}/lampiran/{lampiranId}', [KotakSuratController::class, 'destroyLampiranFile'])
        ->name('kotakproses.suratkeluar.lampiran.destroy');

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
    Route::get('surattugas/{id}/lampiran-zip', [KotakSuratTugasController::class, 'downloadLampiranZip'])
        ->name('kotakproses.surattugas.lampiran.zip');
    Route::get('surattugas/{id}', [KotakSuratTugasController::class, 'show'])
        ->name('kotakproses.surattugas.show');
});

Route::middleware('auth')->prefix('surat')->group(function () {
    Route::get('masuk', [SuratController::class, 'masuk'])->name('surat.masuk');
    Route::get('masuk/export/excel', [SuratController::class, 'exportMasukExcel'])
        ->name('surat.masuk.export.excel');
    Route::get('masuk/export/pdf', [SuratController::class, 'exportMasukPdf'])
        ->name('surat.masuk.export.pdf');
    Route::get('masuk/cc', [SuratController::class, 'masukCc'])->name('surat.masuk.cc');
    Route::get('masuk/{suratMasuk}', [SuratController::class, 'showMasuk'])->name('surat.masuk.show');
    Route::get('masuk/{suratMasuk}/download-pdf', [SuratController::class, 'downloadMasukPdf'])
        ->name('surat.masuk.download.pdf');
    Route::get('masuk/{suratMasuk}/lampiran-sk/{lampiranId}', [SuratController::class, 'previewLampiranSuratKeluar'])
        ->name('surat.masuk.lampiran.sk.preview');
    Route::get('disposisi/masuk/{suratMasuk}/create', [SuratDisposisiController::class, 'create'])
        ->name('surat.disposisi.masuk.create');
    Route::post('masuk/{suratMasuk}/disposisi', [SuratDisposisiController::class, 'store'])
        ->name('surat.masuk.disposisi.store');
    Route::get('keluar', [SuratController::class, 'keluar'])->name('surat.keluar');
    Route::get('keluar/export/excel', [SuratController::class, 'exportKeluarExcel'])
        ->name('surat.keluar.export.excel');
    Route::get('keluar/export/pdf', [SuratController::class, 'exportKeluarPdf'])
        ->name('surat.keluar.export.pdf');
    Route::get('keluar/draft/{id}', [SuratController::class, 'showKeluar'])->name('surat.keluar.show');
    Route::get('tembusan/masuk', [SuratController::class, 'tembusanMasuk'])
        ->name('surat.tembusan.masuk');
    Route::get('tembusan/masuk/export/excel', [SuratController::class, 'exportTembusanMasukExcel'])
        ->name('surat.tembusan.masuk.export.excel');
    Route::get('tembusan/masuk/export/pdf', [SuratController::class, 'exportTembusanMasukPdf'])
        ->name('surat.tembusan.masuk.export.pdf');
    Route::get('tembusan/masuk/{suratMasuk}/download-pdf', [SuratController::class, 'downloadTembusanMasukPdf'])
        ->name('surat.tembusan.masuk.download.pdf');
    Route::get('tembusan/masuk/{suratMasuk}', [SuratController::class, 'showTembusanMasuk'])
        ->name('surat.tembusan.masuk.show');
    Route::get('tembusan/keluar', [SuratController::class, 'tembusanKeluar'])
        ->name('surat.tembusan.keluar');
    Route::get('tembusan/keluar/export/excel', [SuratController::class, 'exportTembusanKeluarExcel'])
        ->name('surat.tembusan.keluar.export.excel');
    Route::get('tembusan/keluar/export/pdf', [SuratController::class, 'exportTembusanKeluarPdf'])
        ->name('surat.tembusan.keluar.export.pdf');

    Route::get('tembusan/keluar/{id}', [SuratController::class, 'showTembusanKeluar'])
        ->name('surat.tembusan.keluar.show');
    Route::get('tembusan/keluar/{id}/download-pdf', [SuratController::class, 'downloadTembusanKeluarPdf'])
        ->name('surat.tembusan.keluar.download.pdf');

    Route::get('disposisi/masuk', [SuratDisposisiController::class, 'masuk'])
        ->name('surat.disposisi.masuk');
    Route::get('disposisi/masuk/export/excel', [SuratDisposisiController::class, 'exportMasukExcel'])
        ->name('surat.disposisi.masuk.export.excel');
    Route::get('disposisi/masuk/export/pdf', [SuratDisposisiController::class, 'exportMasukPdf'])
        ->name('surat.disposisi.masuk.export.pdf');
    Route::get('disposisi/masuk/detail/{disposisiSuratDetail}/download-pdf', [SuratDisposisiController::class, 'downloadMasukPdf'])
        ->name('surat.disposisi.masuk.download.pdf');
    Route::get('disposisi/keluar', [SuratDisposisiController::class, 'keluar'])
        ->name('surat.disposisi.keluar');
    Route::get('disposisi/keluar/export/excel', [SuratDisposisiController::class, 'exportKeluarExcel'])
        ->name('surat.disposisi.keluar.export.excel');
    Route::get('disposisi/keluar/export/pdf', [SuratDisposisiController::class, 'exportKeluarPdf'])
        ->name('surat.disposisi.keluar.export.pdf');
    Route::get('disposisi/keluar/header/{disposisiSurat}', [SuratDisposisiController::class, 'showKeluarHeader'])
        ->name('surat.disposisi.keluar.header.show');
    Route::get('disposisi/keluar/{disposisiSurat}/download-pdf', [SuratDisposisiController::class, 'downloadKeluarPdf'])
        ->name('surat.disposisi.keluar.download.pdf');
    Route::get('disposisi/masuk/detail/{disposisiSuratDetail}', [SuratDisposisiController::class, 'show'])
        ->name('surat.disposisi.masuk.show');
    Route::patch('disposisi/masuk/detail/{disposisiSuratDetail}/tanggapan', [SuratDisposisiController::class, 'storeTanggapan'])
        ->name('surat.disposisi.masuk.tanggapan.store');
    Route::get('disposisi/keluar/detail/{disposisiSuratDetail}', [SuratDisposisiController::class, 'show'])
        ->name('surat.disposisi.keluar.show');
    Route::get('disposisi/detail/{disposisiSuratDetail}/history', [SuratDisposisiController::class, 'history'])
        ->name('surat.disposisi.history');
    Route::get('disposisi/detail/{disposisiSuratDetail}/history/cetak', [SuratDisposisiController::class, 'history'])
        ->name('surat.disposisi.history.cetak');
    Route::get('disposisi/detail/{disposisiSuratDetail}/history/modal', [SuratDisposisiController::class, 'historyModal'])
        ->name('surat.disposisi.history.modal');
    Route::get('tembusan/disposisi', [SuratController::class, 'tembusanDisposisi'])
        ->name('surat.tembusan.disposisi');
    Route::get('tembusan/disposisi/export/excel', [SuratController::class, 'exportTembusanDisposisiExcel'])
        ->name('surat.tembusan.disposisi.export.excel');
    Route::get('tembusan/disposisi/export/pdf', [SuratController::class, 'exportTembusanDisposisiPdf'])
        ->name('surat.tembusan.disposisi.export.pdf');
    Route::get('tembusan/disposisi/penerima/{tembusanDisposisi}', [SuratController::class, 'showTembusanDisposisiRecipient'])
        ->name('surat.tembusan.disposisi.recipient.show');
    Route::get('tembusan/disposisi/{disposisiSuratDetail}', [SuratController::class, 'showTembusanDisposisi'])
        ->name('surat.tembusan.disposisi.show');
    Route::get('tembusan/disposisi/penerima/{tembusanDisposisi}/download-pdf', [SuratController::class, 'downloadTembusanDisposisiPdf'])
        ->name('surat.tembusan.disposisi.download.pdf');
});

Route::middleware('auth')->prefix('memorandum')->group(function () {

    Route::get('masuk', [MemoController::class, 'masuk'])
        ->name('memorandum.masuk');

    Route::get('masuk/export/excel', [MemoController::class, 'exportMasukExcel'])
        ->name('memorandum.masuk.export.excel');

    Route::get('masuk/export/pdf', [MemoController::class, 'exportMasukPdf'])
        ->name('memorandum.masuk.export.pdf');

    Route::get('masuk/{id}/modal-disposisi', [MemoController::class, 'modalDisposisiInfo'])
        ->whereNumber('id')
        ->name('memorandum.masuk.modal-disposisi');

    Route::get('masuk/{id}', [KotakMemoController::class, 'show'])
        ->whereNumber('id')
        ->defaults('memo_context', 'masuk')
        ->name('memorandum.masuk.show');

    Route::get('masuk/{id}/lampiran-zip', [KotakMemoController::class, 'downloadLampiranZip'])
        ->whereNumber('id')
        ->defaults('memo_context', 'masuk')
        ->name('memorandum.masuk.lampiran.zip');

    Route::get('keluar', [MemoController::class, 'keluar'])
        ->name('memorandum.keluar');

    Route::get('keluar/export/excel', [MemoController::class, 'exportKeluarExcel'])
        ->name('memorandum.keluar.export.excel');

    Route::get('keluar/export/pdf', [MemoController::class, 'exportKeluarPdf'])
        ->name('memorandum.keluar.export.pdf');

    Route::get('keluar/{id}', [KotakMemoController::class, 'show'])
        ->whereNumber('id')
        ->defaults('memo_context', 'keluar')
        ->name('memorandum.keluar.show');

    Route::get('tembusan', [MemoController::class, 'tembusan'])
        ->name('memorandum.tembusan');

    Route::get('tembusan/export/excel', [MemoController::class, 'exportTembusanExcel'])
        ->name('memorandum.tembusan.export.excel');

    Route::get('tembusan/export/pdf', [MemoController::class, 'exportTembusanPdf'])
        ->name('memorandum.tembusan.export.pdf');

    Route::get('tembusan/{id}/modal-disposisi', [MemoController::class, 'tembusanModalDisposisiInfo'])
        ->whereNumber('id')
        ->name('memorandum.tembusan.modal-disposisi');

    Route::get('tembusan/{id}', [KotakMemoController::class, 'show'])
        ->whereNumber('id')
        ->defaults('memo_context', 'tembusan')
        ->name('memorandum.tembusan.show');

    Route::get('tembusan/{id}/lampiran-zip', [KotakMemoController::class, 'downloadLampiranZip'])
        ->whereNumber('id')
        ->defaults('memo_context', 'tembusan')
        ->name('memorandum.tembusan.lampiran.zip');

    Route::get('tembusan/disposisi', [MemoController::class, 'tembusanDisposisi'])
        ->name('memorandum.tembusan.disposisi');
    Route::get('tembusan/disposisi/export/excel', [MemoController::class, 'exportTembusanDisposisiExcel'])
        ->name('memorandum.tembusan.disposisi.export.excel');
    Route::get('tembusan/disposisi/export/pdf', [MemoController::class, 'exportTembusanDisposisiPdf'])
        ->name('memorandum.tembusan.disposisi.export.pdf');

    Route::get('tembusan/disposisi/memo/{id}', [KotakMemoController::class, 'show'])
        ->whereNumber('id')
        ->defaults('memo_context', 'tembusan_disposisi')
        ->name('memorandum.tembusan.disposisi.detail');

    Route::get('tembusan/disposisi/memo/{id}/lampiran-zip', [KotakMemoController::class, 'downloadLampiranZip'])
        ->whereNumber('id')
        ->defaults('memo_context', 'tembusan_disposisi')
        ->name('memorandum.tembusan.disposisi.lampiran.zip');

    Route::get('tembusan/disposisi/{tembusanDisposisiMemo}', [MemoController::class, 'showTembusanDisposisi'])
        ->whereNumber('tembusanDisposisiMemo')
        ->defaults('memo_context', 'tembusan_disposisi')
        ->name('memorandum.tembusan.disposisi.show');

    Route::get('disposisi/masuk', [DisposisiMemoController::class, 'masuk'])
        ->name('memorandum.disposisi.masuk');

    Route::get('disposisi/masuk/{detailId}/modal-followup', [DisposisiMemoController::class, 'modalFollowUp'])
        ->whereNumber('detailId')
        ->name('memorandum.disposisi.masuk.modal-followup');

    Route::get('disposisi/masuk/export/excel', [DisposisiMemoController::class, 'exportMasukExcel'])
        ->name('memorandum.disposisi.masuk.export.excel');

    Route::get('disposisi/masuk/export/pdf', [DisposisiMemoController::class, 'exportMasukPdf'])
        ->name('memorandum.disposisi.masuk.export.pdf');

    Route::get('disposisi/keluar', [DisposisiMemoController::class, 'keluar'])
        ->name('memorandum.disposisi.keluar');
    Route::get('disposisi/keluar/export/excel', [DisposisiMemoController::class, 'exportKeluarExcel'])
        ->name('memorandum.disposisi.keluar.export.excel');
    Route::get('disposisi/keluar/export/pdf', [DisposisiMemoController::class, 'exportKeluarPdf'])
        ->name('memorandum.disposisi.keluar.export.pdf');

    Route::get('disposisi/keluar/{id}', [KotakMemoController::class, 'show'])
        ->whereNumber('id')
        ->defaults('memo_context', 'disposisi_keluar')
        ->name('memorandum.disposisi.keluar.show');

    Route::get('status', [KotakMemoController::class, 'status'])
        ->name('memorandum.status');
    Route::get('status/export/excel', [KotakMemoController::class, 'exportStatusExcel'])
        ->name('memorandum.status.export.excel');

    Route::get('status/{id}', [KotakMemoController::class, 'show'])
        ->whereNumber('id')
        ->defaults('memo_context', 'status')
        ->name('memorandum.status.show');

    Route::post(
        'disposisi/memo/{id}/buat',
        [DisposisiMemoController::class, 'createFromMemo']
    )->name('disposisi.memo.buat');

    Route::get('disposisi/memo/{memoId}/create', [DisposisiMemoController::class, 'createForm'])
        ->whereNumber('memoId')
        ->name('memorandum.disposisi.memo.create');

    Route::post('disposisi/memo/{memoId}', [DisposisiMemoController::class, 'storeFromMemo'])
        ->whereNumber('memoId')
        ->name('memorandum.disposisi.memo.store');

    Route::post(
        'disposisi/{disposisiMemoId}/detail',
        [DisposisiMemoController::class, 'storeDetail']
    )
        ->name('memorandum.disposisi.detail.store');

    Route::get(
        'disposisi/detail/{detailId}',
        [DisposisiMemoController::class, 'showDetail']
    )
        ->name('memorandum.disposisi.detail.show');

    Route::get(
        'disposisi/detail/{detailId}/history',
        [DisposisiMemoController::class, 'printHistory']
    )
        ->name('memorandum.disposisi.detail.history');

    Route::get(
        'disposisi/detail/{detailId}/cetak-memo',
        [DisposisiMemoController::class, 'printMemo']
    )
        ->name('memorandum.disposisi.detail.cetak-memo');

    Route::patch(
        'disposisi/detail/{detailId}/selesai',
        [DisposisiMemoController::class, 'selesaiDetail']
    )
        ->name('memorandum.disposisi.detail.selesai');

    Route::patch(
        'disposisi/{disposisiMemoId}/batal',
        [DisposisiMemoController::class, 'batalDisposisi']
    )
        ->name('memorandum.disposisi.batal');

    Route::get('pemeriksa', [MemoApprovalController::class, 'pemeriksa'])
        ->name('memorandum.pemeriksa');

    Route::get('pemeriksa/{id}', [KotakMemoController::class, 'show'])
        ->whereNumber('id')
        ->defaults('memo_context', 'persetujuan')
        ->name('memorandum.persetujuan.show');

    Route::post('pemeriksa/{id}/approve', [MemoApprovalController::class, 'approvePemeriksa'])
        ->name('memorandum.pemeriksa.approve');

    Route::post('pemeriksa/{id}/return', [MemoApprovalController::class, 'returnKonseptor'])
        ->name('memorandum.pemeriksa.return');

    Route::get('penandatangan', [MemoApprovalController::class, 'penandatangan'])
        ->name('memorandum.penandatangan');

    Route::get('penandatangan/{id}', [KotakMemoController::class, 'show'])
        ->whereNumber('id')
        ->defaults('memo_context', 'finalisasi')
        ->name('memorandum.finalisasi.show');

    Route::post('penandatangan/{id}/approve', [MemoApprovalController::class, 'approveTtd'])
        ->name('memorandum.penandatangan.approve');

    Route::post('penandatangan/{id}/return', [MemoApprovalController::class, 'returnKonseptor'])
        ->name('memorandum.penandatangan.return');

    Route::get('{id}', [MemoController::class, 'show'])
        ->whereNumber('id')
        ->name('memorandum.show');
});

Route::middleware('auth')->prefix('pic')->group(function () {});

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

require __DIR__.'/auth.php';
