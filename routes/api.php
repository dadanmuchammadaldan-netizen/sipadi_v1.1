<?php

use App\Http\Controllers\Mobile\MobileApiController;
use App\Http\Controllers\Mobile\MobileAuthController;
use App\Http\Controllers\Mobile\MobileDocumentController;
use App\Http\Controllers\Mobile\MobileInboxDisposisiController;
use App\Http\Controllers\Mobile\MobileKotakProsesController;
use App\Http\Controllers\Mobile\MobileRekamController;
use App\Http\Controllers\Mobile\NotificationFeedController;
use App\Http\Controllers\Mobile\RegisterFcmController;
use App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

Route::prefix('mobile')->name('api.mobile.')->group(function () {
    Route::post('/login', [MobileAuthController::class, 'login'])->name('login');

    Route::middleware('mobile.auth')->group(function () {
        Route::post('/logout', [MobileAuthController::class, 'logout'])->name('logout');
        Route::get('/me', [MobileAuthController::class, 'me'])->name('me');

        // Profile & Multi-Assignment
        Route::get('/profile', [MobileApiController::class, 'profile'])->name('profile');
        Route::post('/profile/photo', [MobileApiController::class, 'updateFotoProfil'])->name('profile.photo');
        Route::post('/profile/password', [MobileApiController::class, 'updatePassword'])->name('profile.password');
        Route::post('/profile/phone', [MobileApiController::class, 'updateNoHp'])->name('profile.phone');
        Route::get('/assignments', [MobileApiController::class, 'assignments'])->name('assignments');
        Route::post('/assignments/select', [MobileApiController::class, 'selectAssignment'])->name('assignments.select');

        // Notifications & Device Tokens
        Route::post('/register-fcm', RegisterFcmController::class)->name('register-fcm');
        Route::post('/device-token', [RegisterFcmController::class, 'store'])->name('device-token.store');
        Route::delete('/device-token', [RegisterFcmController::class, 'destroy'])->name('device-token.destroy');
        Route::get('/notifications', NotificationFeedController::class)->name('notifications.index');
        Route::get('/notifications/count', NotificationController::class)->name('notifications.count');

        // Dashboard
        Route::get('/dashboard-summary', [MobileApiController::class, 'dashboardSummary'])->name('dashboard-summary');

        // Detail & Attachments
        Route::get('/dokumen/{jenis}/{id}', [MobileDocumentController::class, 'show'])
            ->whereNumber('id')
            ->name('dokumen.show');
        Route::get('/lampiran/{source}/{id}', [MobileDocumentController::class, 'streamAttachment'])
            ->whereNumber('id')
            ->name('lampiran.stream');

        // Kotak Proses (Surat Keluar, Memorandum, Surat Tugas) + Actions
        Route::prefix('kotak-proses')->name('kotak-proses.')->group(function () {
            Route::get('/surat-keluar', [MobileKotakProsesController::class, 'indexSuratKeluar'])->name('surat-keluar');
            Route::get('/memorandum', [MobileKotakProsesController::class, 'indexMemorandum'])->name('memorandum');
            Route::get('/surat-tugas', [MobileKotakProsesController::class, 'indexSuratTugas'])->name('surat-tugas');

            Route::post('/{jenis}/{id}/approve', [MobileKotakProsesController::class, 'approve'])
                ->whereNumber('id')
                ->name('approve');
            Route::post('/{jenis}/{id}/reject', [MobileKotakProsesController::class, 'reject'])
                ->whereNumber('id')
                ->name('reject');
            Route::post('/{jenis}/{id}/sign', [MobileKotakProsesController::class, 'sign'])
                ->whereNumber('id')
                ->name('sign');
        });

        // Inbox & Disposisi (Surat Masuk, Memo Masuk, Disposisi Surat, Disposisi Memo)
        Route::get('/surat-masuk', [MobileInboxDisposisiController::class, 'indexSuratMasuk'])->name('surat-masuk.index');
        Route::get('/tembusan-surat', [MobileInboxDisposisiController::class, 'indexTembusanSurat'])->name('tembusan-surat.index');
        Route::get('/memorandum-masuk', [MobileInboxDisposisiController::class, 'indexMemorandumMasuk'])->name('memorandum-masuk.index');
        Route::get('/tembusan-memo', [MobileInboxDisposisiController::class, 'indexTembusanMemo'])->name('tembusan-memo.index');
        Route::get('/disposisi-surat-masuk', [MobileInboxDisposisiController::class, 'indexDisposisiSuratMasuk'])->name('disposisi-surat-masuk.index');
        Route::get('/disposisi-memo-masuk', [MobileInboxDisposisiController::class, 'indexDisposisiMemoMasuk'])->name('disposisi-memo-masuk.index');

        Route::get('/disposisi/referensi', [MobileInboxDisposisiController::class, 'referensiDisposisi'])->name('disposisi.referensi');
        Route::post('/disposisi/{jenis}/{id}/read', [MobileInboxDisposisiController::class, 'markRead'])
            ->whereNumber('id')
            ->name('disposisi.read');
        Route::post('/disposisi/{jenis}/{id}/forward', [MobileInboxDisposisiController::class, 'forwardDisposisi'])
            ->whereNumber('id')
            ->name('disposisi.forward');

        // Rekam (Surat Masuk, Memorandum, Surat Keluar, Surat Tugas)
        Route::prefix('rekam')->name('rekam.')->group(function () {
            Route::get('/referensi', [MobileRekamController::class, 'referensi'])->name('referensi');
            Route::get('/sekretaris/{tujuanAssignmentId}', [MobileRekamController::class, 'sekretarisByTujuan'])
                ->whereNumber('tujuanAssignmentId')
                ->name('sekretaris');
            Route::post('/surat-masuk', [MobileRekamController::class, 'storeSuratMasuk'])->name('surat-masuk.store');
            Route::post('/memorandum', [MobileRekamController::class, 'storeMemorandum'])->name('memorandum.store');
            Route::post('/surat-keluar', [MobileRekamController::class, 'storeSuratKeluar'])->name('surat-keluar.store');
            Route::post('/surat-tugas', [MobileRekamController::class, 'storeSuratTugas'])->name('surat-tugas.store');
        });

        // Legacy Compatibility Aliases
        Route::get('/surat-keluar', [MobileKotakProsesController::class, 'indexSuratKeluar'])->name('surat-keluar.index');
        Route::get('/disposisi', [MobileInboxDisposisiController::class, 'indexDisposisiSuratMasuk'])->name('disposisi.index');
        Route::get('/memorandum', [MobileApiController::class, 'indexMemorandum'])->name('memorandum.index');
    });
});
