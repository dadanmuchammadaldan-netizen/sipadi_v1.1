# EF-003 - Schema Readiness Design

Status: DRAFT ARCHITECTURE

Tanggal: 2026-08-03

Mode: DOCUMENTATION ONLY

Dokumen ini tidak mengubah kode aplikasi, database, migration, producer, consumer, workflow, policy, atau UI.

## 1. Tujuan

EF-003 mendefinisikan schema minimum yang wajib tersedia sebelum implementasi Enterprise Document Foundation dilanjutkan.

Prinsipnya sederhana:

Database harus siap menjadi Source of Truth sebelum producer dan consumer disentuh.

Urutan wajib:

1. Database Schema.
2. Producer.
3. Migration / Backfill.
4. Consumer Read Only.
5. UI.
6. UAT End-to-End lewat UI.

Tidak boleh memulai dari Controller, Blade, Formatter, atau Consumer apabila schema belum mampu menyimpan identity Assignment First secara lengkap.

## 2. Schema readiness rule

Schema dianggap siap hanya jika mampu menyimpan:

- assignment identity,
- assignment snapshot,
- display label hasil producer,
- manual label untuk recipient external/custom,
- origin reference,
- artifact reference,
- archive ownership,
- migration audit.

Consumer tidak boleh dipaksa menebak data yang belum disediakan schema.

Jika schema belum cukup, keputusan yang benar adalah:

- desain perubahan schema,
- buat migration yang reversible,
- backfill data lama ke tempat baru,
- baru ubah producer dan consumer.

Bukan:

- fallback,
- compatibility,
- helper repair,
- parsing identity,
- lookup nama pegawai,
- lookup jabatan runtime,
- dual read,
- dual write.

## 3. Kelompok schema minimum

Schema Enterprise Foundation dibagi menjadi tujuh kelompok.

| Kelompok | Fungsi |
| --- | --- |
| Assignment Foundation | Identitas jabatan aktif yang menjadi pewaris workflow |
| Document Actors | Actor resmi dalam workflow dokumen |
| Document Recipients | Tujuan dan tembusan unified: Assignment atau Manual |
| Document Inbox | Inbox operasional berbasis Assignment |
| Document Artifacts | File resmi hasil workflow |
| Archive Access | Hak akses arsip berbasis Assignment |
| Migration Control | Audit dan kontrol transisi data legacy |

## 4. Assignment Foundation

### 4.1 `tb_assignment_type`

Tujuan:

Menyimpan jenis assignment jabatan, misalnya Definitif, PLH, PLT, PJ, atau jenis lain yang disahkan organisasi.

Kolom minimum:

| Kolom | Wajib | Keterangan |
| --- | --- | --- |
| `id_assignment_type` | Ya | Primary key canonical |
| `code` | Ya | Kode stabil, contoh: `DEFINITIF`, `PLH`, `PLT` |
| `name` | Ya | Nama display |
| `is_active` | Ya | Kontrol master aktif |
| `created_at` | Ya | Audit |
| `updated_at` | Ya | Audit |

Index minimum:

- unique `code`
- index `is_active`

Source of Truth:

Master tipe assignment.

Rollback consideration:

Data master tidak boleh dihapus saat rollback tanpa keputusan data owner. Rollback migration hanya boleh mengembalikan struktur jika aman.

### 4.2 `tb_jabatan_assignment`

Tujuan:

Menyimpan assignment jabatan aktif/historis yang diwarisi dokumen.

Kolom minimum lokal yang sudah disepakati:

| Kolom | Wajib | Keterangan |
| --- | --- | --- |
| `id` | Ya | Primary key assignment |
| `karyawan_id` | Ya | Pemegang assignment sebagai akun/orang, bukan workflow owner dokumen |
| `jabatan_id` | Ya | Jabatan organisasi |
| `assignment_type_id` | Ya | Relasi ke `tb_assignment_type` |
| `status` | Ya | `aktif` / `tidak_aktif` |
| `is_primary` | Ya | Assignment utama untuk default context |
| `mulai_at` | Ya | Mulai berlaku |
| `selesai_at` | Nullable | Berakhir jika sementara |
| `jenis_sk` | Nullable | Teks bebas jenis SK, bukan identity workflow |
| `nomor_sk` | Nullable | Nomor SK assignment |
| `tanggal_sk` | Nullable | Tanggal SK assignment |
| `document_path` | Nullable | File SK assignment |
| `created_at` | Ya | Audit |
| `updated_at` | Ya | Audit |
| `created_by` | Nullable | Audit admin pembuat |
| `updated_by` | Nullable | Audit admin pengubah |

