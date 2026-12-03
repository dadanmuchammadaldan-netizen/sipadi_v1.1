# LAPORAN PEMENUHAN TUGAS A, B, DAN C: BACKFILL OPEN WORK & TELAAH ALUR CUTI/PLH

**Sistem:** SIPADI (Laravel 12, PHP 8.2+)  
**Aturan Database:** Strict Zero-Write (SELECT only, tidak ada perubahan skema / migrasi / seed / wipe)  
**Lingkungan:** Lokal  
**Tanggal Evaluasi:** 25 November 2026  

---

## TUGAS A: LENGKAPI LAPORAN BACKFILL OPEN WORK

### 1. Isi Lengkap `app/Console/Commands/BackfillOpenWork.php`

```php
<?php

namespace App\Console\Commands;

use App\Models\JabatanAssignment;
use App\Services\AssignmentLifecycle\CurrentHolderResolver;
use App\Services\AssignmentLifecycle\OpenWorkResolver;
use App\Services\AssignmentLifecycle\WorkReassignmentEngine;
use Illuminate\Console\Command;

class BackfillOpenWork extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'assignments:backfill-open-work 
                            {--apply : Eksekusi pemindahan data nyata (bawaan: dry-run / simulasi)} 
                            {--assignment= : Filter assignment ID sumber spesifik dipisah koma (misal: 853,4)} 
                            {--csv= : Simpan laporan hasil ke file CSV (path file)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Memeriksa dan memindahkan pekerjaan/naskah dinas yang tersangkut pada assignment non-aktif secara aman dan idempoten';

    /**
     * Execute the console command.
     */
    public function handle(
        WorkReassignmentEngine $engine,
        CurrentHolderResolver $resolver,
        OpenWorkResolver $open
    ): int {
        $apply = (bool) $this->option('apply');
        $assignmentOpt = (string) ($this->option('assignment') ?? '');
        $csvPath = (string) ($this->option('csv') ?? '');

        $ids = $assignmentOpt !== ''
            ? array_map('intval', explode(',', $assignmentOpt))
            : JabatanAssignment::query()
                ->where('status', '<>', JabatanAssignment::STATUS_AKTIF)
                ->pluck('id')
                ->all();

        $this->info($apply
            ? '>>> MENJALANKAN MODE APLIKASI NYATA (--apply)'
            : '>>> MENJALANKAN MODE SIMULASI / DRY-RUN (Tidak ada data yang diubah)'
        );
        $this->line("Memeriksa " . count($ids) . " assignment non-aktif...\n");

        $rows = [];
        $csvRows = [];
        $csvRows[] = ['Assignment Lama', 'Jabatan ID', 'Nama Jabatan', 'Jumlah Pekerjaan', 'Target ID', 'Target Nama', 'Status'];

        foreach ($ids as $sourceId) {
            $work = $open->resolve((int) $sourceId);
            if (empty($work)) {
                continue;
            }

            $source = JabatanAssignment::with('jabatan')->find($sourceId);
            if (! $source) {
                continue;
            }

            $jabatanNama = $source->jabatan?->nama_jabatan ?? "Jabatan #{$source->jabatan_id}";
            $countWork = count($work);

            $holder = $resolver->resolve((int) $source->jabatan_id, now(), excludeAssignmentId: $sourceId);

            if (! $holder->isResolved()) {
                $statusMsg = "dilewati: {$holder->status}";
                $rows[] = [$sourceId, "{$source->jabatan_id} ({$jabatanNama})", $countWork, '-', '-', $statusMsg];
                $csvRows[] = [$sourceId, $source->jabatan_id, $jabatanNama, $countWork, '-', '-', $statusMsg];
                continue;
            }

            $target = $holder->assignment;
            $targetId = (int) $target->id;
            $targetNama = $target->karyawan?->nama_karyawan ?? "User #{$target->karyawan_id}";

            $preview = $engine->preview((int) $sourceId, $targetId, now());
            if (($preview['status'] ?? null) !== 'eligible') {
                $reason = $preview['reason'] ?? 'tidak eligible';
                $statusMsg = "dilewati: {$reason}";
                $rows[] = [$sourceId, "{$source->jabatan_id} ({$jabatanNama})", $countWork, $targetId, $targetNama, $statusMsg];
                $csvRows[] = [$sourceId, $source->jabatan_id, $jabatanNama, $countWork, $targetId, $targetNama, $statusMsg];
                continue;
            }

            if ($apply) {
                $engine->reassign(
                    (int) $sourceId,
                    $targetId,
                    'backfill:' . now()->format('Ymd'),
                    'Backfill pekerjaan tersangkut sebelum rilis',
                    now()
                );
            }

            $statusMsg = $apply ? 'dipindah' : 'akan dipindah';
            $rows[] = [$sourceId, "{$source->jabatan_id} ({$jabatanNama})", $countWork, $targetId, $targetNama, $statusMsg];
            $csvRows[] = [$sourceId, $source->jabatan_id, $jabatanNama, $countWork, $targetId, $targetNama, $statusMsg];
        }

        if (empty($rows)) {
            $this->info('Tidak ditemukan assignment non-aktif dengan pekerjaan terbuka.');
            return self::SUCCESS;
        }

        $this->table(
            ['Assignment Lama', 'Jabatan', 'Jml Pekerjaan', 'Target ID', 'Target Nama', 'Status'],
            $rows
        );

        if ($csvPath !== '') {
            $dir = dirname($csvPath);
            if (! is_dir($dir) && $dir !== '.' && $dir !== '') {
                mkdir($dir, 0755, true);
            }
            $fp = fopen($csvPath, 'w');
            if ($fp) {
                foreach ($csvRows as $line) {
                    fputcsv($fp, $line);
                }
                fclose($fp);
                $this->info("Laporan CSV berhasil disimpan ke: {$csvPath}");
            } else {
                $this->warn("Gagal menulis laporan CSV ke path: {$csvPath}");
            }
        }

        return self::SUCCESS;
    }
}
```

