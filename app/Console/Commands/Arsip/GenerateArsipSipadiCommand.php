<?php

namespace App\Console\Commands\Arsip;

use App\Services\Arsip\ArsipSipadiService;
use Illuminate\Console\Command;

class GenerateArsipSipadiCommand extends Command
{
    protected $signature = 'arsip:sipadi-generate {modul} {id} {--actor=}';

    protected $description = 'Generate arsip SIPADI secara manual untuk pengujian mesin arsip.';

    public function handle(ArsipSipadiService $arsipService): int
    {
        $modul = (string) $this->argument('modul');
        $id = (int) $this->argument('id');
        $actorId = (int) ($this->option('actor') ?: 1);

        if ($id <= 0) {
            $this->error('ID sumber harus angka lebih dari 0.');
            return self::FAILURE;
        }

        if (! in_array($modul, ['surat_masuk', 'surat_keluar', 'memorandum'], true)) {
            $this->error('Modul tidak valid. Gunakan: surat_masuk, surat_keluar, memorandum.');
            return self::FAILURE;
        }

        $existing = $arsipService->ensureNotDuplicate($modul, $id, 1);
        if ($existing) {
            $this->warn('arsip already exists');
            $this->line('modul: ' . $modul);
            $this->line('sumber_id: ' . $id);
            $this->line('arsip_id: ' . $existing->id_arsip_sipadi);
            $this->line('status: ' . $existing->arsip_status);
            $this->line('files_count: ' . $existing->files()->count());
            $this->line('akses_count: ' . $existing->akses()->count());
            return self::SUCCESS;
        }

        $arsip = match ($modul) {
            'surat_masuk' => $arsipService->archiveSuratMasuk($id, $actorId),
            'surat_keluar' => $arsipService->archiveSuratKeluar($id, $actorId),
            'memorandum' => $arsipService->archiveMemorandum($id, $actorId),
        };

        if (! $arsip) {
            $this->error('Generate arsip gagal: sumber data tidak ditemukan atau gagal diproses.');
            $this->line('modul: ' . $modul);
            $this->line('sumber_id: ' . $id);
            return self::FAILURE;
        }

        $this->info('Generate arsip sukses');
        $this->line('modul: ' . $modul);
        $this->line('sumber_id: ' . $id);
        $this->line('arsip_id: ' . $arsip->id_arsip_sipadi);
        $this->line('status: ' . $arsip->arsip_status);
        $this->line('files_count: ' . $arsip->files()->count());
        $this->line('akses_count: ' . $arsip->akses()->count());

        return self::SUCCESS;
    }
}
