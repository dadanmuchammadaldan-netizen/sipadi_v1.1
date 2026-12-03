# EF-009 - Document Inbox Foundation

Status: IMPLEMENTED LOCALLY

Tanggal: 2026-08-04

Mode: ARCHITECTURE IMPLEMENTATION

## 1. Tujuan

EF-009 menyiapkan `Document Inbox` sebagai source canonical untuk inbox operasional berbasis Assignment First.

Inbox menjawab pertanyaan:

Assignment mana menerima pekerjaan atau salinan apa?

Scope EF-009:

- schema inbox canonical,
- model inbox,
- producer inbox service,
- rule inbox aktif vs salinan informasi.

Belum melakukan switch consumer.

Belum mengubah badge, list, detail, workflow, UI, PDF, atau notification.

## 2. Root cause

Sebelum EF-009, inbox masih tersebar pada beberapa modul:

- Surat Masuk,
- Tembusan Surat Masuk,
- Disposisi Masuk,
- Tembusan Disposisi,
- Memorandum future alignment.

Risiko pola lama:

- badge dan list dapat memakai query berbeda;
- hak akses bisa kembali memakai user/karyawan;
- `Tembusan Surat Masuk` bisa salah dianggap hanya salinan terminal;
- `Tembusan Disposisi` bisa salah diberi aksi disposisi lanjut;
- consumer rawan fallback ke tabel legacy.

EF-009 menyediakan inbox canonical agar producer nanti membuat satu data operasional berbasis assignment.

## 3. Business rule

Inbox hanya boleh dibuat untuk recipient Assignment.

Manual/external recipient tidak menghasilkan inbox internal.

Inbox role wajib sesuai recipient role.

Pasangan valid:

| Inbox Type | Recipient Role | Actionable | Bisa disposisi? |
| --- | --- | --- | --- |
| `surat_masuk` | `surat_masuk_recipient` | Ya | Ya, jika active assignment punya bawahan sah |
| `tembusan_surat_masuk` | `surat_masuk_cc` | Ya | Ya, jika active assignment punya bawahan sah |
| `disposisi_masuk` | `disposition_recipient` | Ya | Ya, jika active assignment punya bawahan sah |
| `tembusan_disposisi` | `disposition_cc` | Tidak | Tidak |

Catatan:

`can_dispose = true` berarti role mengizinkan disposisi lanjut.

Hak final tetap harus mengecek active assignment memiliki bawahan sah.

`Tembusan Disposisi` selalu terminal/informational.

## 4. Schema yang dibuat

Migration:

`database/migrations/2026_08_04_000003_create_document_inbox_foundation.php`

Tabel:

`tb_document_inbox`

Kolom:

- `id`
- `inbox_type`
- `inbox_role`
- `origin_type`
- `origin_id`
- `origin_reference`
- `recipient_assignment_id`
- `recipient_assignment_snapshot_id`
- `recipient_assignment_snapshot`
- `document_recipient_id`
- `display_label`
- `is_actionable`
- `can_dispose`
- `copy_behavior`
- `status`
- `received_at`
- `read_at`
- `created_at`
- `updated_at`

Index:

- `recipient_assignment_id, status`
- `origin_type, origin_id`
- `inbox_type`
- `inbox_role`
- `document_recipient_id`
- `received_at`

## 5. Model yang dibuat

File:

`app/Models/DocumentInbox.php`

Tipe inbox:

- `surat_masuk`
- `tembusan_surat_masuk`
- `disposisi_masuk`
- `tembusan_disposisi`

Status:

- `unread`
- `read`

## 6. Producer canonical

File:

`app/Services/DocumentInboxService.php`

Method:

- `recordFromRecipient()`

Rule:

- menerima `DocumentRecipient`;
- hanya menerima recipient type `assignment`;
- menolak manual/external recipient;
- menolak pasangan inbox type dan recipient role yang tidak valid;
- menyimpan assignment id, snapshot, display label, origin reference, dan behavior.

Service ini tidak menerima user/karyawan sebagai identity workflow.

## 7. Batas implementasi EF-009

EF-009 belum melakukan:

- switch badge;
- switch list;
- switch detail;
- switch notification;
- mengubah producer Surat Keluar;
- mengubah producer Surat Masuk;
- mengubah producer Disposisi;
- mengubah UI;
- mengubah workflow;
- backfill data lama.

## 8. Guardrail

EF-009 tidak menambahkan:

- fallback;
- compatibility;
- legacy path;
- dual read;
- dual write;
- helper repair;
- parsing identity di consumer.

Jika inbox belum tersedia untuk dokumen tertentu, perbaikan harus dilakukan pada producer/schema/migration.

Bukan pada consumer.

## 9. Rekomendasi task berikutnya

TASK-EF-010 - Producer Integration Plan

Scope:

- audit producer Surat Keluar, Surat Masuk, dan Disposisi;
- tentukan urutan integrasi producer ke:
  - `tb_document_actors`,
  - `tb_document_recipients`,
  - `tb_document_inbox`;
- belum switch consumer;
- belum backfill;
- stop jika ada perubahan arsitektur yang belum disetujui.
