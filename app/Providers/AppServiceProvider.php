<?php

namespace App\Providers;

use App\Services\AssignmentLifecycle\Adapters\DocumentInboxWorkAdapter;
use App\Services\AssignmentLifecycle\Adapters\MemorandumApprovalWorkAdapter;
use App\Services\AssignmentLifecycle\Adapters\SuratKeluarPemeriksaWorkAdapter;
use App\Services\AssignmentLifecycle\Adapters\SuratKeluarPenandatanganWorkAdapter;
use App\Services\AssignmentLifecycle\Adapters\SuratTugasPemeriksaWorkAdapter;
use App\Services\AssignmentLifecycle\Adapters\SuratTugasPenandatanganWorkAdapter;
use App\Services\AssignmentLifecycle\OpenWorkResolver;
use App\Services\AssignmentLifecycle\WorkAdapter;
use App\Services\AssignmentLifecycle\WorkReassignmentEngine;
use App\Services\ModuleLifecycleService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(ModuleLifecycleService::class, static fn (): ModuleLifecycleService => new ModuleLifecycleService());
        $this->app->bind(OpenWorkResolver::class, fn ($app): OpenWorkResolver => new OpenWorkResolver([
            $app->make(DocumentInboxWorkAdapter::class),
            $app->make(SuratKeluarPemeriksaWorkAdapter::class),
            $app->make(SuratKeluarPenandatanganWorkAdapter::class),
            $app->make(SuratTugasPemeriksaWorkAdapter::class),
            $app->make(SuratTugasPenandatanganWorkAdapter::class),
            $app->make(MemorandumApprovalWorkAdapter::class),
        ]));

        $this->app->bind(WorkReassignmentEngine::class, fn ($app): WorkReassignmentEngine => new WorkReassignmentEngine(
            $app->make(OpenWorkResolver::class),
            [
                $app->make(DocumentInboxWorkAdapter::class),
                $app->make(SuratKeluarPemeriksaWorkAdapter::class),
                $app->make(SuratKeluarPenandatanganWorkAdapter::class),
                $app->make(SuratTugasPemeriksaWorkAdapter::class),
                $app->make(SuratTugasPenandatanganWorkAdapter::class),
                $app->make(MemorandumApprovalWorkAdapter::class),
            ],
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