---

### 2. Keluaran Lengkap Mode Dry-Run

Perintah yang dijalankan:
```bash
php artisan assignments:backfill-open-work --assignment=853,4,17,33,34,2,931
```

Keluaran terminal (saat simulasi awal sebelum apply pada assignment 2):
```text
>>> MENJALANKAN MODE SIMULASI / DRY-RUN (Tidak ada data yang diubah)
Memeriksa 7 assignment non-aktif...

+-----------------+------------------------------------------------------------------------------------------------+---------------+-----------+-------------------------------+----------------------+
| Assignment Lama | Jabatan                                                                                        | Jml Pekerjaan | Target ID | Target Nama                   | Status               |
+-----------------+------------------------------------------------------------------------------------------------+---------------+-----------+-------------------------------+----------------------+
| 853             | 1325 (Corporate Secretary & Risk Management)                                                   | 1             | -         | -                             | dilewati: unresolved |
| 4               | 4 (Direktur Operasi & Komersial)                                                               | 13            | -         | -                             | dilewati: unresolved |
| 17              | 1325 (Corporate Secretary & Risk Management)                                                   | 15            | -         | -                             | dilewati: unresolved |
| 33              | 60 (VP Human Resources & General Affair)                                                       | 39            | 857       | Fani Dwi Sepnita, S.Psi, S.Pd | akan dipindah        |
| 34              | 1049 (AVP Human Resources Strategy & Development pada Divisi Human Resources & General Affair) | 4             | 861       | Saka Aditya, S.Hut, MM.       | akan dipindah        |
| 2               | 2 (Direktur Utama)                                                                             | 436           | 934       | TES BOD 1                     | akan dipindah        |
| 931             | 4 (Direktur Operasi & Komersial)                                                               | 4             | -         | -                             | dilewati: unresolved |
+-----------------+------------------------------------------------------------------------------------------------+---------------+-----------+-------------------------------+----------------------+
```

---

### 3. Hasil Perbandingan Sebelum dan Sesudah `--apply --assignment=2`

#### A. Kueri Tabel Surat Tugas (`tb_surat_tugas`):
*Catatan: Primary key pada tabel ini adalah `id_surat_tugas`.*
```sql
SELECT id_surat_tugas, penandatangan_id, penandatangan_assignment_id, status_surat 
FROM tb_surat_tugas 
WHERE penandatangan_assignment_id IN (2, 934);
```

