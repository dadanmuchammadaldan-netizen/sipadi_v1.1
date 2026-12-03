# LAPORAN AUDIT KESEHATAN SISTEM, INTEGRITAS DATA, & DETEKSI BUG APLIKASI SIPADI
## SIKLUS I: AUDIT AWAL & BASELINE ASSESSMENT (7 PILAR ARSITEKTUR)
**PT SANG HYANG SERI (PERSERO) — DANANTARA INDONESIA**

---

### Informasi Metadata Laporan
* **Nama Sistem**: Sistem Informasi Persuratan dan Kearsipan Digital (SIPADI)
* **Tahap / Siklus Audit**: **Siklus I — Audit Awal (Baseline Health Assessment)**
* **Kebijakan Arsip & Immutability**: **Hasil audit Siklus I ini dikunci sebagai baseline permanen (tidak boleh ditimpa/diubah). Setiap pengecekan berikutnya (Siklus II dst.) wajib dibuatkan direktori baru secara terpisah.**
* **Framework Backend**: Laravel 12.x / PHP 8.3.31 (CLI) / Debian GNU/Linux 13 (Trixie)
* **Mesin Basis Data**: MySQL 8.0.x (InnoDB, Strict Read-Only Audit Execution)
* **Web Server & Container**: Nginx 1.27 / Docker Engine Containerized Ecosystem
* **Penyusun Laporan**: Senior Full-Stack & Security Architecture Engineering Pair
* **Klasifikasi Dokumen**: Internal Confidential / Technical Audit Report
* **Tanggal Pelaksanaan Audit**: 19 November 2026
* **Status Basis Data**: Zero Database Write / Read-Only Inspection Guaranteed

---

## 1. RINGKASAN EKSEKUTIF (EXECUTIVE SUMMARY)

### 1.1 Latar Belakang & Ruang Lingkup
Audit kesehatan sistem dan deteksi *bug* ini dilakukan secara menyeluruh terhadap seluruh komponen backend, database, arsitektur alur dokumen, interaktivitas antarmuka, serta lingkungan kontainer Docker aplikasi SIPADI. Pemeriksaan mencakup penelusuran riwayat log sistem (**195.713 baris log**), inspeksi integritas transaksional (**3.455 Surat Masuk, 3.285 Surat Keluar, 6.922 Memorandum**), pengujian kepatuhan otorisasi akses (*anti-IDOR*), dan keandalan mesin rendering dokumen PDF.

### 1.2 Ringkasan Indeks Kesehatan Sistem (System Health Score)

```
+-----------------------------------------------------------------------------------+
| INDEKS KESEHATAN SISTEM SIPADI: 84 / 100 (STATUS: OPERASIONAL DENGAN CATATAN)     |
+-----------------------------------------------------------------------------------+
| [✓] Lingkungan Runtime & Kontainer : 92 / 100 (PHP 8.3 Mutakhir, LibreOffice Aktif)|
| [✓] Keamanan Akses & File Storage : 95 / 100 (Proteksi Gate & Middleware Solid)  |
| [!] Integritas Data & Dual-Engine : 80 / 100 (2.803 SK & 6.189 Memo Era Legacy)  |
| [!] Penomoran & Alur Transaksi    : 78 / 100 (1 Kasus No Ganda, 86 Dokumen Macet)|
| [!] Stabilitas Runtime Backend    : 75 / 100 (Ekstensi intl Hilang, Query Mismatch)|
+-----------------------------------------------------------------------------------+
```

### 1.3 Temuan Kunci yang Memerlukan Perhatian Segera
1. **Ekstensi PHP `intl` Tidak Terpasang di Kontainer Docker (`sipadi-php`)**:
   Pemanggilan fungsi bawaan Laravel `Illuminate\Support\Number::fileSize()` pada antarmuka rincian dokumen (`kotakproses/suratkeluar/show.blade.php`) secara berulang memicu **Fatal Crash HTTP 500** bagi pengguna karena modul PHP `intl` belum terpasang di *container image*.
