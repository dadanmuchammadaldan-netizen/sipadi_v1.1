# EF-004 - Implementation and Migration Roadmap

Status: DRAFT ARCHITECTURE ROADMAP

Tanggal: 2026-08-03

Mode: DOCUMENTATION ONLY

Dokumen ini tidak mengubah kode aplikasi, database, migration, producer, consumer, workflow, policy, authorization, atau UI.

## 1. Tujuan

EF-004 adalah peta jalan implementasi Enterprise Document Foundation setelah EF-001, EF-002, dan EF-003.

Tujuannya bukan langsung mengubah aplikasi, tetapi menetapkan urutan kerja agar SIPADI bergerak ke Assignment First secara bersih:

Database Schema

↓

Producer

↓

Migration / Backfill

↓

Consumer Read Only

↓

UI

↓

UAT End-to-End

Dokumen ini menjadi guardrail agar implementasi berikutnya tidak kembali ke pola:

- patch controller,
- patch blade,
- fallback runtime,
- compatibility path,
- helper repair,
- dual read/write,
- parsing identity di consumer.

## 2. Prinsip implementasi

### 2.1 Assignment adalah pewaris dokumen

Seluruh dokumen SIPADI ke depan diwarisi oleh Assignment Jabatan, bukan user/karyawan.

Karyawan hanya akun login dan pemegang assignment.

Workflow identity adalah Assignment aktif yang dipilih user.

### 2.2 Producer wajib lengkap

Producer wajib menghasilkan:

- `assignment_id`,
- `assignment_snapshot`,
- `display_label`,
- `manual_label` jika recipient manual/external.

Jika producer tidak mampu menghasilkan data tersebut, yang diperbaiki adalah producer atau schema.

### 2.3 Consumer read-only

Consumer hanya membaca source canonical.

Consumer tidak boleh:

- membuat identity,
- lookup user/karyawan,
- lookup jabatan runtime,
- parsing JSON sebagai identity,
- membuat display assignment,
- fallback ke kolom lama,
- memperbaiki data kosong.

### 2.4 Migration boleh membaca legacy

Migration/backfill boleh membaca tabel lama untuk memindahkan data.

Runtime final tidak boleh membaca legacy sebagai fallback.

### 2.5 Tidak ada test otomatis pada fase ini

Validasi dilakukan melalui UAT End-to-End UI oleh user.

Jika UAT gagal, perbaikannya diarahkan ke schema/producer/migration, bukan fallback consumer.

## 3. Scope roadmap

Roadmap ini mencakup:

- Surat Keluar,
- Surat Masuk,
- Disposisi,
- Arsip SIPADI,
- Dokumen Batal,
- Memorandum sebagai future module,
- Surat Tugas dan Nota Dinas sebagai future module.

Namun implementasi awal tidak harus menyentuh semua modul sekaligus.

Urutan awal tetap dimulai dari foundation dan modul yang menjadi akar alur:

Surat Keluar

↓

Surat Masuk

↓

Disposisi

↓

Arsip

## 4. Phase roadmap

## Phase 0 - Freeze baseline dan backup

Tujuan:

Menetapkan baseline sebelum schema enterprise diterapkan.

Aktivitas:

1. Pastikan dokumen EF-001 sampai EF-004 tersedia.
2. Pastikan worktree bersih.
3. Pastikan backup database tersedia sebelum migration.
4. Pastikan backup file storage dipahami terpisah dari SQL.
5. Pastikan environment lokal dan clone public tidak tercampur.

Output:

- baseline commit,
- daftar backup,
- daftar environment.

Tidak dilakukan:

- perubahan schema,
- perubahan producer,
- perubahan consumer,
- perubahan UI.

## Phase 1 - Assignment Foundation Schema

Tujuan:

Memastikan identity Assignment First tersedia sebagai pondasi semua dokumen.

Schema prioritas:

1. `tb_assignment_type`
2. `tb_jabatan_assignment`
3. `tb_workflow_assignment_snapshots`

Status lokal:

- `tb_assignment_type` sudah menjadi master type canonical.
- `tb_jabatan_assignment` sudah diarahkan menjadi tabel canonical assignment jabatan.
- `tb_workflow_assignment_snapshots` perlu dipastikan tersedia dan sesuai kebutuhan producer.

Aktivitas:

1. Audit schema lokal terhadap EF-003.
2. Buat migration jika kolom/tabel belum tersedia.
3. Pastikan snapshot builder canonical tersedia.
4. Pastikan active assignment context sudah menjadi sumber identitas user saat bekerja.

Output:

- migration schema assignment jika diperlukan,
- daftar kolom final,
- producer snapshot assignment siap dipakai modul dokumen.

Guardrail:

Jangan mengubah workflow dokumen pada phase ini.

## Phase 2 - Document Actor Foundation

Tujuan:

Membuat actor workflow dokumen punya source canonical berbasis assignment.

Schema prioritas:

- `tb_document_actors`

Actor awal yang wajib didukung:

- pembuat,
- pemeriksa,
- persetujuan,
- penandatangan,
- penerima Surat Masuk,
- pengirim Disposisi,
- penerima Disposisi.

Aktivitas:

1. Buat schema actor canonical.
2. Buat producer actor pada Surat Keluar.
3. Buat producer actor pada Surat Masuk.
4. Buat producer actor pada Disposisi.
5. Backfill data legacy actor ke actor canonical.

Output:

- actor workflow tersimpan dengan `assignment_id`, `assignment_snapshot`, dan `display_label`.

Guardrail:

Consumer belum perlu dipindahkan sampai producer dan backfill selesai.

## Phase 3 - Unified Recipient Foundation

Tujuan:

Menyelesaikan konsep satu field Recipient/Tembusan untuk dokumen enterprise.

Schema prioritas:

- `tb_document_recipients`

Recipient type:

1. Assignment.
2. Manual.

Business rule:

- Assignment internal dapat menghasilkan Surat Masuk.
- Manual/external tidak menghasilkan Surat Masuk internal.
- Campuran assignment + manual boleh dalam satu dokumen.

Aktivitas:

1. Buat schema recipient canonical.
2. Refactor producer Surat Keluar agar menyimpan recipient ke satu struktur.
3. Backfill data lama:
   - `tujuan_surat`,
   - `tembusan_internal`,
   - `tembusan_eksternal`,
   - `tb_penerima_surat_keluar`,
   - `tb_tembusan_suratkeluar`.
4. Tandai data yang tidak bisa dimapping ke migration issue.
5. Setelah data siap, consumer detail/PDF/distribusi membaca recipient canonical.

Output:

- satu source untuk `Kepada`,
- satu source untuk `Tembusan`,
- tidak ada pemisahan active path `tembusan_internal` dan `tembusan_eksternal`.

Guardrail:

Jangan membuat dual read runtime.

## Phase 4 - Document Inbox Foundation

Tujuan:

Membuat Surat Masuk menjadi inbox operasional berbasis assignment.

Schema prioritas:

- `tb_document_inbox`

Sumber Surat Masuk:

1. Distribusi Surat Keluar internal.
2. Rekam Surat Masuk external dari luar perusahaan.

Aktivitas:

1. Buat schema inbox canonical.
2. Producer distribusi Surat Keluar membuat inbox hanya untuk recipient assignment.
3. Producer Rekam Surat Masuk external membuat inbox untuk assignment tujuan.
4. Backfill Surat Masuk legacy ke inbox assignment.
5. Samakan COUNT, LIST, DETAIL berdasarkan assignment yang sama.

Output:

- Badge Surat Masuk,
- List Surat Masuk,
- Detail Surat Masuk,
- aksi lanjutan,

membaca source assignment yang sama.

Guardrail:

Jangan memakai `user_id`, `karyawan_id`, `tujuan_user`, atau `penerima_user` sebagai identity workflow.

## Phase 5 - Disposisi Assignment Transaction

Tujuan:

Memastikan setiap record disposisi menyimpan transaksi aktif:

Pengirim Assignment

↓

Penerima Assignment

Bukan seluruh rantai.

Schema yang harus siap:

- actor canonical,
- inbox canonical,
- kolom/struktur disposisi assignment jika masih diperlukan per tabel existing.