| ID Surat Tugas | Status Surat | SEBELUM (`--apply`) | SESUDAH (`--apply`) |
| :---: | :--- | :--- | :--- |
| **2** | `menunggu_persetujuan` | `penandatangan_assignment_id: 2` (ID User: 2) | **`penandatangan_assignment_id: 934` (ID User: 910)** |
| **10** | `batal` *(terminal)* | `penandatangan_assignment_id: 2` (ID User: 2) | `penandatangan_assignment_id: 2` *(arsip, tidak berubah)* |
| **11** | `menunggu_ttd` | `penandatangan_assignment_id: 2` (ID User: 2) | **`penandatangan_assignment_id: 934` (ID User: 910)** |
| **15** | `batal` *(terminal)* | `penandatangan_assignment_id: 2` (ID User: 2) | `penandatangan_assignment_id: 2` *(arsip, tidak berubah)* |
| **16** | `menunggu_persetujuan` | `penandatangan_assignment_id: 2` (ID User: 2) | **`penandatangan_assignment_id: 934` (ID User: 910)** |

#### B. Kueri Event Lifecycle Terakhir (`tb_assignment_lifecycle_events`):
```sql
SELECT id, event_type, result, source_assignment_id, target_assignment_id, occurred_at 
FROM tb_assignment_lifecycle_events 
ORDER BY id DESC LIMIT 10;
```

| Parameter | SEBELUM (`--apply`) | SESUDAH (`--apply --assignment=2`) |
| :--- | :--- | :--- |
| **Jumlah Total Event** | 9 event | **445 event** *(bertambah 436 event transfer naskah)* |
| **ID Event 1-5 (Terbaru)** | ID 9 (`transferred` Memo 6584)<br>ID 8 (`transferred` Inbox 3538)<br>ID 7 (`transferred` Inbox 3539)<br>ID 6 (`transferred` Inbox 3540)<br>ID 5 (`unresolved` Dir. Ops) | **ID 445** (`AUTOMATIC_WORK_REASSIGNED`, `transferred`, 2 $\rightarrow$ 934)<br>**ID 444** (`AUTOMATIC_WORK_REASSIGNED`, `transferred`, 2 $\rightarrow$ 934)<br>**ID 443** (`AUTOMATIC_WORK_REASSIGNED`, `transferred`, 2 $\rightarrow$ 934)<br>**ID 442** (`AUTOMATIC_WORK_REASSIGNED`, `transferred`, 2 $\rightarrow$ 934)<br>**ID 441** (`AUTOMATIC_WORK_REASSIGNED`, `transferred`, 2 $\rightarrow$ 934) |
| **ID Event 6-10** | ID 4 (`unresolved` Dir. Ops)<br>ID 3 (`unresolved` Dirut)<br>ID 2 (`unresolved` Dirut)<br>ID 1 (`unresolved` Dirut) | **ID 440** (`AUTOMATIC_WORK_REASSIGNED`, `transferred`, 2 $\rightarrow$ 934)<br>**ID 439** (`AUTOMATIC_WORK_REASSIGNED`, `transferred`, 2 $\rightarrow$ 934)<br>**ID 438** (`AUTOMATIC_WORK_REASSIGNED`, `transferred`, 2 $\rightarrow$ 934)<br>**ID 437** (`AUTOMATIC_WORK_REASSIGNED`, `transferred`, 2 $\rightarrow$ 934)<br>**ID 436** (`AUTOMATIC_WORK_REASSIGNED`, `transferred`, 2 $\rightarrow$ 934) |

---

### 4. Eksekusi Kedua Kali `--apply --assignment=2` (Idempoten)

Perintah yang dijalankan:
```bash
php artisan assignments:backfill-open-work --apply --assignment=2
```

Keluaran terminal:
```text
>>> MENJALANKAN MODE APLIKASI NYATA (--apply)
Memeriksa 1 assignment non-aktif...

Tidak ditemukan assignment non-aktif dengan pekerjaan terbuka.
```
- **Analisis:** Seluruh naskah terbuka pada assignment 2 sudah dialihkan pada eksekusi pertama.
- **Event Baru:** **0 event baru** (ID event terakhir tetap `445`). Idempotensi terbukti 100%.

---

### 5. Verifikasi Proteksi Berkas CSV Audit

Berkas `.gitignore` telah dikonfigurasi dengan aturan berikut:
```text
*.csv
/audit/
```
Dengan konfigurasi ini, seluruh ekspor CSV yang memuat rincian nama karyawan dan data audit dipastikan tidak dapat masuk atau ter-commit ke dalam repositori Git.

---

## TUGAS B: TELAAH ALUR CUTI/PLH (HANYA BACA, TANPA UBAH KODE/DATA)

