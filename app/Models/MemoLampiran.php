<?php

namespace App\Models;

use App\Services\StoragePathService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class MemoLampiran extends Model
{
    /**
     * MODEL: MemoLampiran
     * - File lampiran memo
     * - Dipakai ulang oleh Arsip / Gambar Terlampir
     */
    protected $table = 'tb_memo_lampiran';

    protected $fillable = [
        'memo_id',
        'nama_file',
        'path_file',
        'tipe_file',
        'ukuran_file',
        'uploaded_by',
    ];

    public function memo()
    {
        return $this->belongsTo(Memo::class, 'memo_id', 'id_memo');
    }

    public function uploader()
    {
        return $this->belongsTo(Karyawan::class, 'uploaded_by', 'id_karyawan');
    }

    public function resolvedPublicUrl(): ?string
    {
        return StoragePathService::resolvePublicUrl($this->path_file);
    }

    public function deleteStoredFile(): void
    {
        foreach (StoragePathService::candidateRelativePaths($this->path_file) as $candidatePath) {
            Storage::disk('local')->delete($candidatePath);
            Storage::disk('public')->delete($candidatePath);
        }
    }
}