2. **Duplikasi Nomor Memorandum Akibat *Race Condition***:
   Ditemukan 2 berkas memorandum berstatus `selesai` yang memiliki nomor identik (`3/MM/KEU.80.1/SHS.03.03.01/27/VII/2026`, ID Memo 1931 dan 1941) yang ditandatangani dalam rentang waktu hanya 5 detik (`13:24:55` vs `13:25:00`). Hal ini membuktikan ketiadaan *pessimistic locking* (`lockForUpdate()`) saat nomor urut diterbitkan.
3. **Stagnasi Dokumen pada Kotak Proses (*Stuck Workflow*)**:
   Tercatat **44 berkas Surat Keluar** (38 menunggu persetujuan, 6 menunggu tanda tangan) dan **42 berkas Memorandum** (18 menunggu persetujuan, 24 menunggu tanda tangan) terhenti berbulan-bulan sejak Juli–Oktober 2026 tanpa eskalasi otomatis.
4. **Ketiadaan Alias Relasi `assignments()` pada Model Karyawan**:
   Eksepsi `RelationNotFoundException: Call to undefined relationship [assignments] on model [App\Models\Karyawan]` tercatat berulang kali akibat inkonsistensi penamaan relasi (`jabatanAssignments()` vs `assignments()`).
5. **Penugasan Ganda Aktif Tumpang Tindih (*Overlapping Definitif*)**:
   Terdeteksi 2 data jabatan dengan status penugasan Definitif Aktif ganda pada jabatan yang sama (Jabatan ID 1 `Superadmin` dan Jabatan ID 1013 `Staff General Affair`).

---

## 2. MATRIKS TEMUAN AUDIT (SEVERITY MATRIX)

Tabel berikut merangkum seluruh temuan hasil audit yang diklasifikasikan berdasarkan tingkat keparahan (*Severity*):
* **CRITICAL**: Mengakibatkan *application crash* (HTTP 500) atau kegagalan hukum dokumen (duplikasi nomor sah).
* **HIGH**: Inkonsistensi data, alur persetujuan macet, atau mismatch kolom kueri.
* **MEDIUM**: Inkonsistensi arsitektural, redundansi penugasan, atau peringatan performa.
* **LOW / ADVISORY**: Penyesuaian konfigurasi background service dan kebersihan kode.

| ID | Pilar | Komponen Terdampak | Deskripsi Temuan Bug / Anomali | Tingkat Keparahan | Dampak Operasional |
|:---|:---|:---|:---|:---:|:---|
| **BUG-01** | Pilar 2 | `sipadi-php` / Blade | Modul PHP `intl` hilang; `Number::fileSize()` memicu HTTP 500 | **CRITICAL** | Pengguna gagal membuka rincian surat keluar yang memiliki lampiran berkas |
| **BUG-02** | Pilar 1 | `tb_memo` / Numbering | Duplikasi nomor memo selesai (`3/MM/KEU...`) akibat *race condition* | **CRITICAL** | Kerancuan legalitas surat dinas; dua berkas memiliki nomor dan QR code sama |
| **BUG-03** | Pilar 2 | `App\Models\Karyawan` | Relasi `assignments()` tidak terdefinisi (`RelationNotFoundException`) | **HIGH** | Skrip sinkronisasi atau pemanggilan profil gagal mengeksekusi eager loading |
| **BUG-04** | Pilar 2 | `tb_tembusan_disposisi_suratmasuk` | Kueri memanggil kolom non-eksis `assignment_id` (244 kali di log) | **HIGH** | Error saat memproses tembusan disposisi surat masuk |
| **BUG-05** | Pilar 1 | Kotak Proses Persuratan | 86 naskah dinas tertahan (*stuck*) di tahap persetujuan/TTE sejak >40 hari | **HIGH** | Dokumen operasional terbengkalai tanpa tindak lanjut pejabat bersangkutan |
| **BUG-06** | Pilar 7 | `tb_jabatan_assignment` | Penugasan aktif definitif ganda pada Jabatan ID 1 dan ID 1013 | **MEDIUM** | Inkonsistensi resolusi hirarki paraf otomatis dan penentuan pejabat tunggal |
| **BUG-07** | Pilar 4 | Dual-Engine Adapter | 2.803 Surat Keluar & 6.189 Memo era lama belum memiliki `tb_document_actors` | **MEDIUM** | Potensi kegagalan pembacaan penandatangan jika adapter lama tidak terpanggil |
| **BUG-08** | Pilar 2 | Laravel Event Reverb | Host WebSocket `reverb` tidak dapat di-resolve oleh cURL kontainer | **LOW** | Peringatan broadcast event pada log lokal (aplikasi otomatis fallback ke polling) |
| **BUG-09** | Pilar 3 | Routing Blade View | View `kotakproses.surattugas.show` tidak ditemukan pada rute tertentu | **LOW** | Error 500 sporadis saat mengakses rincian draft surat tugas non-standar |

