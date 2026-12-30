<?php

use App\Http\Controllers\NotaDinas\DisposisiNotaDinasController;
use App\Http\Controllers\NotaDinas\KotakProsesNotaDinasController;
use App\Http\Controllers\NotaDinas\NotaDinasApprovalController;
use App\Http\Controllers\NotaDinas\NotaDinasController;
use App\Http\Controllers\NotaDinas\RekamNotaDinasController;
use Illuminate\Support\Facades\Route;

// Legacy /rekam/nota-dinas route removed; handled by routes/modules/naskah_dinas.php

Route::middleware(['auth', 'module.access:nota_dinas,access'])
    ->prefix('kotakproses/nota-dinas')
    ->name('kotakproses.notadinas.')
    ->group(function () {
        Route::get('draft', [KotakProsesNotaDinasController::class, 'draft'])
            ->name('draft');
        Route::get('draft/{id}/isi/edit', [KotakProsesNotaDinasController::class, 'editIsi'])
            ->whereNumber('id')
            ->name('edit-isi');
        Route::get('draft/{id}/lampiran/{lampiranId}', [KotakProsesNotaDinasController::class, 'previewLampiran'])
            ->whereNumber('id')
            ->name('lampiran.preview');
        Route::get('draft/{id}/lampiran-zip', [KotakProsesNotaDinasController::class, 'downloadLampiranZip'])
            ->whereNumber('id')
            ->name('lampiran.zip');
        Route::get('draft/{id}/cetak', [KotakProsesNotaDinasController::class, 'cetakPdf'])
            ->whereNumber('id')
            ->name('cetak');
        Route::get('draft/{id}/{nomor}/cetak', [KotakProsesNotaDinasController::class, 'cetakPdf'])
            ->whereNumber('id')
            ->where('nomor', '[A-Za-z0-9._-]+')
            ->name('cetak.slug');
        Route::get('draft/{id}/history-disposisi/cetak', [KotakProsesNotaDinasController::class, 'cetakHistoryDisposisi'])
            ->whereNumber('id')
            ->name('history.cetak');
        Route::get('draft/{id}/{nomor?}', [KotakProsesNotaDinasController::class, 'show'])
            ->whereNumber('id')
            ->where('nomor', '^(?!cetak$|lampiran-zip$)[A-Za-z0-9._-]+$')
            ->defaults('memo_context', 'draft')
            ->name('show');

        Route::middleware('module.access:nota_dinas,create')->group(function () {
            Route::post('draft/{id}/kirim', [KotakProsesNotaDinasController::class, 'kirim'])
                ->whereNumber('id')
                ->middleware('jabatan.aktif')
                ->name('kirim');
            Route::put('draft/{id}/pemeriksa', [KotakProsesNotaDinasController::class, 'updatePemeriksa'])
                ->whereNumber('id')
                ->name('updatePemeriksa');
            Route::put('draft/{id}/pemeriksa-urutan', [KotakProsesNotaDinasController::class, 'updatePemeriksaUrutan'])
                ->whereNumber('id')
                ->name('updatePemeriksaUrutan');
            Route::put('draft/{id}/penandatangan', [KotakProsesNotaDinasController::class, 'updatePenandatangan'])
                ->whereNumber('id')
                ->name('updatePenandatangan');
            Route::put('draft/{id}/sifat', [KotakProsesNotaDinasController::class, 'updateSifat'])
                ->whereNumber('id')
                ->name('updateSifat');
            Route::put('draft/{id}/perihal', [KotakProsesNotaDinasController::class, 'updatePerihal'])
                ->whereNumber('id')
                ->name('updatePerihal');
            Route::put('draft/{id}/kepada', [KotakProsesNotaDinasController::class, 'updateKepada'])
                ->whereNumber('id')
                ->name('updateKepada');
            Route::put('draft/{id}/kepada-custom', [KotakProsesNotaDinasController::class, 'updateKepadaCustom'])
                ->whereNumber('id')
                ->name('updateKepadaCustom');
            Route::put('draft/{id}/tembusan', [KotakProsesNotaDinasController::class, 'updateTembusan'])
                ->whereNumber('id')
                ->name('updateTembusan');
            Route::put('draft/{id}/isi', [KotakProsesNotaDinasController::class, 'updateIsi'])
                ->whereNumber('id')
                ->name('updateIsi');
            Route::post('draft/{id}/catatan', [KotakProsesNotaDinasController::class, 'storeCatatan'])
                ->whereNumber('id')
                ->name('storeCatatan');
            Route::post('draft/{id}/lampiran', [KotakProsesNotaDinasController::class, 'storeLampiran'])
                ->whereNumber('id')
                ->name('lampiran.store');
            Route::delete('draft/{id}/lampiran/{lampiranId}', [KotakProsesNotaDinasController::class, 'destroyLampiran'])
                ->whereNumber('id')
                ->name('lampiran.destroy');
            Route::put('draft/{id}/batalkan', [KotakProsesNotaDinasController::class, 'batalkan'])
                ->whereNumber('id')
                ->name('batalkan');
            Route::put('final/{id}/batalkan', [KotakProsesNotaDinasController::class, 'batalkanFinal'])
                ->whereNumber('id')
                ->name('batalkanFinal');
        });
    });