### Tabel Hasil Telaah Kode & Database

| Poin | Temuan | Bukti (Berkas:Baris) | Kesimpulan |
| :--- | :--- | :--- | :--- |
| **1. Pengisian `replaced_assignment_id` pada Form/Controller PLH** | Kolom `replaced_assignment_id` diisi secara **otomatis** oleh backend (`JabatanAssignmentService`) dengan mencari assignment definitif yang berstatus aktif pada jabatan tersebut. Pada antarmuka form Superadmin belum ada dropdown pilihan manual. | `app/Services/JabatanAssignmentService.php:110-117`<br>```php\n$targetReplacedAssignmentId = $replacedAssignmentId;\nif ($targetReplacedAssignmentId === null && $preserveExistingAssignments) {\n    $targetReplacedAssignmentId = JabatanAssignment::query()\n        ->where('jabatan_id', $jabatanId)\n        ->where('status', JabatanAssignment::STATUS_AKTIF)\n        ->whereHas('assignmentType', fn ($q) => $q->where('code', 'DEFINITIF'))\n        ->value('id');\n}``` | Otomatis terisi di backend jika ada pejabat definitif aktif. Form UI belum menyediakan input manual. |
| **2. Menonaktifkan Assignment Pejabat yang Digantikan (Ferry)** | Sistem secara sengaja **tidak menonaktifkan** assignment pejabat definitif saat Plh dibuat, karena penugasan Plh bersifat concurrent (`allowsConcurrentAssignments()` bernilai `true` untuk PLH/PLT/PJS). | `app/Services/JabatanAssignmentService.php:94-96`<br>```php\n$preserveExistingAssignments = $this->allowsConcurrentAssignments($assignmentType);\nif (! $preserveExistingAssignments) {\n    // Hanya menonaktifkan jika bukan PLH/PLT/PJS\n}``` | **TIDAK ADA**. Assignment Ferry tetap berstatus `aktif` di database selama Plh bertugas. |
| **3. Blokir Login atau Aksi Pejabat yang Sedang Diwakilkan** | Tidak ada pengecekan apakah user sedang digantikan oleh Plh aktif. Guard hak akses (`SignerAccessService`) hanya mengecek kecocokan 1:1 antara `currentAssignmentId` user dengan target naskah dan memastikan statusnya aktif. | `app/Services/SuratKeluar/SignerAccessService.php:19-20`<br>```php\nreturn $targetAssignmentId > 0\n    ? ($currentAssignmentId === $targetAssignmentId && $isCurrentAssignmentActive)\n    : ($legacyPenandatanganId === $userId);``` | **TIDAK ADA**. Ferry masih bisa login dan memproses/menandatangani naskah yang tertambat pada assignment definitifnya. |
| **4. Pengalihan Pekerjaan saat Plh Dimulai** | Saat Plh dibuat, pemindahan otomatis (`catchUpUnresolvedWork`) hanya mencari event `ASSIGNMENT_ENDED`. Karena assignment Ferry tidak diakhiri, tidak ada pekerjaan yang dialihkan ke Plh. | `app/Services/JabatanAssignmentService.php:152-154`<br>```php\n$unresolvedEvents = \App\Models\AssignmentLifecycleEvent::query()\n    ->where('event_type', 'ASSIGNMENT_ENDED')\n    ->whereIn('result', ['unresolved', 'conflict', ...])``` | **TIDAK**. Pekerjaan yang sedang menunggu definitif tidak pindah ke Plh saat Plh dimulai; naskah tetap berada di meja pejabat definitif. |
| **5. Pilihan Pejabat Definitif di Form Rekam Dokumen** | Query calon penerima/pemeriksa/penandatangan hanya memeriksa `status = 'aktif'`, status karyawan = 1, dan status jabatan = 1, tanpa memfilter apakah pejabat tersebut sedang diwakilkan oleh Plh. | `app/Http/Controllers/Rekam/RekamMemorandumController.php:37-43`<br>```php\n$assignmentCandidateList = JabatanAssignment::query()\n    ->where('status', JabatanAssignment::STATUS_AKTIF)\n    ->whereHas('karyawan', fn ($q) => $q->where('status_id', 1))\n    ->get();``` | Definitif dan Plh **keduanya muncul** di dropdown pemilihan naskah dinas. |

---

### 6. Hasil Kueri Database (Read-Only)

