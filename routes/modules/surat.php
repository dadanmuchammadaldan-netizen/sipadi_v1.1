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
    Route::middleware('module.access:surat_keluar,create')->group(function () {
        Route::get('surat-keluar', [RekamSuratKeluarController::class, 'create'])
            ->name('rekam.suratkeluar.create');
        Route::post('surat-keluar', [RekamSuratKeluarController::class, 'store'])
            ->name('rekam.suratkeluar.store');
    });

    Route::middleware('module.access:surat_masuk,create')->group(function () {
        Route::get('surat-masuk', [RekamSuratMasukController::class, 'create'])
            ->name('rekam.suratmasuk.create');
        Route::post('surat-masuk', [RekamSuratMasukController::class, 'store'])
            ->name('rekam.suratmasuk.store');
    });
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
    Route::get('surat-masuk/status/export/excel', [KotakSuratMasukController::class, 'exportStatusExcel'])
        ->name('kotakproses.suratmasuk.status.export.excel');
    Route::get('surat-masuk/status/export/zip', [KotakSuratMasukController::class, 'exportStatusZip'])
        ->name('kotakproses.suratmasuk.status.export.zip');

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
    Route::get('suratkeluar/draft/{id}/{nomor}/cetak', [KotakSuratController::class, 'cetak'])
        ->whereNumber('id')
        ->where('nomor', '[A-Za-z0-9._-]+')
        ->name('kotakproses.suratkeluar.cetak.slug');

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
    Route::get('suratkeluar/status/export/zip', [KotakSuratController::class, 'exportStatusZip'])
        ->name('kotakproses.suratkeluar.status.export.zip');

    Route::get('suratkeluar/draft/{id}/lampiran/{lampiranId}', [KotakSuratController::class, 'previewLampiran'])
        ->name('kotakproses.suratkeluar.lampiran.preview');

    Route::get('suratkeluar/draft/{id}/lampiran/{lampiranId}/file', [KotakSuratController::class, 'previewLampiranFile'])
        ->name('kotakproses.suratkeluar.lampiran.file');

    Route::get('suratkeluar/draft/{id}/lampiran/{lampiranId}/download', [KotakSuratController::class, 'downloadLampiran'])
        ->name('kotakproses.suratkeluar.lampiran.download');

    Route::post('suratkeluar/draft/{id}/lampiran/{lampiranId}/convert', [KotakSuratController::class, 'convertLampiranToPdf'])
        ->name('kotakproses.suratkeluar.lampiran.convert');
    Route::put('suratkeluar/draft/{id}/lampiran-jumlah', [KotakSuratController::class, 'updateLampiranJumlah'])
        ->name('kotakproses.suratkeluar.updateLampiranJumlah');

    Route::post('suratkeluar/draft/{id}/lampiran-file', [KotakSuratController::class, 'storeLampiranFile'])
        ->name('kotakproses.suratkeluar.lampiran.store');

    Route::delete('suratkeluar/draft/{id}/lampiran/{lampiranId}', [KotakSuratController::class, 'destroyLampiranFile'])
        ->name('kotakproses.suratkeluar.lampiran.destroy');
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
    Route::get('keluar/export/zip', [SuratController::class, 'exportKeluarZip'])
        ->name('surat.keluar.export.zip');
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