Index minimum:

- index `karyawan_id, status`
- index `jabatan_id, status`
- index `assignment_type_id`

Source of Truth:

Identity workflow dimulai dari tabel ini, tetapi dokumen tidak boleh bergantung ke lookup runtime untuk display historis. Dokumen wajib menyimpan snapshot saat producer berjalan.

Rollback consideration:

Perubahan schema assignment harus reversible. Namun data assignment yang sudah dipakai dokumen tidak boleh dihapus.

### 4.3 `tb_workflow_assignment_snapshots`

Tujuan:

Menyimpan snapshot assignment yang dibuat producer saat workflow berjalan.

Kolom minimum:

| Kolom | Wajib | Keterangan |
| --- | --- | --- |
| `id` | Ya | Primary key snapshot |
| `assignment_id` | Ya | Assignment asal |
| `karyawan_id_snapshot` | Ya | Pemegang saat snapshot dibuat |
| `karyawan_nama_snapshot` | Ya | Nama pemegang saat snapshot dibuat |
| `jabatan_id_snapshot` | Ya | Jabatan saat snapshot dibuat |
| `jabatan_nama_snapshot` | Ya | Nama jabatan saat snapshot dibuat |
| `assignment_type_id_snapshot` | Ya | Tipe assignment saat snapshot dibuat |
| `assignment_type_code_snapshot` | Ya | Kode tipe assignment |
| `assignment_type_name_snapshot` | Ya | Nama tipe assignment |
| `display_label` | Ya | Label resmi untuk consumer |
| `direktorat_id_snapshot` | Nullable | Direktorat saat snapshot |
| `direktorat_nama_snapshot` | Nullable | Nama direktorat |
| `direktorat_slug_snapshot` | Nullable | Slug direktorat untuk folder/filter |
| `payload_json` | Ya | Snapshot lengkap immutable |
| `created_at` | Ya | Waktu snapshot |

Index minimum:

- index `assignment_id`
- index `display_label`
- index `direktorat_slug_snapshot`

Source of Truth:

Snapshot historis assignment untuk semua producer dokumen.

Catatan penting:

Snapshot boleh berisi JSON lengkap, tetapi consumer tidak boleh parsing JSON untuk menentukan identity. Kolom identity utama tetap harus eksplisit.

Rollback consideration:

Snapshot yang sudah direferensikan dokumen tidak boleh dihapus.

## 5. Document Actors

### 5.1 `tb_document_actors`

Tujuan:

Menyimpan actor workflow dokumen lintas modul dalam bentuk canonical.

Contoh actor:

- pembuat,
- pemeriksa,
- persetujuan,
- penandatangan,
- penerima surat masuk,
- pengirim disposisi,
- penerima disposisi.

Kolom minimum:

| Kolom | Wajib | Keterangan |
| --- | --- | --- |
| `id` | Ya | Primary key |
| `document_type` | Ya | Contoh: `surat_keluar`, `surat_masuk`, `disposisi`, `memo` |
| `document_id` | Ya | ID dokumen asal |
| `actor_role` | Ya | Role actor, contoh: `creator`, `reviewer`, `signer`, `recipient` |
| `actor_sequence` | Ya | Urutan actor jika lebih dari satu |
| `assignment_id` | Ya | Assignment actor |
| `assignment_snapshot_id` | Nullable | Referensi snapshot jika menggunakan tabel snapshot |
| `assignment_snapshot` | Ya | Snapshot inline untuk keamanan historis |
| `display_label` | Ya | Label siap baca consumer |
| `created_at` | Ya | Audit |
| `updated_at` | Ya | Audit |

Index minimum:

- index `document_type, document_id`
- index `actor_role`
- index `assignment_id`
- unique opsional `document_type, document_id, actor_role, actor_sequence`

Source of Truth:

Actor workflow canonical. Consumer detail/list tidak boleh mengambil actor dari `user_id` atau `karyawan_id` legacy.

Rollback consideration:

Rollback tidak boleh menghilangkan mapping actor yang sudah dipakai UAT.

## 6. Document Recipients

### 6.1 `tb_document_recipients`

Tujuan:

Menyimpan seluruh `Kepada` dan `Tembusan` dalam satu struktur unified.

Recipient hanya memiliki dua tipe:

1. Assignment.
2. Manual.

Kolom minimum:

| Kolom | Wajib | Keterangan |
| --- | --- | --- |
| `id` | Ya | Primary key |
| `document_type` | Ya | Modul asal dokumen |
| `document_id` | Ya | ID dokumen asal |
| `recipient_group` | Ya | `kepada` atau `tembusan` |
| `recipient_type` | Ya | `assignment` atau `manual` |
| `sequence` | Ya | Urutan tampil/distribusi |
| `assignment_id` | Wajib jika assignment | Assignment recipient |
| `assignment_snapshot_id` | Nullable | Referensi snapshot jika ada |
| `assignment_snapshot` | Wajib jika assignment | Snapshot recipient |
| `manual_label` | Wajib jika manual | Input user persis |
| `display_label` | Ya | Label final dari producer |
| `distribution_target` | Ya | `internal` atau `external` |
| `created_at` | Ya | Audit |
| `updated_at` | Ya | Audit |

Index minimum:

- index `document_type, document_id`
- index `recipient_group`
- index `recipient_type`
- index `assignment_id`
- unique opsional `document_type, document_id, recipient_group, sequence`

Source of Truth:

Source tunggal untuk `Kepada` dan `Tembusan`.

Rule:

- Assignment menghasilkan Surat Masuk internal jika business flow mengharuskan distribusi internal.
- Manual tidak menghasilkan Surat Masuk internal.
- Campuran Assignment dan Manual tetap satu dokumen.

Rollback consideration:

Data lama dari `tujuan_surat`, `tembusan_internal`, `tembusan_eksternal`, tabel penerima lama, dan tabel tembusan lama harus dipindahkan ke struktur ini sebelum consumer switch.

## 7. Document Inbox

### 7.1 `tb_document_inbox`

Tujuan:

Menyimpan inbox operasional berbasis assignment.

Surat Masuk adalah salah satu bentuk inbox resmi:

- dari distribusi Surat Keluar internal,
- dari rekam Surat Masuk external.

Kolom minimum:

| Kolom | Wajib | Keterangan |
| --- | --- | --- |
| `id` | Ya | Primary key |
| `inbox_type` | Ya | Contoh: `surat_masuk`, `disposisi_masuk` |
| `origin_type` | Ya | Contoh: `surat_keluar`, `external`, `disposisi` |
| `origin_id` | Nullable | ID dokumen asal jika internal |
| `origin_reference` | Ya | Reference immutable |
| `recipient_assignment_id` | Ya | Assignment penerima |
| `recipient_assignment_snapshot_id` | Nullable | Referensi snapshot |
| `recipient_assignment_snapshot` | Ya | Snapshot penerima |
| `display_label` | Ya | Label penerima siap tampil |
| `status` | Ya | Status inbox operasional |
| `received_at` | Ya | Waktu masuk inbox |
| `created_at` | Ya | Audit |
| `updated_at` | Ya | Audit |

Index minimum:

- index `recipient_assignment_id, status`
- index `origin_type, origin_id`
- index `inbox_type`
- index `received_at`

Source of Truth:

Inbox operasional assignment. Badge, list, detail, preview, dan aksi inbox wajib membaca filter assignment yang sama.

Rollback consideration:

Inbox yang sudah menjadi transaksi operasional tidak boleh dihapus saat rollback.

## 8. Document Artifacts

### 8.1 `tb_document_artifacts`

Tujuan:

Menyimpan referensi artifact resmi hasil workflow.

Contoh artifact:

- PDF Surat Final,
- PDF Riwayat Disposisi,
- lampiran dokumen,
- lampiran disposisi.

Kolom minimum:

| Kolom | Wajib | Keterangan |
| --- | --- | --- |
| `id` | Ya | Primary key |
| `document_type` | Ya | Modul asal |
| `document_id` | Ya | ID dokumen asal |
| `artifact_type` | Ya | `final_pdf`, `disposisi_pdf`, `attachment`, dll |
| `artifact_role` | Ya | Fungsi artifact dalam Archive Package |
| `storage_disk` | Ya | Disk Laravel |
| `storage_path` | Ya | Path file |
| `original_name` | Nullable | Nama asli file jika attachment |
| `mime_type` | Nullable | MIME |
| `file_size` | Nullable | Ukuran byte |
| `checksum` | Nullable | Integrity check jika diperlukan |
| `is_immutable` | Ya | Artifact workflow resmi |
| `created_by_assignment_id` | Nullable | Assignment producer artifact |
| `created_at` | Ya | Audit |
| `updated_at` | Ya | Audit |

Index minimum:

- index `document_type, document_id`
- index `artifact_type`
- index `created_by_assignment_id`
- unique opsional `document_type, document_id, artifact_type, artifact_role`

Source of Truth:

Artifact resmi. Arsip hanya membaca/merge artifact existing dan tidak render ulang Blade.

Rollback consideration:

Rollback schema tidak boleh menghapus file artifact.

## 9. Archive Access

### 9.1 `tb_document_archive_access`

Tujuan:

Menyimpan ownership/hak akses arsip berbasis assignment.

Actor yang berhak dapat meliputi:

- pembuat,
- pemeriksa,
- penandatangan,
- penerima Surat Masuk,
- penerima Disposisi,
- tembusan assignment.

Kolom minimum:

| Kolom | Wajib | Keterangan |
| --- | --- | --- |
| `id` | Ya | Primary key |
| `archive_type` | Ya | Contoh: `arsip_sipadi`, `dokumen_batal` |
| `document_type` | Ya | Modul dokumen |
| `document_id` | Ya | ID dokumen |
| `assignment_id` | Ya | Assignment pemilik akses |
| `assignment_snapshot_id` | Nullable | Referensi snapshot |
| `assignment_snapshot` | Ya | Snapshot assignment pemilik akses |
| `display_label` | Ya | Label siap tampil |
| `access_role` | Ya | `creator`, `reviewer`, `signer`, `recipient`, `disposition_recipient`, `cc` |
| `direktorat_slug_snapshot` | Nullable | Folder/filter snapshot |
| `created_at` | Ya | Audit |
| `updated_at` | Ya | Audit |

Index minimum:

- index `archive_type, assignment_id`
- index `document_type, document_id`
- index `direktorat_slug_snapshot`
- unique opsional `archive_type, document_type, document_id, assignment_id, access_role`

Source of Truth:

COUNT, LIST, DETAIL, PREVIEW, DOWNLOAD arsip wajib membaca assignment ownership dari struktur ini atau struktur arsip canonical yang setara.

Rollback consideration:

Data access yang sudah dibackfill tidak boleh hilang. Legacy `karyawan_id` hanya boleh dibaca oleh migration, bukan runtime final.

## 10. Migration Control

### 10.1 `tb_enterprise_migration_runs`

Tujuan:

Mencatat batch migration/backfill dari legacy ke Enterprise Foundation.

Kolom minimum:

| Kolom | Wajib | Keterangan |
| --- | --- | --- |
| `id` | Ya | Primary key |
| `run_code` | Ya | Kode batch |
| `scope` | Ya | Contoh: `assignment`, `recipient`, `inbox`, `archive` |
| `source_database` | Nullable | Nama sumber jika clone public |
| `status` | Ya | `draft`, `running`, `completed`, `failed`, `cancelled` |
| `started_at` | Nullable | Mulai |
| `finished_at` | Nullable | Selesai |
| `total_rows` | Ya | Total diproses |
| `success_rows` | Ya | Berhasil |
| `failed_rows` | Ya | Gagal |
| `created_by` | Nullable | Admin |
| `created_at` | Ya | Audit |
| `updated_at` | Ya | Audit |

Index minimum:

- unique `run_code`
- index `scope, status`

Source of Truth:

Kontrol transisi dan audit Superadmin.

### 10.2 `tb_enterprise_migration_issues`

Tujuan:

Mencatat data legacy yang tidak bisa dimapping secara bersih.

Kolom minimum:

| Kolom | Wajib | Keterangan |
| --- | --- | --- |
| `id` | Ya | Primary key |
| `migration_run_id` | Ya | Relasi ke run |
| `source_table` | Ya | Tabel asal |
| `source_id` | Nullable | ID asal |
| `issue_code` | Ya | Kode masalah |
| `issue_message` | Ya | Penjelasan |
| `payload_json` | Nullable | Data asal untuk review |
| `resolution_status` | Ya | `open`, `resolved`, `ignored_by_decision` |
| `resolved_by` | Nullable | Admin penyelesai |
| `resolved_at` | Nullable | Waktu selesai |
| `created_at` | Ya | Audit |
| `updated_at` | Ya | Audit |

Index minimum:

- index `migration_run_id`
- index `source_table, source_id`
- index `issue_code`
- index `resolution_status`

Source of Truth:

Tempat resmi untuk data yang belum enterprise-ready.

Catatan:

Issue queue bukan fallback runtime. Issue queue hanya alat migration dan data cleanup.

## 11. Migration phase