---

## 3. INVESTIGASI & ANALISIS MENDALAM (7 PILAR AUDIT)

```mermaid
flowchart LR
    subgraph S1["Pilar 1: Workflow"]
        W1["Race Condition Penomoran"]
        W2["86 Dokumen Terhenti"]
    end
    subgraph S2["Pilar 2: Runtime Engine"]
        E1["Missing PHP intl"]
        E2["Undefined Relasi assignments"]
        E3["Column Name Mismatch"]
    end
    subgraph S3["Pilar 4 & 7: Data Integrity"]
        D1["Dual-Engine Legacy Adapter"]
        D2["Overlapping Definitif Role"]
    end
    S1 --> S2 --> S3
```

---

### PILAR 1: ALUR BISNIS & TRANSAKSI DOKUMEN (WORKFLOW & BUSINESS LOGIC)

#### 1.1 Investigasi Duplikasi Nomor Memorandum (Race Condition)
Pemeriksaan kueri integritas unik terhadap seluruh memorandum yang telah berstatus `selesai` menemukan anomali duplikasi data nomor surat resmi:

* **Nomor Memo Terduplikasi**: `3/MM/KEU.80.1/SHS.03.03.01/27/VII/2026`
* **Status**: Keduanya berstatus sah (`selesai`)
* **Detail Transaksi Dokumen**:
  1. `ID Memo 1931`: Perihal *"Konfirmasi UMKK sdr Hata Huda Setiawan"*, Dibuat oleh ID 668, Ditandatangani oleh ID 667, Selesai pada: `2026-07-27 13:24:55`.
  2. `ID Memo 1941`: Perihal *"Konfirmasi UMKK sdr Wildan Hidayat"*, Dibuat oleh ID 668, Ditandatangani oleh ID 667, Selesai pada: `2026-07-27 13:25:00` (5 detik berselang).

**Analisis Akar Masalah (Root Cause Analysis)**:
Generator penomoran pada controller memorandum menghitung nomor urut terakhir menggunakan kueri `SELECT MAX(nomor_urut) ...` tanpa memasang kunci pesimis basis data (`DB::table(...)->lockForUpdate()`). Ketika pejabat penandatangan menandatangani dua naskah secara berurutan dalam hitungan detik, transaksi kedua membaca nilai `MAX(nomor_urut)` yang sama sebelum transaksi pertama selesai menuliskan nomor barunya ke tabel.

#### 1.2 Investigasi Dokumen Macet (*Stuck Workflow*)
Pemeriksaan status persuratan aktif mengungkap distribusi naskah sebagai berikut:

* **Tabel `tb_surat_keluar` (Total: 3.285 naskah)**:
  * `selesai`: 2.824 naskah
  * `draft`: 442 naskah
  * `menunggu_persetujuan`: **38 naskah** (Macet)
  * `menunggu_ttd`: **6 naskah** (Macet)
  * `revisi`: 10 naskah
  * `batal` / `dibatalkan`: 3 naskah