Aktivitas:

1. Pastikan producer Disposisi menyimpan:
   - from assignment,
   - from snapshot,
   - to assignment,
   - to snapshot,
   - display label.
2. Pastikan Detail Disposisi membaca record transaksi aktif.
3. Pastikan Riwayat Disposisi menjadi satu-satunya pembaca rantai penuh.
4. Backfill data lama yang masih berbasis karyawan.

Output:

- Detail Keluar A menampilkan B.
- Detail Keluar B menampilkan C.
- Detail Keluar C menampilkan D.
- Riwayat Disposisi menampilkan A → B → C → D.

Guardrail:

Jangan membuat query detail berdasarkan thread/rantai untuk field transaksi aktif.

## Phase 6 - Artifact Foundation

Tujuan:

Membuat artifact resmi workflow tercatat dengan benar.

Schema prioritas:

- `tb_document_artifacts`

Artifact resmi:

- PDF Surat Final,
- PDF Riwayat Disposisi,
- Lampiran Surat,
- Lampiran Disposisi.

Aktivitas:

1. Catat artifact Surat Final saat workflow menghasilkan file resmi.
2. Catat artifact Riwayat Disposisi saat disposisi menghasilkan file resmi.
3. Catat lampiran existing sebagai artifact.
4. Pastikan Arsip membaca artifact existing.

Output:

- Archive Package bisa merge artifact existing.
- Tidak ada render ulang Blade oleh Arsip.
- Tidak ada template Arsip baru.

Guardrail:

Arsip bukan renderer.

## Phase 7 - Archive Access Foundation

Tujuan:

Membuat Arsip SIPADI mengikuti Assignment First penuh.

Schema prioritas:

- `tb_document_archive_access`

Actor akses arsip:

- pembuat,
- pemeriksa,
- persetujuan,
- penandatangan,
- penerima Surat Masuk,
- penerima Disposisi,
- tembusan assignment.

Aktivitas:

1. Producer arsip membuat access berbasis assignment.
2. Backfill access lama dari `karyawan_id` ke assignment.
3. Consumer Arsip membaca assignment access:
   - COUNT,
   - LIST,
   - DETAIL,
   - PREVIEW,
   - DOWNLOAD.
4. Pastikan folder membaca `direktorat_slug_snapshot`, bukan slug runtime.

Output:

- COUNT = LIST = DETAIL.
- Preview dan Download mengikuti assignment access yang sama.

Guardrail:

Tidak ada runtime fallback ke `tb_arsip_sipadi_akses.karyawan_id`.

## Phase 8 - Dokumen Batal Foundation

Tujuan:

Memastikan Dokumen Batal mengikuti pola repository seperti Arsip, tetapi source data hanya status `BATAL`.

Aktivitas:

1. Pastikan dokumen BATAL tetap berhenti sebelum distribusi.
2. Pastikan tidak menghasilkan Surat Masuk, Disposisi, atau Arsip SIPADI.
3. Pastikan UI repository membaca dokumen BATAL sesuai assignment actor yang berhak.
4. Reuse pola Arsip untuk navigasi:
   - Direktorat,
   - Tahun default berjalan,
   - Filter Modul,
   - Daftar Dokumen.

Output:

- Dokumen Batal tampil sebagai repository, bukan workflow aktif.

Guardrail:

Jangan mencampur Dokumen Batal dengan Arsip SIPADI.

## Phase 9 - Consumer Switch

Tujuan:

Memindahkan consumer ke source canonical setelah schema, producer, dan backfill siap.

Urutan consumer:

1. Surat Keluar detail.
2. PDF Surat Keluar.
3. Distribusi Surat Keluar.
4. Surat Masuk badge/list/detail.
5. Disposisi masuk/keluar/detail/riwayat.
6. Arsip COUNT/LIST/DETAIL/PREVIEW/DOWNLOAD.
7. Dokumen Batal repository.

Rule:

Switch consumer hanya boleh dilakukan jika data canonical sudah lengkap.

Jika data belum lengkap:

- STOP,
- laporkan producer/schema/backfill yang belum benar,
- jangan buat fallback.