### Phase 0 - Schema only

Tambahkan tabel/kolom enterprise minimum.

Tidak mengubah consumer.

Tidak mengubah workflow.

Tidak menghapus legacy.

### Phase 1 - Assignment backfill

Buat assignment definitif dari data legacy karyawan/jabatan.

Jika karyawan tidak memiliki jabatan valid:

- catat ke migration issues,
- jangan membuat assignment palsu,
- butuh keputusan data owner.

### Phase 2 - Actor backfill

Pindahkan actor dokumen lama ke `tb_document_actors` atau kolom assignment canonical yang disepakati.

Mapping harus menghasilkan:

- `assignment_id`,
- `assignment_snapshot`,
- `display_label`.

### Phase 3 - Recipient / Inbox backfill

Pindahkan data `Kepada` dan `Tembusan` lama ke recipient unified.

Assignment recipient:

- menghasilkan assignment identity.

Manual recipient:

- menghasilkan manual label.

Surat Masuk internal/external dipetakan menjadi inbox assignment.

### Phase 4 - Archive access backfill

Pindahkan ownership arsip dari karyawan ke assignment.

COUNT, LIST, DETAIL, PREVIEW, DOWNLOAD harus memiliki access assignment yang sama.

### Phase 5 - Consumer switch

Setelah producer dan data enterprise lengkap, consumer dipindahkan ke source canonical.

Switch dilakukan tanpa fallback runtime.

### Phase 6 - Legacy freeze / drop setelah UAT PASS

Legacy hanya boleh di-freeze/drop setelah:

- data migration tervalidasi,
- UAT public PASS,
- ada approval,
- ada rollback plan.

## 12. Public server safety

Backup public `E:\db_server_backup\20260618153838.sql` hanya dipakai untuk audit read-only sampai ada approval implementation.

Urutan aman untuk server public:

1. Implement schema di database lokal development.
2. Buat clone public lokal, misalnya `sipadi_public_clone`.
3. Import backup public ke clone lokal.
4. Jalankan migration rehearsal di clone lokal.
5. Review migration issues.
6. UAT lewat UI pada environment staging/local clone.
7. Baru siapkan deployment public.

Tidak boleh:

- langsung mengubah database public,
- import backup public ke database development utama,
- switch runtime public sebelum backfill siap,
- menyimpan fallback runtime untuk data legacy.

## 13. Anti-fallback policy

EF-003 membekukan aturan berikut untuk fase schema readiness:

Jika data assignment tidak tersedia, masalahnya ada pada schema, producer, atau migration.

Consumer tidak boleh:

- fallback ke `user_id`,
- fallback ke `karyawan_id`,
- fallback ke nama pegawai,
- fallback ke jabatan lama,
- parsing JSON sebagai identity,
- membuat display assignment,
- memperbaiki data kosong,
- menjalankan helper repair/ensure/normalize/bridge/legacy.

Solusi benar:

1. STOP implementasi consumer.
2. Audit schema dan producer.
3. Tambah schema jika diperlukan.
4. Backfill data lama.
5. Pastikan producer menghasilkan data lengkap.
6. Baru consumer membaca data canonical.

## 14. Readiness checklist sebelum implementasi

Checklist minimum sebelum modul enterprise disentuh:

- [ ] Assignment foundation tersedia.
- [ ] Snapshot builder canonical tersedia.
- [ ] Actor workflow punya assignment identity.
- [ ] Recipient punya satu struktur unified.
- [ ] Inbox operasional berbasis assignment.
- [ ] Artifact resmi tercatat dan immutable.
- [ ] Archive access berbasis assignment.
- [ ] Migration run dan issue queue tersedia.
- [ ] Backfill strategy per modul disetujui.
- [ ] Tidak ada consumer yang membutuhkan fallback.
- [ ] Tidak ada producer yang menyimpan snapshot kosong.
- [ ] Tidak ada route UI yang menjadi source identity.

## 15. Kesimpulan

Schema readiness adalah pintu pertama Enterprise Foundation.

SIPADI tidak boleh melanjutkan refactor workflow enterprise hanya dengan patch Controller atau Blade.

Target final:

Database

↓

Producer

↓

Migration / Backfill

↓

Consumer Read Only

↓

UI

↓

UAT

Bukan:

Database

↓

Producer sebagian

↓

Fallback / compatibility / helper repair

↓

Consumer

Dengan EF-003, arah implementasi berikutnya menjadi jelas: siapkan schema minimum, baru bergerak ke producer dan migration.