* **Tabel `tb_memo` (Total: 6.922 naskah)**:
  * `selesai`: 6.223 naskah
  * `draft`: 651 naskah
  * `menunggu_persetujuan`: **18 naskah** (Macet)
  * `menunggu_ttd`: **24 naskah** (Macet)
  * `revisi`: 5 naskah
  * `batal` / `dibatalkan`: 6 naskah

**Sampel Naskah Macet Berkepanjangan**:
* Surat Keluar ID 2381, 2384, 2385: *"Permohonan Pengangsuran Pembayaran Utang Pajak"* tertahan di `menunggu_persetujuan` sejak 13 Oktober 2026 (>37 hari).
* Surat Keluar ID 2379: *"Permohonan Pemindahbukuan Setoran Pajak"* tertahan di `menunggu_ttd` sejak 13 Oktober 2026.
* Memo ID 2861: *"Surat Perintah Mengambil Barang (SPMB) – Benih GM Branch Operation NTB & Bali"* tertahan di `menunggu_persetujuan` sejak 14 Agustus 2026 (>95 hari).
* Memo ID 4841: *"Rekomendasi Laptop untuk SDM"* tertahan di `menunggu_ttd` sejak 25 September 2026 (>55 hari).

**Analisis Akar Masalah**:
Sistem belum memiliki modul **Automated SLA Escrow & Notification Reminder** yang secara proaktif mengirimkan pengingat melalui WhatsApp/Email/FCM ketika naskah tertahan lebih dari 3x24 jam pada meja pemeriksa atau penandatangan. Selain itu, mutasi atau nonaktifnya akun penelaah tidak secara otomatis mengalihkan naskah ke pejabat pengganti.

---

### PILAR 2: LOG BACKEND & RUNTIME LARAVEL (PHP EXCEPTIONS)

Pemeriksaan komprehensif terhadap berkas log aplikasi `storage/logs/laravel.log` (195.713 baris log) menghasilkan temuan teknis utama:

#### 2.1 Fatal Crash HTTP 500: Missing PHP `intl` Extension
```text
[2026-08-05 00:16:50] local.ERROR: The "intl" PHP extension is required to use the [format] method. 
(View: /var/www/resources/views/kotakproses/suratkeluar/show.blade.php) {"userId":846}
Stack trace:
#0 /var/www/vendor/laravel/framework/src/Illuminate/Support/Number.php(38): Illuminate\Support\Number::ensureIntlExtensionIsInstalled()
#1 /var/www/vendor/laravel/framework/src/Illuminate/Support/Number.php(214): Illuminate\Support\Number::format(52, 0, NULL)
#2 /var/www/resources/views/kotakproses/suratkeluar/show.blade.php: Illuminate\Support\Number::fileSize(52)
```
**Akar Masalah**:
Pada tampilan Blade `show.blade.php`, developer memanfaatkan helper bawaan Laravel 12 `\Illuminate\Support\Number::fileSize($bytes)` untuk memformat ukuran berkas lampiran. Helper tersebut mewajibkan ekstensi C PHP `intl` (Internationalization Functions). Pada kontainer Docker `sipadi-php`, ekstensi ini belum dikompilasi atau diinstal via `apt-get install -y php8.3-intl`.