Route::middleware(['auth', 'module.access:nota_dinas,access'])
    ->prefix('nota-dinas')
    ->name('nota-dinas.')
    ->group(function () {
        Route::get('masuk/export/excel', [NotaDinasController::class, 'exportMasukExcel'])
            ->name('masuk.export.excel');
        Route::get('masuk/{id}/lampiran-zip', [KotakProsesNotaDinasController::class, 'downloadLampiranZip'])
            ->whereNumber('id')
            ->name('masuk.lampiran.zip');
        Route::get('masuk/{id}/modal-disposisi', [NotaDinasController::class, 'modalDisposisiInfo'])
            ->whereNumber('id')
            ->name('masuk.modal-disposisi');
        Route::get('masuk/{id}/{nomor?}', [KotakProsesNotaDinasController::class, 'show'])
            ->whereNumber('id')
            ->where('nomor', '^(?!lampiran-zip$|modal-disposisi$)[A-Za-z0-9._-]+$')
            ->defaults('memo_context', 'masuk')
            ->name('masuk.show');

        Route::get('keluar/export/excel', [NotaDinasController::class, 'exportKeluarExcel'])
            ->name('keluar.export.excel');
        Route::get('keluar/{id}/{nomor?}', [KotakProsesNotaDinasController::class, 'show'])
            ->whereNumber('id')
            ->where('nomor', '[A-Za-z0-9._-]+')
            ->defaults('memo_context', 'keluar')
            ->name('keluar.show');

        Route::get('tembusan/{id}/lampiran-zip', [KotakProsesNotaDinasController::class, 'downloadLampiranZip'])
            ->whereNumber('id')
            ->name('tembusan.lampiran.zip');
        Route::get('tembusan/{id}/{nomor?}', [KotakProsesNotaDinasController::class, 'show'])
            ->whereNumber('id')
            ->where('nomor', '^(?!lampiran-zip$)[A-Za-z0-9._-]+$')
            ->defaults('memo_context', 'tembusan')
            ->name('tembusan.show');

        Route::get('disposisi/masuk', [DisposisiNotaDinasController::class, 'masuk'])
            ->name('disposisi.masuk');
        Route::get('disposisi/keluar', [DisposisiNotaDinasController::class, 'keluar'])
            ->name('disposisi.keluar');
        Route::get('disposisi/keluar/{id}', [KotakProsesNotaDinasController::class, 'show'])
            ->whereNumber('id')
            ->defaults('memo_context', 'disposisi_keluar')
            ->name('disposisi.keluar.show');
        Route::get('disposisi/detail/{detailId}', [DisposisiNotaDinasController::class, 'showDetail'])
            ->name('disposisi.detail.show');
        Route::get('disposisi/detail/{detailId}/history', [DisposisiNotaDinasController::class, 'printHistory'])
            ->name('disposisi.detail.history');
        Route::get('disposisi/detail/{detailId}/cetak-memo', [DisposisiNotaDinasController::class, 'printMemo'])
            ->name('disposisi.detail.cetak-memo');

        Route::get('pemeriksa', [NotaDinasApprovalController::class, 'pemeriksa'])
            ->name('pemeriksa');
        Route::get('pemeriksa/{id}/{nomor?}', [KotakProsesNotaDinasController::class, 'show'])
            ->whereNumber('id')
            ->where('nomor', '[A-Za-z0-9._-]+')
            ->defaults('memo_context', 'persetujuan')
            ->name('persetujuan.show');

        Route::get('penandatangan', [NotaDinasApprovalController::class, 'penandatangan'])
            ->name('penandatangan');
        Route::get('penandatangan/{id}/{nomor?}', [KotakProsesNotaDinasController::class, 'show'])
            ->whereNumber('id')
            ->where('nomor', '[A-Za-z0-9._-]+')
            ->defaults('memo_context', 'finalisasi')
            ->name('finalisasi.show');

        Route::get('status', [KotakProsesNotaDinasController::class, 'status'])
            ->name('status');
        Route::get('status/export/excel', [KotakProsesNotaDinasController::class, 'exportStatusExcel'])
            ->name('status.export.excel');
        Route::get('status/export/zip', [KotakProsesNotaDinasController::class, 'exportStatusZip'])
            ->name('status.export.zip');
        Route::get('status/{id}/{nomor?}', [KotakProsesNotaDinasController::class, 'show'])
            ->whereNumber('id')
            ->where('nomor', '[A-Za-z0-9._-]+')
            ->defaults('memo_context', 'status')
            ->name('status.show');

        Route::middleware('module.access:nota_dinas,create')->group(function () {
            Route::post('disposisi/memo/{id}/buat', [DisposisiNotaDinasController::class, 'createFromMemo'])
                ->whereNumber('id')
                ->name('disposisi.memo.buat');
            Route::get('disposisi/memo/{memoId}/create', [DisposisiNotaDinasController::class, 'createForm'])
                ->whereNumber('memoId')
                ->name('disposisi.memo.create');
            Route::post('disposisi/memo/{memoId}', [DisposisiNotaDinasController::class, 'storeFromMemo'])
                ->whereNumber('memoId')
                ->name('disposisi.memo.store');
            Route::post('disposisi/{disposisiMemoId}/detail', [DisposisiNotaDinasController::class, 'storeDetail'])
                ->name('disposisi.detail.store');
            Route::patch('disposisi/detail/{detailId}/selesai', [DisposisiNotaDinasController::class, 'selesaiDetail'])
                ->name('disposisi.detail.selesai');
            Route::patch('disposisi/{disposisiMemoId}/batal', [DisposisiNotaDinasController::class, 'batalDisposisi'])
                ->name('disposisi.batal');

            Route::post('pemeriksa/{id}/approve', [NotaDinasApprovalController::class, 'approvePemeriksa'])
                ->whereNumber('id')
                ->name('pemeriksa.approve');
            Route::post('pemeriksa/{id}/return', [NotaDinasApprovalController::class, 'returnKonseptor'])
                ->whereNumber('id')
                ->name('pemeriksa.return');

            Route::post('penandatangan/{id}/approve', [NotaDinasApprovalController::class, 'approveTtd'])
                ->whereNumber('id')
                ->name('penandatangan.approve');
            Route::post('penandatangan/{id}/return', [NotaDinasApprovalController::class, 'returnKonseptor'])
                ->whereNumber('id')
                ->name('penandatangan.return');
        });
    });