## Phase 10 - UAT End-to-End

Tujuan:

Membuktikan flow enterprise berjalan dari UI.

Skenario minimum:

### Surat Keluar Internal

1. User pilih assignment aktif.
2. Rekam Surat Keluar internal.
3. Pemeriksa.
4. Persetujuan.
5. Penandatangan.
6. Distribusi.
7. Surat Masuk penerima muncul.
8. Arsip muncul untuk actor yang berhak.

### Surat Keluar External

1. User pilih assignment aktif.
2. Rekam Surat Keluar external/manual.
3. Workflow selesai.
4. Tidak menghasilkan Surat Masuk internal.
5. Artifact dan arsip tetap tersedia sesuai rule.

### Surat Keluar Campuran

1. Assignment internal + manual external dalam satu dokumen.
2. Assignment menghasilkan Surat Masuk.
3. Manual berhenti di Surat Keluar.
4. Origin reference tetap satu dokumen.

### Surat Masuk External

1. Sekretaris rekam Surat Masuk dari pihak luar.
2. Tujuan adalah assignment internal.
3. Surat Masuk masuk inbox assignment tujuan.
4. Dapat didisposisikan bertingkat.

### Disposisi Bertingkat

1. A disposisi ke B.
2. B disposisi ke C.
3. C disposisi ke D.
4. Detail membaca transaksi aktif.
5. Riwayat membaca rantai penuh.

### Arsip

1. Pembuat melihat arsip.
2. Pemeriksa melihat arsip.
3. Penandatangan melihat arsip.
4. Penerima Surat Masuk melihat arsip.
5. Penerima Disposisi melihat arsip.
6. Tembusan assignment melihat arsip jika ada.
7. Preview dan Download membaca Archive Package artifact existing.

## 5. Prioritas implementasi

### P0 - Pondasi tidak boleh salah

1. Assignment snapshot canonical.
2. Document actors.
3. Unified recipients.
4. Document inbox.

Alasan:

Empat area ini menentukan identity workflow dan sumber data operasional.

### P1 - Alur utama Surat

1. Surat Keluar producer.
2. Distribusi ke Surat Masuk.
3. Surat Masuk external store.
4. Disposisi assignment transaction.

Alasan:

Ini alur kerja utama user.

### P2 - Repository dan artifact

1. Document artifacts.
2. Archive access.
3. Archive Package.
4. Dokumen Batal repository.

Alasan:

Repository harus mengikuti hasil workflow, bukan membentuk workflow baru.

### P3 - Future modules

1. Memorandum.
2. Surat Tugas.
3. Nota Dinas.

Alasan:

Modul future harus mengikuti pondasi yang sama agar tidak membuat pola identity baru.

## 6. Strategi database lokal dan public

### 6.1 Lokal development

Dipakai untuk:

- membuat migration,
- menyiapkan producer,
- menyiapkan backfill script,
- validasi struktur via UI lokal.

### 6.2 Clone public lokal

Dipakai untuk:

- import backup SQL public,
- rehearsal migration,
- menghitung data berhasil/gagal mapping,
- melihat migration issues.

Database clone tidak boleh menggantikan database development utama.

Contoh nama:

- `sipadi_public_clone`

### 6.3 Public server

Public server baru disentuh setelah:

- migration rehearsal PASS,
- issue kritis selesai,
- user UAT PASS,
- backup SQL dan file storage siap,
- rollback plan jelas.

## 7. Strategi backfill

### 7.1 Assignment backfill

Sumber:

- `tb_karyawan`,
- `tb_jabatan`,
- struktur jabatan/direktorat lama.

Target:

- `tb_jabatan_assignment`,
- `tb_workflow_assignment_snapshots`.

Jika mapping tidak jelas:

- catat ke migration issue,
- jangan membuat assignment palsu.

### 7.2 Actor backfill

Sumber legacy:

- `pembuat_id`,
- `pemeriksa_id`,
- `pemeriksa_ids`,
- `penandatangan_id`,
- `tujuan_id`,
- `dibuat_oleh`,
- `kepada_id`,
- kolom sejenis pada memorandum/disposisi.