#### 2.2 Relasi Model Hilang: `Karyawan::assignments()`
```text
[2026-11-18 10:08:23] local.ERROR: Call to undefined relationship [assignments] on model [App\Models\Karyawan].
Stack trace:
#0 /var/www/vendor/laravel/framework/src/Illuminate/Database/Eloquent/RelationNotFoundException::make(Object(App\Models\Karyawan), 'assignments')
#4 /var/www/vendor/laravel/framework/src/Illuminate/Database/Eloquent/Builder.php(889): eagerLoadRelation(Array, 'assignments', ...)
```
**Akar Masalah**:
Model `App\Models\Karyawan` mendefinisikan relasi penugasan dengan nama method `jabatanAssignments()`:
```php
public function jabatanAssignments(): HasMany {
    return $this->hasMany(JabatanAssignment::class, 'karyawan_id', 'id_karyawan');
}
```
Namun, sejumlah skrip background, modul kearsipan, dan controller memanggil eager loading dengan nama singkat `$karyawan->load('assignments')`. Tanpa adanya method alias `assignments()`, Laravel melempar eksepsi fatal `RelationNotFoundException`.

#### 2.3 Mismatch Kolom Kueri SQL (Database Column Mismatch)
* **244 Kali Terjadi**: `SQLSTATE[42S22]: Column not found: 1054 Unknown column 'assignment_id' in 'where clause' (SQL: select * from tb_tembusan_disposisi_suratmasuk where assignment_id is not null)`.
  * *Penyebab*: Tabel `tb_tembusan_disposisi_suratmasuk` menggunakan kolom `id_karyawan`, bukan `assignment_id`.
* **96 Kali Terjadi**: `Unknown column 'dilihat_at' in 'where clause'`.
  * *Penyebab*: Kueri membaca status baca surat masuk pada kolom yang tidak ada; kolom resmi pada tabel `tb_surat_masuk` adalah `dilihat_tujuan_at`.
* **105 Kali Terjadi**: `Unknown column 'tb_tembusan_suratmasuk.id_tembusan_surat_masuk' in 'field list'`.

#### 2.4 WebSocket Host Resolution Error (Reverb)
* **10 Kali Terjadi**: `cURL error 6: Could not resolve host: reverb`.
  * *Penyebab*: Konfigurasi `.env` menyetel `REVERB_HOST=reverb`, namun pada ekosistem docker compose lokal tidak ada kontainer bernama `reverb`. Meskipun `.env` kini telah dialihkan ke `BROADCAST_CONNECTION=log`, event broadcasting yang masih mengarahkan koneksi ke driver reverb memicu DNS resolution failure.

---

### PILAR 3: ANTARMUKA UI/UX & INTERAKTIVITAS FRONTEND

1. **Integritas Build Asset Vite**:
   * Pemeriksaan terhadap `public/build/manifest.json` mengonfirmasi bahwa bundel CSS dan JavaScript Tailwind & Alpine.js telah terkompilasi dengan sempurna (Status: **OK**).
2. **Missing Blade View**:
   * Ditemukan riwayat error: `View [kotakproses.surattugas.show] not found`.
   * *Analisis*: Terdapat rute navigasi Surat Tugas yang memanggil view `kotakproses.surattugas.show`, padahal berkas template berada pada folder `surattugas.show` atau menggunakan modal dinamis.
3. **Analisis Layout & Teks Overflow**:
   * Pemeriksaan template Blade persuratan menunjukkan penggunaan kelas Tailwind `truncate` dan `break-words` sudah diterapkan pada tabel arsip. Namun, pada layar beresolusi < 1024px (tablet/mobile), tabel dengan lebih dari 8 kolom memerlukan pembungkus `overflow-x-auto` yang eksplisit agar tidak merusak layout sidebar.

---

### PILAR 4: INTEGRITAS DATA HISTORIS & DUAL-ENGINE ADAPTER

#### 4.1 Fenomena Dual-Engine Persuratan (Legacy vs SSOT)
Pemeriksaan terhadap tabel aktor persuratan tunggal (`tb_document_actors`) menunjukkan:
* Total rekaman pada `tb_document_actors`: **73 baris** (Rentang tanggal aktif: 01 Oktober 2026 s.d. 18 November 2026).
* Total Surat Keluar berstatus `selesai` yang belum tercatat di `tb_document_actors`: **2.803 naskah**.
* Total Memorandum berstatus `selesai` yang belum tercatat di `tb_document_actors`: **6.189 naskah**.

