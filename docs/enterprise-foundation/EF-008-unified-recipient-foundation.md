# EF-008 - Unified Recipient Foundation

Status: IMPLEMENTED LOCALLY

Tanggal: 2026-08-04

Mode: ARCHITECTURE IMPLEMENTATION

## 1. Tujuan

EF-008 menyiapkan fondasi `Document Recipient` sebagai source canonical untuk seluruh penerima dokumen.

Recipient yang dimaksud mencakup:

- Kepada,
- Tembusan,
- Penerima Surat Masuk,
- Tembusan Surat Masuk,
- Penerima Disposisi,
- Tembusan Disposisi,
- Manual / External recipient.

EF-008 hanya menyiapkan foundation.

Belum melakukan switch consumer, belum mengubah workflow, dan belum memindahkan data lama.

## 2. Root cause

Sebelum EF-008, data penerima dan tembusan masih tersebar pada banyak jalur:

- kolom `tujuan_surat`,
- `tb_penerima_surat_keluar`,
- `tb_tembusan_suratkeluar`,
- `tembusan_internal`,
- `tembusan_eksternal`,
- `tb_surat_masuk`,
- `tb_tembusan_suratmasuk`,
- `tb_disposisi_suratmasuk_detail`,
- `tb_tembusan_disposisi_suratmasuk`,
- struktur memorandum dan disposisi memo.

Risiko pola lama:

- `Kepada` dan `Tembusan` tidak punya satu source;
- internal dan external terpisah sebagai jalur aktif;
- penerima utama dan tembusan bisa salah dianggap sama;
- `Tembusan Surat Masuk` bisa keliru dianggap terminal;
- `Tembusan Disposisi` bisa keliru diberi hak disposisi lanjut;
- consumer rawan fallback ke user/karyawan.

EF-008 membuat struktur canonical agar producer menghasilkan data recipient lengkap dan consumer nanti hanya membaca.

## 3. Business rule recipient

Recipient hanya memiliki dua tipe:

1. Assignment.
2. Manual.

Assignment recipient wajib menyimpan:

- `assignment_id`,
- `assignment_snapshot_id`,
- `assignment_snapshot`,
- `display_label`.

Manual recipient wajib menyimpan:

- `manual_label`,
- `display_label`.

Manual label harus tampil persis sesuai input pengguna.

## 4. Rule role EF-006 yang dibawa ke EF-008

Role yang wajib dibedakan:

| Role | Makna | Bisa disposisi lanjut? |
| --- | --- | --- |
| `document_recipient` | Kepada dokumen sebelum menjadi inbox | Tidak langsung; hak aksi muncul pada inbox hasil distribusi |
| `document_cc` | Tembusan dokumen sebelum menjadi inbox | Tidak langsung; hak aksi muncul pada inbox hasil distribusi |
| `surat_masuk_recipient` | Penerima utama Surat Masuk | Ya, jika active assignment punya bawahan sah |
| `surat_masuk_cc` | Tembusan Surat Masuk | Ya, jika active assignment punya bawahan sah |
| `disposition_recipient` | Penerima utama Disposisi | Ya, jika active assignment punya bawahan sah |
| `disposition_cc` | Tembusan Disposisi | Tidak |

Catatan penting:

`Tembusan Surat Masuk` bukan terminal.

Yang terminal hanya:

`Tembusan Disposisi`.

## 5. Schema yang dibuat

Migration:

`database/migrations/2026_08_04_000002_create_document_recipients_foundation.php`

Tabel:

`tb_document_recipients`

Kolom:

- `id`
- `document_type`
- `document_id`
- `recipient_group`
- `recipient_role`
- `recipient_type`
- `sequence`
- `assignment_id`
- `assignment_snapshot_id`
- `assignment_snapshot`
- `manual_label`
- `display_label`
- `distribution_target`
- `can_generate_inbox`
- `can_dispose`
- `copy_behavior`
- `source_table`
- `source_id`
- `created_at`
- `updated_at`

Index:

- `document_type, document_id`
- `recipient_group, recipient_role`
- `recipient_type`
- `assignment_id`
- `assignment_snapshot_id`
- `source_table, source_id`
- unique `document_type, document_id, recipient_group, recipient_role, sequence`

## 6. Model yang dibuat

File:

`app/Models/DocumentRecipient.php`

Konstanta utama:

- group:
  - `kepada`
  - `tembusan`
- type:
  - `assignment`
  - `manual`
- target:
  - `internal`
  - `external`
  - `informational`
- role:
  - `document_recipient`
  - `document_cc`
  - `surat_masuk_recipient`
  - `surat_masuk_cc`
  - `disposition_recipient`
  - `disposition_cc`

## 7. Producer canonical

File:

`app/Services/DocumentRecipientService.php`

Method:

- `recordAssignment()`
- `recordManual()`

`recordAssignment()`:

- menerima `JabatanAssignment`,
- membuat snapshot lewat `AssignmentSnapshotService`,
- menyimpan assignment identity dan display label.

`recordManual()`:

- menerima label manual,
- menyimpan label persis sebagai `manual_label` dan `display_label`,
- tidak menghasilkan assignment identity.

## 8. Behavior yang disimpan producer

Assignment recipient:

- `document_recipient`
  - internal,
  - dapat menghasilkan inbox,
  - belum menjadi action disposisi langsung.

- `document_cc`
  - internal,
  - dapat menghasilkan inbox/salinan,
  - copy behavior `archive_copy`,
  - belum menjadi action disposisi langsung.

- `surat_masuk_recipient`
  - internal,
  - dapat menghasilkan inbox,
  - dapat disposisi jika punya bawahan sah.

- `surat_masuk_cc`
  - internal,
  - dapat menghasilkan inbox/salinan,
  - dapat disposisi jika punya bawahan sah.

- `disposition_recipient`
  - internal,
  - dapat menghasilkan inbox disposisi,
  - dapat disposisi jika punya bawahan sah.

- `disposition_cc`
  - informational,
  - menghasilkan salinan informasi,
  - tidak dapat disposisi,
  - terminal information.

Manual recipient:

- external,
- tidak menghasilkan inbox internal,
- tidak dapat disposisi,
- display persis input user.

## 9. Batas implementasi EF-008

EF-008 belum melakukan:

- switch consumer;
- refactor controller Surat Keluar;
- refactor controller Surat Masuk;
- refactor Disposisi;
- refactor PDF;
- refactor Arsip;
- backfill data lama;
- drop legacy table/column;
- perubahan UI.

## 10. Guardrail

EF-008 tidak menambahkan:

- fallback;
- compatibility;
- legacy path;
- dual read;
- dual write;
- helper repair;
- parsing identity di consumer.

Jika nanti producer tidak mampu menghasilkan recipient lengkap, perbaikannya harus pada producer/schema/migration.

Bukan pada consumer.

## 11. Rekomendasi task berikutnya

TASK-EF-009 - Document Inbox Foundation

Scope:

- schema inbox canonical;
- membedakan inbox aktif dan salinan informasi;
- memastikan Surat Masuk, Tembusan Surat Masuk, Disposisi Masuk, dan Tembusan Disposisi punya behavior yang benar;
- belum switch consumer sampai producer dan backfill siap.
