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
    Route::middleware('module.access:memorandum,create')->group(function () {
        Route::get('memorandum', [RekamMemorandumController::class, 'create'])
            ->name('rekam.memorandum.create');
        Route::post('memorandum', [RekamMemorandumController::class, 'store'])
            ->name('rekam.memorandum.store');
    });
});

Route::middleware('auth')->prefix('kotakproses')->group(function () {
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

    Route::get('memorandum/draft/{id}/history-disposisi/cetak', [KotakMemoController::class, 'cetakHistoryDisposisi'])
        ->name('kotakproses.memorandum.history.cetak');

    Route::get('memorandum/draft/{id}/cetak', [KotakMemoController::class, 'cetakPdf'])
        ->name('kotakproses.memorandum.cetak');
    Route::get('memorandum/draft/{id}/{nomor}/cetak', [KotakMemoController::class, 'cetakPdf'])
        ->whereNumber('id')
        ->where('nomor', '^(?!history-disposisi$)[A-Za-z0-9._-]+$')
        ->name('kotakproses.memorandum.cetak.slug');

    Route::get('memorandum/proses-saya', [KotakMemoController::class, 'kotakProsesKonseptor'])
        ->name('kotakproses.memorandum.kotakproses_konseptor');
});

Route::middleware(['auth', 'module.access:memorandum,access'])->prefix('memorandum')->group(function () {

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
    Route::get('status/export/zip', [KotakMemoController::class, 'exportStatusZip'])
        ->name('memorandum.status.export.zip');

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