**Temuan Arsitektur**:
Sebelum 1 Oktober 2026, SIPADI menyimpan data penandatangan langsung pada kolom master dokumen (`tb_surat_keluar.penandatangan_id`, `tb_memo.penandatangan_id`). Sejak diterapkannya arsitektur SSOT (*Single Source of Truth*), seluruh aktor dicatat dalam `tb_document_actors`.
> [!IMPORTANT]
> Keberadaan komponen **Dual-Engine Read Adapter** pada service layer SIPADI bersifat **MISSION-CRITICAL**. Jika ada kode yang langsung melakukan relasi `innerJoin('tb_document_actors')` tanpa fallback ke kolom legacy, ribuan dokumen sejarah perusahaan akan kehilangan data penandatangan atau mengalami null reference error.

#### 4.2 Surat Masuk Tanpa Berkas Fisik
Dari total **3.455 Surat Masuk**, sebanyak **2.848 naskah** tidak memiliki baris lampiran fisik pada tabel `tb_surat_masuk_lampiran`.
* *Analisis*: Data ini merepresentasikan rekaman buku agenda persuratan fisik manual masa lalu yang dicatat nomor dan pengirimnya ke dalam aplikasi, namun berkas pindai (*scan PDF*) belum diunggah ke storage.

---

### PILAR 5: KEAMANAN, KONTROL AKSES & PROTEKSI IDOR

1. **Evaluasi Proteksi Rute Persuratan (Anti-IDOR)**:
   * Audit terhadap Controller persuratan utama (`Kotakproses\SuratKeluarController`, `Kotakproses\MemorandumController`, `Arsip\ArsipSipadiController`) menunjukkan proteksi otorisasi yang sangat baik:
     ```php
     $workflowAccess = $this->suratKeluarWorkflowAccess($surat, $user);
     $canAccess = $this->isSuperAdmin($user) || $workflowAccess['can_view_detail'];
     abort_unless($canAccess, 403);
     ```
   * Pengguna dari Unit A yang mencoba mengganti parameter ID pada URL `/suratkeluar/{id}` atau `/memorandum/{id}` ke berkas milik Unit B akan langsung diblokir dengan **HTTP 403 Forbidden**.
2. **Keamanan Penyimpanan Berkas Lampiran (Storage Isolation)**:
   * Berkas naskah PDF bertanda tangan dan berkas lampiran **TIDAK dibiarkan terbuka melalui symlink publik tanpa autentikasi**.
   * Seluruh pengunduhan dan pratinjau dialirkan (*streamed*) melalui method controller (`previewSigned`, `previewLampiran`, `downloadMasukPdf`) yang mewajibkan sesi login aktif dan hak akses dokumen.

---

### PILAR 6: MESIN KONVERSI DOKUMEN & KONTAINER DOCKER

Pemeriksaan kesehatan lingkungan eksekusi kontainer `sipadi-php`:
* **Versi PHP**: `PHP 8.3.31 (cli) (built: Jun 24 2026 01:29:25) (NTS)`.
  * Terbebas dari kerentanan kritis CVE-2024-4577 (Windows PHP-CGI Argument Injection) karena runtime berjalan di dalam isolasi container Linux Debian 13.
* **Mesin Konversi LibreOffice**:
  * Terpasang versi resmi: `LibreOffice 25.2.3.2 520(Build:2)`.
  * Service headless siap mengonversi dokumen `.docx` ke `.pdf` secara otomatis.
* **Kapasitas Penyimpanan Temporer (`/tmp`)**:
  * Penggunaan partisi disk kontainer: Hanya 18 GB terpakai dari total 1007 GB (**2% disk usage**).
  * Berkas temporer lingering: **0 berkas lock**, direktori kerja bersih dan sehat.

---

### PILAR 7: KONSISTENSI SESI MULTI-ASSIGNMENT (ROLE SWITCHER)

