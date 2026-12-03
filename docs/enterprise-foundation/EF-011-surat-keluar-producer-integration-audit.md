# EF-011 - Surat Keluar Producer Integration Audit

Status: READ ONLY AUDIT

Tanggal: 2026-08-04

Mode: PRODUCER AUDIT

Dokumen ini tidak mengubah kode aplikasi, database, migration, producer, consumer, workflow, authorization, policy, UI, PDF, notification, atau arsip.

## 1. Tujuan

EF-011 mengaudit producer Surat Keluar sebelum integrasi ke Enterprise Foundation.

Foundation yang sudah tersedia:

- `tb_workflow_assignment_snapshots`
- `tb_document_actors`
- `tb_document_recipients`
- `tb_document_inbox`

Target EF-011:

1. Menentukan producer Surat Keluar mana yang harus menulis `tb_document_actors`.
2. Menentukan producer Surat Keluar mana yang harus menulis `tb_document_recipients`.
3. Menentukan titik distribusi yang nanti harus menulis `tb_document_inbox`.
4. Menentukan sumber legacy untuk backfill.
5. Menentukan urutan implementasi aman.

## 2. Kesimpulan audit

Surat Keluar saat ini masih memiliki producer aktif berbasis karyawan/user pada beberapa titik.

Ini bukan bug UI.

Ini adalah konsekuensi karena workflow lama masih menyimpan identity ke:

- `pembuat_id`
- `pemeriksa_id`
- `pemeriksa_ids`
- `penandatangan_id`
- `tb_surat_keluar_pemeriksa.karyawan_id`
- `tb_penerima_surat_keluar.id_karyawan`
- `tb_tembusan_suratkeluar.id_karyawan`
- `tb_surat_masuk.tujuan_id`
- `tb_tembusan_suratmasuk.id_karyawan`

Producer integration harus dilakukan sebelum consumer switch.

Jangan memperbaiki ini dari list/detail/PDF.

## 3. File yang diaudit

| File | Fungsi |
| --- | --- |
| `app/Http/Controllers/Rekam/RekamSuratKeluarController.php` | Producer awal Rekam Surat Keluar |
| `app/Http/Controllers/Kotakproses/SuratKeluarController.php` | Producer draft update, kirim, approval, penandatangan, distribusi |
| `app/Models/SuratKeluar.php` | Model transaksi Surat Keluar |
| `app/Models/SuratKeluarPenerima.php` | Model legacy penerima Surat Keluar |
| `app/Models/TembusanSuratKeluar.php` | Model legacy tembusan Surat Keluar |

## 4. Producer awal - Rekam Surat Keluar

File:

`app/Http/Controllers/Rekam/RekamSuratKeluarController.php`

Titik utama:

- `store()` pada line 73.
- validasi pemeriksa masih `exists:tb_karyawan,id_karyawan` pada line 123-127.
- validasi penandatangan masih integer pada line 128.
- payload Surat Keluar menyimpan:
  - `pembuat_id` pada line 259,
  - `pemeriksa_id` pada line 261,
  - `penandatangan_id` pada line 262.
- Surat dibuat via `SuratKeluar::create()` pada line 269.
- penerima disinkronkan via `syncPenerimaRows()` pada line 390.
- tembusan disinkronkan via `syncTembusan()` pada line 391.
- pemeriksa chain disinkronkan via `syncSuratKeluarPemeriksaRelations()` pada line 397.

### 4.1 Actor yang harus dihasilkan

Pada producer Rekam Surat Keluar nanti harus dibuat:

| Actor Role | Source lama | Target canonical |
| --- | --- | --- |
| `creator` | `pembuat_id` / active assignment user pembuat | `tb_document_actors` |
| `reviewer` | `pemeriksa_id`, `pemeriksa_ids`, `tb_surat_keluar_pemeriksa.karyawan_id` | `tb_document_actors` |
| `signer` | `penandatangan_id` | `tb_document_actors` |

Catatan:

Producer baru tidak boleh membuat actor dari `Karyawan` langsung.

Producer harus resolve ke `JabatanAssignment` yang sah, lalu simpan snapshot.

### 4.2 Recipient yang harus dihasilkan

Pada producer Rekam Surat Keluar nanti harus dibuat:

| Recipient | Source lama | Target canonical |
| --- | --- | --- |
| Kepada internal | `kepada[]` / `tb_penerima_surat_keluar.id_karyawan` | `tb_document_recipients` role `document_recipient` |
| Kepada manual/custom | `kepada_custom` | `tb_document_recipients` type `manual` |
| Tembusan internal | `tembusan_ids[]` / `tb_tembusan_suratkeluar.id_karyawan` | `tb_document_recipients` role `document_cc` |
| Tembusan manual/custom | `tembusan_internal_custom`, `tembusan_eksternal` legacy | `tb_document_recipients` type `manual` |

Catatan:

`tembusan_eksternal` dan `tembusan_internal_custom` adalah sumber legacy/backfill, bukan jalur final terpisah.