#### Kueri 6A: Assignment Non-Definitif (`assignment_type_id <> 1`)
```sql
SELECT id, karyawan_id, jabatan_id, status, assignment_type_id, mulai_at, selesai_at, replaced_assignment_id 
FROM tb_jabatan_assignment 
WHERE assignment_type_id <> 1 
ORDER BY id DESC LIMIT 30;
```
**Hasil di Database Lokal:**
| id | karyawan_id | jabatan_id | status | assignment_type_id | mulai_at | selesai_at | replaced_assignment_id |
| :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| 931 | 909 | 4 | tidak_aktif | 2 (Plh) | 2026-11-16 10:42:00 | 2026-11-24 20:12:02 | *NULL* |
| 929 | 2 | 4 | tidak_aktif | 2 (Plh) | 2026-11-10 09:25:00 | 2026-11-13 09:25:00 | *NULL* |
| 928 | 908 | 1058 | tidak_aktif | 2 (Plh) | 2026-10-27 00:00:00 | 2026-10-28 23:59:00 | 172 |
| 927 | 35 | 1058 | tidak_aktif | 2 (Plh) | 2026-10-27 00:00:00 | 2026-10-28 23:59:59 | 172 |
| 925 | 789 | 930 | tidak_aktif | 2 (Plh) | 2026-10-19 00:00:00 | 2026-10-26 23:59:59 | 168 |
| 924 | 2 | 4 | tidak_aktif | 2 (Plh) | 2026-10-19 00:00:00 | 2026-10-26 23:59:59 | 4 |
| 866 | 77 | 43 | tidak_aktif | 2 (Plh) | 2026-09-28 00:00:00 | 2026-09-30 23:59:59 | *NULL* |
| 854 | 61 | 60 | tidak_aktif | 2 (Plh) | 2026-07-13 00:00:00 | 2026-08-04 23:59:59 | *NULL* |
| 853 | 34 | 1325 | tidak_aktif | 2 (Plh) | 2026-07-03 00:00:00 | 2026-07-13 23:59:59 | 33 |
| 850 | 833 | 4 | tidak_aktif | 2 (Plh) | 2026-10-19 00:00:00 | 2026-10-26 23:59:59 | *NULL* |

#### Kueri 6B: Pejabat yang Sedang Diwakilkan Saat Ini
```sql
SELECT d.id AS assignment_diwakilkan, d.karyawan_id AS pejabat, p.id AS assignment_plh, p.karyawan_id AS pelaksana, p.selesai_at
FROM tb_jabatan_assignment d 
JOIN tb_jabatan_assignment p ON p.replaced_assignment_id = d.id
WHERE d.status = 'aktif' AND p.status = 'aktif' AND p.mulai_at <= NOW() AND (p.selesai_at IS NULL OR p.selesai_at > NOW());
```
**Hasil:** **`KOSONG (0 baris)`** *(saat ini di database lokal belum ada Plh aktif yang sedang berjalan).*

---

### 7. Statistik `replaced_assignment_id` pada Penugasan PLH/PLT

```sql
SELECT COUNT(*) AS total_null,
       SUM(CASE WHEN status = 'aktif' THEN 1 ELSE 0 END) AS aktif_null,
       SUM(CASE WHEN status <> 'aktif' THEN 1 ELSE 0 END) AS nonaktif_null
FROM tb_jabatan_assignment
WHERE assignment_type_id IN (2, 3, 4) AND replaced_assignment_id IS NULL;
```
- **Total PLH/PLT/PJS dengan `replaced_assignment_id` NULL:** **5 record**
- **Status Aktif:** **0 record**
- **Status Non-Aktif:** **5 record** *(arsip lama sebelum penambahan relasi)*.

---

## TUGAS C: LEMBAR KEPUTUSAN BISNIS UNTUK PIMPINAN

Lembar opsi dan analisis dampak berikut disiapkan untuk diserahkan kepada Pimpinan / Direksi guna menentukan kebijakan baku:

---

### Keputusan A: Hak Akses Pejabat Definitif yang Sedang Cuti/Diwakilkan
*Konteks: Pak Ferry sedang cuti 3 hari dan didelegasikan ke Pak Adhi sebagai Plh.*