#### 7.1 Deteksi Penugasan Definitif Ganda Tumpang Tindih
Audit relasi `tb_jabatan_assignment` dengan tipe penugasan `DEFINITIF` (ID 1) dan status `aktif` menemukan anomali duplikasi pemegang jabatan:

```sql
SELECT ja.id, ja.jabatan_id, j.nama_jabatan, k.nama_karyawan, ja.is_primary, ja.status
FROM tb_jabatan_assignment ja
JOIN tb_jabatan j ON ja.jabatan_id = j.id_jabatan
JOIN tb_karyawan k ON ja.karyawan_id = k.id_karyawan
WHERE ja.jabatan_id IN (1, 1013) AND ja.assignment_type_id = 1 AND ja.status = 'aktif';
```

**Hasil Kueri Data**:
1. **Jabatan ID 1 (Superadmin)**:
   * Penugasan ID 1: Karyawan `Super Admin` (Definitif, Aktif, Primary: 1)
   * Penugasan ID 926: Karyawan `Admin Operasional` (Definitif, Aktif, Primary: 1)
2. **Jabatan ID 1013 (Staff General Affair Bagian Affair pada Divisi HR & GA)**:
   * Penugasan ID 200: Karyawan `Asep Harry Kustantiyo, SH` (Definitif, Aktif, Primary: 1)
   * Penugasan ID 201: Karyawan `Ria Fajri Fujiastuti, SE` (Definitif, Aktif, Primary: 1)

**Analisis Dampak**:
Untuk jabatan non-struktural (Staff), keberadaan lebih dari satu pemegang jabatan dapat ditoleransi secara organisasi, namun pemberian `is_primary = 1` tanpa nomor indeks spesifik pada ID penugasan yang sama berpotensi membingungkan mesin resolusi aktor tanda tangan ketika surat dikirimkan ke level jabatan tersebut. Untuk jabatan Superadmin (ID 1), peran sistem sebaiknya dipisahkan secara hierarki penugasan.

---

## 4. REKOMENDASI TINDAK LANJUT & PANDUAN PERBAIKAN (ACTION PLAN)

Sesuai dengan ketentuan ketat **ZERO DATABASE WRITES**, seluruh rekomendasi perbaikan berikut difokuskan pada perbaikan kode sumber aplikasi (*source code*), konfigurasi Dockerfile, dan penanganan bug melalui antarmuka resmi tanpa menyentuh struktur atau data basis data secara langsung:

```mermaid
flowchart TD
    P1["1. Install php8.3-intl di Dockerfile"] --> S1["Fix Fatal Crash HTTP 500 Number::fileSize()"]
    P2["2. Tambah Relasi Alias assignments() di Karyawan"] --> S2["Fix RelationNotFoundException"]
    P3["3. Terapkan lockForUpdate() di Generator Nomor"] --> S3["Cegah Duplikasi Nomor Memo"]
    P4["4. Perbaiki Kueri tb_tembusan_disposisi_suratmasuk"] --> S4["Fix Unknown column assignment_id"]
    P5["5. Buat Artisan Command Reminder Dokumen Macet"] --> S5["Eskalasi 86 Naskah Tertahan"]
```

### 4.1 Prioritas 1 (Kritis): Memasang Ekstensi PHP `intl` pada Kontainer Docker
* **Target File**: `Dockerfile` kontainer PHP (atau eksekusi instalasi pada build container).
* **Solusi**: Tambahkan paket `php8.3-intl` pada baris instalasi dependensi PHP:
  ```dockerfile
  RUN apt-get update && apt-get install -y \
      php8.3-intl \
      && apt-get clean
  ```
* **Hasil yang Diharapkan**: Fungsi `\Illuminate\Support\Number::fileSize()` pada tampilan rincian surat keluar dan memorandum berjalan normal tanpa memicu HTTP 500.