## 5. Producer update draft - Kotak Proses Surat Keluar

File:

`app/Http/Controllers/Kotakproses/SuratKeluarController.php`

Titik utama:

- `update()` pada line 1024.
- `updateTujuan()` pada line 2643.
- `updateTembusan()` pada line 2740.
- `updatePemeriksa()` pada line 2829.
- `updatePenandatangan()` pada line 3109.
- helper `syncSuratKeluarPemeriksaRelations()` pada line 3577.
- helper `syncPenerimaRows()` pada line 3708.
- helper `syncTembusan()` pada line 3747.

### 5.1 Integrasi yang diperlukan

Jika draft diubah, producer canonical juga harus ikut diperbarui dalam transaksi yang sama.

Target:

- perubahan tujuan memperbarui `tb_document_recipients`;
- perubahan tembusan memperbarui `tb_document_recipients`;
- perubahan pemeriksa memperbarui `tb_document_actors`;
- perubahan penandatangan memperbarui `tb_document_actors`.

Guardrail:

Jangan membuat consumer membaca kombinasi tabel lama + canonical sebagai solusi final.

## 6. Producer kirim draft

File:

`app/Http/Controllers/Kotakproses/SuratKeluarController.php`

Titik:

- `kirim()` pada line 1250.

Saat ini `kirim()` mengubah status:

- draft/revisi
- menjadi `menunggu_persetujuan`

Titik ini tidak perlu membuat actor baru jika actor sudah dibuat saat Rekam/Update.

Namun pada integrasi nanti `kirim()` harus memastikan:

- actor `creator` tersedia;
- actor pemeriksa tersedia;
- actor signer tersedia;
- recipient canonical tersedia;
- tidak ada snapshot kosong.

Jika belum tersedia:

STOP producer integration.

Jangan fallback.

## 7. Producer approval pemeriksa

File:

`app/Http/Controllers/Kotakproses/SuratKeluarController.php`

Titik:

- `approvePemeriksa()` pada line 495.

Pola lama:

- user login dibandingkan ke `tb_surat_keluar_pemeriksa.karyawan_id`;
- fallback legacy ke `pemeriksa_id`;
- status pemeriksa diubah menjadi approved;
- jika pemeriksa terakhir selesai, status menuju penandatangan.

Target integrasi nanti:

- action approval harus memakai active assignment;
- actor `reviewer` harus dicatat sebagai acted/approved;
- `acted_at` pada actor reviewer dapat diisi saat approval;
- consumer belum boleh dipindahkan sebelum producer actor lengkap.

Guardrail:

Jangan menyelesaikan dari consumer list persetujuan.

## 8. Producer penandatangan dan distribusi

File:

`app/Http/Controllers/Kotakproses/SuratKeluarController.php`

Titik:

- `approvePenandatangan()` pada line 1400.
- setelah status selesai, memanggil:
  - `syncInternalSuratKeluarToSuratMasuk()` pada line 1480.
  - `ArsipSipadiService::archiveSuratKeluar()` pada line 1525.

Pola lama:

- penandatangan divalidasi dari `penandatangan_id`;
- setelah selesai, QR dibuat;
- distribusi internal dibuat ke Surat Masuk;
- arsip otomatis dipanggil setelah final.

Target integrasi nanti:

- signer actor harus berasal dari assignment penandatangan;
- saat tanda tangan selesai, actor `signer` diberi `acted_at`;
- distribusi harus membaca `tb_document_recipients`, bukan membangun dari relasi lama;
- arsip producer baru nanti membaca canonical actor/recipient/inbox/artifact.

## 9. Producer distribusi Surat Keluar ke Surat Masuk

File:

`app/Http/Controllers/Kotakproses/SuratKeluarController.php`

Titik:

- `syncInternalSuratKeluarToSuratMasuk()` pada line 1852.
- membuat anchor external pada line 1926.
- membuat Surat Masuk internal per tujuan pada line 1984.
- membuat Tembusan Surat Masuk pada line 2063.

Pola lama:

- tujuan internal diambil dari `tb_penerima_surat_keluar.id_karyawan`;
- tembusan internal diambil dari `tb_tembusan_suratkeluar.id_karyawan`;
- Surat Masuk dibuat via `tb_surat_masuk`;
- Tembusan Surat Masuk dibuat via `tb_tembusan_suratmasuk`;
- identity penerima masih karyawan.

Target integrasi nanti:

| Source canonical | Output |
| --- | --- |
| `document_recipient` assignment | `surat_masuk_recipient` + inbox `surat_masuk` |
| `document_cc` assignment | `surat_masuk_cc` + inbox `tembusan_surat_masuk` |
| manual/external recipient | tidak menghasilkan inbox internal |

Catatan penting:

`Tembusan Surat Masuk` tetap actionable untuk disposisi jika active assignment punya bawahan sah.

Jangan samakan dengan `Tembusan Disposisi`.

## 10. Model legacy yang menjadi sumber backfill

### 10.1 `app/Models/SuratKeluar.php`