Target:

- `tb_document_actors`.

### 7.3 Recipient backfill

Sumber legacy:

- kolom text tujuan,
- tabel penerima,
- tabel tembusan,
- kolom internal/external.

Target:

- `tb_document_recipients`.

Rule:

- data yang dapat dimapping ke assignment menjadi recipient assignment,
- data text/manual menjadi recipient manual.

### 7.4 Inbox backfill

Sumber legacy:

- Surat Masuk hasil distribusi,
- Surat Masuk input external,
- Disposisi masuk.

Target:

- `tb_document_inbox`.

### 7.5 Archive access backfill

Sumber legacy:

- `tb_arsip_sipadi`,
- `tb_arsip_sipadi_akses`,
- actor workflow,
- recipient,
- disposisi.

Target:

- `tb_document_archive_access`.

## 8. Superadmin migration control

Superadmin tidak mengubah workflow.

Superadmin hanya butuh layar kontrol transisi:

- daftar migration run,
- jumlah sukses/gagal,
- issue yang perlu keputusan,
- status readiness per modul,
- tombol validasi data jika sudah disiapkan pada implementation phase.

Guardrail:

Superadmin migration control bukan fallback runtime.

## 9. Legacy freeze dan drop

Legacy tidak langsung dihapus.

Urutan:

1. Backfill data legacy.
2. Producer baru aktif.
3. Consumer membaca canonical.
4. UAT PASS.
5. Legacy freeze.
6. Audit tidak ada caller runtime.
7. Drop legacy melalui migration resmi.

Legacy boleh bertahan sementara sebagai origin data migration, tetapi tidak boleh menjadi jalur aktif aplikasi.

## 10. Risiko utama

| Risiko | Dampak | Mitigasi arsitektur |
| --- | --- | --- |
| Data public tidak punya jabatan valid | Assignment tidak bisa dibuat | Masuk migration issues, keputusan data owner |
| Recipient lama campur text dan karyawan | Kepada/Tembusan tidak konsisten | Unified recipient + backfill terkontrol |
| Surat Masuk lama berbasis user | Badge/List berbeda | Inbox assignment canonical |
| Disposisi lama berbasis rantai/thread | Detail menampilkan gabungan penerima | Transaction-level assignment |
| Arsip lama berbasis karyawan | COUNT/LIST/DETAIL tidak sama | Archive access assignment |
| File storage tidak ikut SQL | Artifact tidak lengkap | Audit storage terpisah |
| Consumer dipindah terlalu cepat | Butuh fallback | STOP, lengkapi schema/producer/backfill |

## 11. Definition of Done per phase

Satu phase dianggap selesai jika:

- file/migration terkait committed,
- worktree bersih,
- tidak ada fallback baru,
- tidak ada compatibility baru,
- tidak ada helper repair baru,
- tidak ada dual read/write runtime,
- tidak ada consumer yang membuat identity,
- user dapat melakukan UAT sesuai scope phase.

## 12. Rekomendasi task berikutnya

Setelah EF-004 disetujui, task implementasi pertama yang paling aman adalah:

TASK-EF-005 - Assignment Snapshot Foundation

Scope:

- audit schema lokal `tb_workflow_assignment_snapshots`,
- audit snapshot builder existing jika ada,
- buat migration hanya jika schema belum cukup,
- siapkan producer snapshot canonical,
- jangan switch consumer dokumen dulu.

Alasan:

Semua producer dokumen membutuhkan snapshot assignment yang konsisten. Tanpa snapshot foundation, actor, recipient, inbox, disposisi, dan arsip akan kembali berisiko membuat display sendiri.

## 13. Kesimpulan

EF-004 menetapkan bahwa implementasi Enterprise Foundation tidak dimulai dari UI atau controller.

Implementasi harus dimulai dari:

1. schema assignment,
2. snapshot,
3. actor,
4. recipient,
5. inbox,
6. artifact,
7. archive access,
8. consumer switch,
9. UAT.

Dengan roadmap ini, SIPADI punya jalur transisi yang bersih dari legacy runtime tanpa menumpuk fallback baru.
