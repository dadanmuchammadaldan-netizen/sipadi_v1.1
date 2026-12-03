<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tb_disposisi_surat_detail_perintah')) {
            Schema::create('tb_disposisi_surat_detail_perintah', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('disposisi_surat_detail_id');
                $table->unsignedInteger('perintah_id');
                $table->timestamps();

                $table->index('disposisi_surat_detail_id', 'idx_disposisi_surat_detail_perintah_detail');
                $table->index('perintah_id', 'idx_disposisi_surat_detail_perintah_master');
                $table->unique(
                    ['disposisi_surat_detail_id', 'perintah_id'],
                    'uq_disposisi_surat_detail_perintah_pair'
                );
            });
        }

        if (! Schema::hasTable('tb_disposisi_suratmasuk_detail_perintah')) {
            Schema::create('tb_disposisi_suratmasuk_detail_perintah', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('disposisi_suratmasuk_detail_id');
                $table->unsignedInteger('perintah_id');
                $table->timestamps();

                $table->index(
                    'disposisi_suratmasuk_detail_id',
                    'idx_disposisi_suratmasuk_detail_perintah_detail'
                );
                $table->index('perintah_id', 'idx_disposisi_suratmasuk_detail_perintah_master');
                $table->unique(
                    ['disposisi_suratmasuk_detail_id', 'perintah_id'],
                    'uq_disposisi_suratmasuk_detail_perintah_pair'
                );
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_disposisi_suratmasuk_detail_perintah');
        Schema::dropIfExists('tb_disposisi_surat_detail_perintah');
    }
};