Legacy fields:

- `tembusan_eksternal`
- `tembusan_internal`
- `pembuat_id`
- `pemeriksa_id`
- `pemeriksa_ids`
- `penandatangan_id`

Legacy relations:

- `pembuat()`
- `pemeriksa()`
- `penandatangan()`
- `penerima()`
- `tembusanSuratKeluar()`
- `tembusanKaryawan()`

### 10.2 `app/Models/SuratKeluarPenerima.php`

Legacy fields:

- `surat_keluar_id`
- `id_karyawan`
- `nama_penerima`
- `jenis_penerima`

Backfill target:

- assignment recipient jika `id_karyawan` bisa dimapping ke assignment;
- manual recipient jika `id_karyawan` kosong dan `nama_penerima` berisi manual/custom.

### 10.3 `app/Models/TembusanSuratKeluar.php`

Legacy fields:

- `id_surat_keluar`
- `id_karyawan`

Backfill target:

- `document_cc` assignment.

## 11. Implementasi yang direkomendasikan setelah audit

EF-011 merekomendasikan implementasi bertahap:

### Step 1 - Surat Keluar Canonical Producer Service

Buat service khusus, misalnya:

- `SuratKeluarEnterpriseProducer`

Tanggung jawab:

- record creator actor;
- record reviewer actors;
- record signer actor;
- record document recipients;
- record document cc;
- dipanggil dari Rekam/Update/Kirim setelah source legacy valid.

### Step 2 - Integrasi Rekam Surat Keluar

Setelah `SuratKeluar::create()` berhasil:

- record actor creator dari active assignment;
- record reviewer/signature assignment dari pilihan workflow;
- record recipients dari input kepada/tembusan.

### Step 3 - Integrasi Update Draft

Saat tujuan/tembusan/pemeriksa/penandatangan diubah:

- canonical actor/recipient ikut disinkronkan.

### Step 4 - Integrasi Approval

Saat pemeriksa approve:

- actor reviewer diberi `acted_at`.

Saat penandatangan approve:

- actor signer diberi `acted_at`.

### Step 5 - Integrasi Distribusi

Saat surat selesai:

- distribusi membaca recipient canonical;
- membuat Surat Masuk/Tembusan Surat Masuk;
- membuat recipient role `surat_masuk_recipient` dan `surat_masuk_cc`;
- membuat inbox `surat_masuk` dan `tembusan_surat_masuk`.

## 12. Risiko arsitektur sebelum implementasi

| Risiko | Penyebab | Keputusan |
| --- | --- | --- |
| Banyak pilihan masih karyawan-id | UI/input lama berbasis `tb_karyawan` | Producer harus resolve ke assignment sebelum tulis canonical |
| Pemeriksa berantai masih karyawan | `tb_surat_keluar_pemeriksa.karyawan_id` | Backfill dan producer actor wajib assignment |
| Penandatangan masih karyawan | `penandatangan_id` | Resolve ke assignment penandatangan |
| Recipient internal masih karyawan | `tb_penerima_surat_keluar.id_karyawan` | Resolve ke assignment recipient |
| Tembusan internal masih karyawan | `tb_tembusan_suratkeluar.id_karyawan` | Resolve ke assignment cc |
| External anchor Surat Masuk | External surat membuat anchor untuk tembusan | Perlu desain distribusi canonical sebelum implement |
| Arsip dipanggil setelah final | Arsip saat ini membaca source lama | Arsip alignment jangan dilakukan sebelum producer canonical selesai |

## 13. Stop condition

Implementasi berikutnya harus STOP jika ditemukan:

- pilihan UI tidak bisa dimapping ke assignment;
- satu karyawan punya lebih dari satu assignment aktif dan tidak jelas assignment targetnya;
- producer membutuhkan fallback ke jabatan runtime;
- producer ingin menulis data canonical tanpa snapshot;
- distribusi membutuhkan dual read sebagai solusi permanen;
- external anchor tidak bisa direpresentasikan secara canonical.

Jika salah satu terjadi:

laporkan dulu alasan arsitektural.

Jangan membuat workaround.

## 14. Rekomendasi task berikutnya

Task berikutnya:

`TASK-EF-012 - Surat Keluar Producer Integration Implementation`

Mode yang disarankan:

IMPLEMENTATION BERTAHAP

Scope awal:

1. Buat service producer Surat Keluar canonical.
2. Integrasikan hanya pada Rekam Surat Keluar dan Update Draft.
3. Belum switch consumer.
4. Belum ubah distribusi.
5. Belum ubah arsip.

Alasan:

Jika Rekam/Update sudah menghasilkan actor dan recipient canonical, distribusi bisa dilanjutkan pada task berikutnya dengan source yang lebih bersih.

## 15. Konfirmasi audit

EF-011 hanya audit dan dokumentasi.

Tidak ada perubahan:

- workflow,
- business rule,
- database,
- migration,
- producer runtime,
- consumer,
- UI,
- PDF,
- notification,
- authorization,
- policy.