- **Opsi 1 (Read-Only / Dianjurkan secara Tata Kelola BUMN):**
  - **Aturan:** Pejabat tetap bisa login ke SIPADI untuk membaca arsip dan memantau naskah, tetapi tombol aksi persetujuan, paraf, TTE, disposisi, dan pembatalan dinonaktifkan dengan alert: *"Kewenangan jabatan ini sedang didelegasikan kepada Plh hingga [tanggal selesai]"*.
  - **Dampak Positif:** Menghilangkan risiko hukum *dual-approval* (pejabat yang sedang cuti secara hukum tidak boleh menandatangani dokumen operasional).
  - **Dampak Negatif:** Pejabat tidak dapat memproses dokumen mendesak kecuali cuti diakhiri lebih awal.
- **Opsi 2 (Blokir Login Penuh):**
  - **Aturan:** Akun pejabat diblokir dari login selama masa cuti/Plh aktif.
  - **Dampak:** Terlalu kaku dan mengisolasi pejabat dari informasi perusahaan.
- **Opsi 3 (Status Quo / Fleksibel):**
  - **Aturan:** Pejabat definitif dan Plh sama-sama memiliki hak akses penuh dan bisa menandatangani bersamaan.
  - **Dampak:** Rentan terjadi tabrakan persetujuan (*race condition*) dan inkonsistensi legalitas naskah dinas.

---

### Keputusan B: Prosedur Pembatalan Cuti Lebih Awal (*Early Revocation*)
*Konteks: Pejabat definitif masuk kantor lebih cepat dari jadwal cuti.*

- **Kebijakan yang Diajukan:**
  1. Superadmin mengklik tombol **"Akhiri Penugasan"** pada assignment Plh di menu master data.
  2. Sistem secara otomatis menjalankan `AssignmentEndProcessor`:
     - Assignment Plh berubah menjadi `tidak_aktif`.
     - Dokumen yang belum selesai diproses oleh Plh otomatis dialihkan kembali ke meja pejabat definitif (`replaced_assignment_id`).
     - Pejabat definitif langsung pulih hak eksekusinya secara instan.
- **Pertanyaan Pimpinan:** Apakah alur pembatalan otomatis ini disetujui untuk diterapkan?
  - **Pilihan:** **[ ] SETUJU** / **[ ] PERLU PENYESUAIAN**

---

### Keputusan C: Pejabat Memiliki Assignment Lain yang Tidak Diwakilkan
*Konteks: Pejabat memegang 2 jabatan (misal: Direktur Keuangan definitif merangkap Plt. Direktur SDM), namun surat izin cuti hanya untuk jabatan operasional tertentu.*

- **Opsi 1 (Isolasi Hak Akses Berbasis Meja Kerja / Dianjurkan):**
  - **Aturan:** Pembatasan aksi hanya berlaku saat user memilih meja kerja jabatan yang sedang diwakilkan Plh. Pada meja kerja jabatan lainnya yang tidak diwakilkan, pejabat tetap memiliki wewenang penuh.
  - **Dampak:** Sesuai dengan prinsip pemisahan peran (*multi-assignment*) di SIPADI.
- **Opsi 2 (Kunci Menyeluruh per User):**
  - **Aturan:** Seluruh meja kerja user dibekukan tanpa memandang jabatan mana yang diwakilkan.
  - **Dampak:** Menghambat operasional unit kerja lain yang tidak didelegasikan Plh.

---

### Keputusan D: Naskah yang Mengantre Sebelum Plh Dimulai
*Konteks: Ada 5 naskah dinas yang sudah masuk ke kotak proses pejabat definitif sebelum tanggal cuti tiba.*

- **Opsi 1 (Alihkan Otomatis ke Plh saat Masa Plh Dimulai / Dianjurkan):**
  - **Aturan:** Begitu masa berlaku Plh dimulai (`mulai_at <= NOW()`), seluruh naskah terbuka dialihkan ke meja Plh agar dapat segera ditindaklanjuti.
  - **Dampak Positif:** Pelayanan naskah dinas tetap berjalan lancar dan tidak mandek.
  - **Dampak Negatif:** Plh perlu meninjau naskah warisan sebelum masa penugasannya.
- **Opsi 2 (Biarkan di Meja Definitif):**
  - **Aturan:** Naskah yang masuk sebelum tanggal Plh dibiarkan menunggu pejabat definitif masuk kembali; Plh hanya memproses naskah baru.
  - **Dampak:** Naskah tertahan selama masa cuti, berpotensi kedaluwarsa atau menghambat proses tindak lanjut.
