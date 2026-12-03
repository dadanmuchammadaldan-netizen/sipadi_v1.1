# EF-002 — Public SQL Backup Read-Only Audit

Status: READ ONLY AUDIT

Tanggal: 2026-08-03

Sumber audit:

`E:\db_server_backup\20260618153838.sql`

Backup metadata:

- Database: `sipadi`
- Backup time: 2026-06-18 15:39:02
- Ukuran file: sekitar 27 MB

Tidak ada import database.

Tidak ada patch runtime.

Tidak ada test.

## 1. Kesimpulan awal

Backup public cukup untuk menyusun blueprint dan mapping migration awal.

Namun backup ini terlihat berasal dari fase pre-Assignment-First penuh.

Tabel berikut belum ditemukan pada backup public:

- `tb_jabatan_assignment`
- `tb_assignment_type`
- `tb_workflow_assignment_snapshots`

Artinya server public belum memiliki pondasi Assignment First yang saat ini sudah dikembangkan di lokal.

Konsekuensi:

- Jangan langsung switch workflow ke Assignment First tanpa migration schema.
- Jangan langsung drop kolom lama.
- Wajib tambah schema assignment terlebih dahulu.
- Wajib backfill assignment dari `tb_karyawan.jabatan_id` dan struktur jabatan yang ada.

## 2. Tabel utama yang ditemukan

### Master identity

- `tb_karyawan`
- `tb_jabatan`
- `tb_level`
- `tb_lvjabatan`
- `tb_hirarki`

### Surat Keluar

- `tb_surat_keluar`
- `tb_penerima_surat_keluar`
- `tb_tembusan_suratkeluar`
- `tb_surat_keluar_lampiran`
- `tb_surat_keluar_pemeriksa`

### Surat Masuk

- `tb_surat_masuk`
- `tb_surat_masuk_cc`
- `tb_surat_masuk_lampiran`
- `tb_tembusan_suratmasuk`

### Disposisi

- `tb_disposisi_suratmasuk`
- `tb_disposisi_suratmasuk_detail`
- `tb_disposisi_surat`
- `tb_disposisi_surat_detail`
- `tb_disposisi_memo`
- `tb_disposisi_detail`

### Memorandum

- `tb_memo`
- `tb_memo_penerima`
- `tb_tembusan_memo`
- `tb_memo_lampiran`
- `tb_memo_approval`

### Arsip

- `tb_arsip_sipadi`
- `tb_arsip_sipadi_akses`
- `tb_arsip_sipadi_file`
- `tb_arsip_access_log`
- legacy Nadira archive tables.

## 3. Legacy identity yang ditemukan

### Surat Keluar

`tb_surat_keluar` masih menggunakan identity karyawan:

- `pembuat_id`
- `pemeriksa_id`
- `pemeriksa_ids`
- `penandatangan_id`
- `penandatangan_lain_id`

Recipient lama:

- `tujuan_surat`
- `tembusan_internal`
- `tembusan_eksternal`
- `tb_penerima_surat_keluar.id_karyawan`
- `tb_penerima_surat_keluar.nama_penerima`
- `tb_penerima_surat_keluar.jenis_penerima`
- `tb_tembusan_suratkeluar.id_karyawan`

Belum ada:

- `assignment_id`
- `assignment_snapshot`
- `display_label`
- `manual_label`

### Surat Masuk

`tb_surat_masuk` masih menggunakan:

- `tujuan_id`
- `diinput_oleh`
- `pengirim` manual text
- `surat_keluar_id`
- `asal`

Tembusan masih memakai:

- `tb_surat_masuk_cc.karyawan_id`
- `tb_tembusan_suratmasuk.id_karyawan`

Belum ada:

- `recipient_assignment_id`
- `recipient_assignment_snapshot`
- `origin_type`
- `origin_reference`
- `sender_type`
- `sender_display_label`

### Disposisi

Disposisi Surat Masuk:

- `tb_disposisi_suratmasuk.dibuat_oleh`
- `tb_disposisi_suratmasuk_detail.kepada_id`

Disposisi Surat:

- `tb_disposisi_surat.dibuat_oleh`
- `tb_disposisi_surat_detail.kepada_id`

Disposisi Memo:

- `tb_disposisi_memo.dibuat_oleh`
- `tb_disposisi_detail.dari_id`
- `tb_disposisi_detail.kepada_id`

Belum ada:

- `from_assignment_id`
- `from_assignment_snapshot`
- `to_assignment_id`
- `to_assignment_snapshot`
- transaction-level assignment ownership.

### Memorandum

`tb_memo` masih menggunakan:

- `pembuat_id`
- `pemeriksa_id`
- `penandatangan_id`
- `kepada_custom`

Recipient:

- `tb_memo_penerima.karyawan_id`
- `tb_memo_penerima.nama_custom`
- `tb_memo_penerima.tipe`
- `tb_tembusan_memo.id_karyawan`

Approval:

- `tb_memo_approval.karyawan_id`

Belum ada assignment identity dan snapshot.

### Arsip

`tb_arsip_sipadi` sudah memiliki snapshot arsip tertentu:

- `penandatangan_id_snapshot`
- `penandatangan_nama_snapshot`
- `jabatan_penandatangan_snapshot`
- `direktorat_id_snapshot`
- `direktorat_nama_snapshot`
- `direktorat_slug_snapshot`
- `metadata_json`

Namun access masih memakai:

- `tb_arsip_sipadi_akses.karyawan_id`
- `nama_snapshot`
- `jabatan_snapshot`
- `direktorat_snapshot`

Belum ada:

- `assignment_id`
- `assignment_snapshot`
- `display_label`
- assignment ownership.

## 4. Gap terhadap Enterprise Foundation

### Gap P0

Pondasi Assignment First belum tersedia di backup public.

Yang perlu disiapkan sebelum workflow enterprise:

- `tb_assignment_type`
- `tb_jabatan_assignment`
- assignment selector/session context
- canonical assignment snapshot builder

### Gap P1

Recipient belum unified.

Data recipient masih tersebar:

- kolom text di `tb_surat_keluar`,
- tabel penerima,
- tabel tembusan,
- karyawan id,
- manual label.

Perlu struktur canonical recipient.

### Gap P2

Surat Masuk belum menjadi inbox assignment.

Saat ini Surat Masuk masih campuran antara:

- input external,
- hasil relasi Surat Keluar,
- tujuan user/karyawan.

Perlu canonical inbox berbasis assignment.

### Gap P3

Arsip sudah punya artifact/access foundation sebagian, tetapi ownership masih berbasis karyawan.

Perlu migration access ke assignment.

## 5. Rekomendasi schema enterprise

Tahap awal wajib menyiapkan:

### Assignment foundation

- `tb_assignment_type`
- `tb_jabatan_assignment`
- `tb_workflow_assignment_snapshots`

### Document actor columns atau table

Untuk tiap modul lama, pilih salah satu pendekatan:

1. Tambah kolom assignment langsung ke tabel existing, atau
2. Buat tabel canonical actor/recipient.

Untuk jangka panjang lebih bersih:

- `tb_document_actors`
- `tb_document_recipients`
- `tb_document_inbox`
- `tb_document_artifacts`
- `tb_document_archive_access`

Namun implementasi bisa bertahap per modul selama source of truth final tetap assignment.

## 6. Migration principle dari backup public

Data lama boleh dibaca oleh migration.

Data lama tidak boleh menjadi fallback runtime final.

Backfill awal:

1. Buat assignment definitif dari `tb_karyawan.jabatan_id`.
2. Isi `current_assignment_id` untuk user aktif.
3. Backfill actor dokumen dari kolom karyawan legacy ke assignment definitif yang sesuai.
4. Buat snapshot dari jabatan/direktorat saat backfill.
5. Tandai data yang tidak bisa dimapping untuk review Superadmin.

Jika ada karyawan tanpa jabatan valid:

- jangan membuat fallback,
- masukkan ke migration error queue,
- perlu keputusan data cleanup.

## 7. Risiko utama server public

- Ada dokumen dengan recipient `NULL` atau text lama.
- Ada penerima Surat Keluar external tanpa struktur canonical.
- Ada arsip access berbasis karyawan.
- Ada disposisi detail yang memakai gabungan rantai, bukan transaksi aktif.
- Ada file storage tidak ikut backup SQL.
- Ada tabel legacy Nadira yang harus tetap bisa dibaca sebagai origin/reference.

## 8. Langkah berikutnya

1. Buat schema readiness checklist.
2. Desain migration assignment foundation.
3. Desain canonical recipient/inbox/artifact schema.
4. Buat Superadmin migration control concept.
5. Baru lanjut implementasi migration.

Tidak boleh implement consumer/UI enterprise sebelum schema readiness disetujui.