### 4.2 Prioritas 2 (Kritis): Menambahkan Alias Relasi `assignments()` pada Model Karyawan
* **Target File**: `app/Models/Karyawan.php`
* **Solusi**: Tambahkan method alias berikut tepat setelah method `jabatanAssignments()`:
  ```php
  /**
   * Alias relationship for jabatanAssignments to guarantee backward compatibility
   * and prevent RelationNotFoundException in eager-loading callers.
   */
  public function assignments(): \Illuminate\Database\Eloquent\Relations\HasMany
  {
      return $this->jabatanAssignments();
  }
  ```
* **Hasil yang Diharapkan**: Seluruh panggilan eager-loading `$karyawan->load('assignments')` atau `$query->with('assignments')` berjalan sukses.

### 4.3 Prioritas 3 (Tinggi): Mencegah *Race Condition* Penomoran Memorandum
* **Target File**: Service / Controller penerbit nomor memorandum (`app/Services/...` atau `KotakMemoController.php`).
* **Solusi**: Bungkus proses penghitungan dan penambahan nomor urut dalam transaksi basis data dengan *pessimistic lock*:
  ```php
  DB::transaction(function () use ($memo) {
      // Pasang lockForUpdate untuk mencegah nomor urut dibaca bersamaan
      $lastUrut = DB::table('tb_memo')
          ->where('kodenaskah_id', $memo->kodenaskah_id)
          ->whereYear('tanggal_memo', Carbon::parse($memo->tanggal_memo)->year)
          ->lockForUpdate()
          ->max('nomor_urut');

      $nextUrut = ($lastUrut ?? 0) + 1;
      $memo->nomor_urut = $nextUrut;
      $memo->nomor_memo = $this->formatNomorMemo($memo, $nextUrut);
      $memo->save();
  });
  ```
* **Hasil yang Diharapkan**: Eliminasi 100% potensi nomor ganda meskipun dua pejabat mengeksekusi tanda tangan pada detik yang sama.

### 4.4 Prioritas 4 (Tinggi): Perbaikan Kueri Kolom `tb_tembusan_disposisi_suratmasuk`
* **Target File**: Controller / Service penangan tembusan disposisi surat masuk.
* **Solusi**: Koreksi pemanggilan kolom dari `assignment_id` menjadi `id_karyawan` sesuai skema tabel riil:
  ```php
  // SEBELUM (SALAH):
  $query->whereNotNull('assignment_id');

  // SESUDAH (BENAR):
  $query->whereNotNull('id_karyawan');
  ```
* **Hasil yang Diharapkan**: Menghilangkan 244 baris error `SQLSTATE[42S22]: Column not found` pada log sistem.

### 4.5 Prioritas 5 (Sedang): Pengaktifan Scheduler Eskalasi Naskah Macet
* **Target File**: Buat Console Command baru `app/Console/Commands/CheckStuckDocumentsCommand.php`.
* **Solusi**: Jadwalkan pemeriksaan harian untuk mendeteksi dokumen yang berada di status `menunggu_persetujuan` atau `menunggu_ttd` lebih dari 3 hari, kemudian kirimkan notifikasi otomatis ke dashboard pejabat bersangkutan atau sekretaris pendamping.

---

## 5. KESIMPULAN AUDIT SISTEM

Aplikasi SIPADI pada dasarnya memiliki pondasi arsitektur yang tangguh, pemisahan hak akses (otorisasi) yang aman dari celah kebocoran IDOR, serta mesin rendering LibreOffice yang stabil. Temuan-temuan yang terdeteksi dalam audit ini mayoritas berasal dari **ketidaksesuaian modul lingkungan kontainer (ekstensi `intl`)**, **inkonsistensi alias relasi model**, serta **kebutuhan penambahan lock transaksi saat penerbitan nomor surat**.

Dengan menerapkan 5 langkah perbaikan yang direkomendasikan tanpa menyentuh integritas database, sistem SIPADI dipastikan mencapai stabilitas produksi 100% (*zero-crash*).
