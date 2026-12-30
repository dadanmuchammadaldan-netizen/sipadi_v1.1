<?php

use App\Http\Controllers\DokumenNaskah\KotakProsesNaskahDinasController;
use App\Http\Controllers\DokumenNaskah\NaskahDinasApprovalController;
use App\Http\Controllers\DokumenNaskah\NaskahDinasDisposisiController;
use App\Http\Controllers\DokumenNaskah\NaskahDinasMenuController;
use App\Http\Controllers\DokumenNaskah\RekamNaskahDinasController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'jabatan.aktif'])
    ->prefix('rekam')
    ->group(function () {
        Route::get('/nota-dinas', [RekamNaskahDinasController::class, 'create'])
            ->name('rekam.naskah-dinas.create');
        Route::post('/nota-dinas', [RekamNaskahDinasController::class, 'store'])
            ->name('rekam.naskah-dinas.store');
    });

Route::middleware(['auth'])
    ->prefix('nota-dinas/kotak-proses')
    ->name('naskah-dinas.kotakproses.')
    ->group(function () {
        Route::get('draft', [KotakProsesNaskahDinasController::class, 'draft'])->name('draft');
        Route::get('status', [KotakProsesNaskahDinasController::class, 'status'])->name('status');
        Route::get('status/export/zip', [KotakProsesNaskahDinasController::class, 'exportStatusZip'])->name('status.export.zip');
        Route::get('persetujuan', [NaskahDinasApprovalController::class, 'pemeriksa'])->name('persetujuan');
        Route::get('finalisasi', [NaskahDinasApprovalController::class, 'penandatangan'])->name('finalisasi');

        Route::get('{id}', [KotakProsesNaskahDinasController::class, 'show'])->whereNumber('id')->name('show');
        Route::get('{id}/isi/edit', [KotakProsesNaskahDinasController::class, 'editIsi'])->whereNumber('id')->name('edit-isi');
        Route::put('{id}/isi', [KotakProsesNaskahDinasController::class, 'updateIsi'])->whereNumber('id')->name('updateIsi');
        Route::put('{id}/sifat', [KotakProsesNaskahDinasController::class, 'updateSifat'])->whereNumber('id')->name('updateSifat');
        Route::put('{id}/perihal', [KotakProsesNaskahDinasController::class, 'updatePerihal'])->whereNumber('id')->name('updatePerihal');
        Route::put('{id}/penandatangan', [KotakProsesNaskahDinasController::class, 'updatePenandatangan'])->whereNumber('id')->name('updatePenandatangan');
        Route::put('{id}/kepada', [KotakProsesNaskahDinasController::class, 'updateKepada'])->whereNumber('id')->name('updateKepada');
        Route::put('{id}/tembusan', [KotakProsesNaskahDinasController::class, 'updateTembusan'])->whereNumber('id')->name('updateTembusan');
        Route::put('{id}/pemeriksa', [KotakProsesNaskahDinasController::class, 'updatePemeriksa'])->whereNumber('id')->name('updatePemeriksa');
        Route::put('{id}/pemeriksa-urutan', [KotakProsesNaskahDinasController::class, 'updatePemeriksaUrutan'])->whereNumber('id')->name('updatePemeriksaUrutan');
        Route::post('{id}/lampiran', [KotakProsesNaskahDinasController::class, 'storeLampiran'])->whereNumber('id')->name('lampiran.store');
        Route::delete('{id}/lampiran/{fileId}', [KotakProsesNaskahDinasController::class, 'destroyLampiran'])->whereNumber('id')->whereNumber('fileId')->name('lampiran.destroy');
        Route::post('{id}/batal', [KotakProsesNaskahDinasController::class, 'batalkan'])->whereNumber('id')->name('batalkan');
        Route::post('{id}/catatan', [KotakProsesNaskahDinasController::class, 'storeCatatan'])->whereNumber('id')->name('storeCatatan');
        Route::get('{id}/cetak', [KotakProsesNaskahDinasController::class, 'cetakPdf'])->whereNumber('id')->name('cetak');
        Route::post('{id}/kirim', [KotakProsesNaskahDinasController::class, 'kirim'])->whereNumber('id')->name('kirim');

        Route::post('{id}/approve-pemeriksa', [NaskahDinasApprovalController::class, 'approvePemeriksa'])->whereNumber('id')->name('approvePemeriksa');
        Route::post('{id}/return', [NaskahDinasApprovalController::class, 'returnKonseptor'])->whereNumber('id')->name('return');
        Route::post('{id}/approve-ttd', [NaskahDinasApprovalController::class, 'approveTtd'])->whereNumber('id')->name('approveTtd');
    });

Route::middleware(['auth'])
    ->prefix('nota-dinas')
    ->name('naskah-dinas.menu.')
    ->group(function () {
        Route::get('masuk', [NaskahDinasMenuController::class, 'masuk'])->name('masuk');
        Route::get('keluar', [NaskahDinasMenuController::class, 'keluar'])->name('keluar');
        Route::get('tembusan', [NaskahDinasMenuController::class, 'tembusan'])->name('tembusan');
    });

Route::middleware(['auth'])
    ->prefix('nota-dinas/disposisi')
    ->name('naskah-dinas.disposisi.')
    ->group(function () {
        Route::get('masuk', [NaskahDinasDisposisiController::class, 'masuk'])->name('masuk');
        Route::get('keluar', [NaskahDinasDisposisiController::class, 'keluar'])->name('keluar');
        Route::get('{id}/buat', [NaskahDinasDisposisiController::class, 'create'])->whereNumber('id')->name('create');
        Route::get('{id}/riwayat/cetak', [NaskahDinasDisposisiController::class, 'cetakRiwayat'])->whereNumber('id')->name('riwayat.cetak');
        Route::get('{detailId}', [NaskahDinasDisposisiController::class, 'show'])->whereNumber('detailId')->name('show');
        Route::post('{id}/kirim', [NaskahDinasDisposisiController::class, 'store'])->whereNumber('id')->name('store');
        Route::post('{detailId}/tanggapan', [NaskahDinasDisposisiController::class, 'storeTanggapan'])->whereNumber('detailId')->name('tanggapan');
    });

Route::middleware(['auth'])
    ->prefix('kuota-backdate/nota-dinas')
    ->name('kuota-backdate.nota-dinas.')
    ->group(function () {
        Route::get('/', [\App\Http\Controllers\KuotaBackdate\KuotaNotaDinasController::class, 'index'])->name('index');
        Route::post('/', [\App\Http\Controllers\KuotaBackdate\KuotaNotaDinasController::class, 'store'])->name('store');
        Route::get('/export/excel', [\App\Http\Controllers\KuotaBackdate\KuotaNotaDinasController::class, 'exportExcel'])->name('export.excel');
        Route::get('/export/pdf', [\App\Http\Controllers\KuotaBackdate\KuotaNotaDinasController::class, 'exportPdf'])->name('export.pdf');
        Route::post('/{id}/adjust', [\App\Http\Controllers\KuotaBackdate\KuotaNotaDinasController::class, 'adjust'])->whereNumber('id')->name('adjust');
        Route::delete('/{id}', [\App\Http\Controllers\KuotaBackdate\KuotaNotaDinasController::class, 'destroy'])->whereNumber('id')->name('destroy');
    });
