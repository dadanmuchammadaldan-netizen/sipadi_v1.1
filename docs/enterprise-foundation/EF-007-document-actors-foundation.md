# EF-007 - Document Actors Foundation

Status: IMPLEMENTED LOCALLY

Tanggal: 2026-08-04

Mode: ARCHITECTURE IMPLEMENTATION

## 1. Tujuan

EF-007 menyiapkan fondasi `Document Actor` sebagai catatan resmi assignment jabatan yang berperan pada dokumen.

Document Actor menjawab pertanyaan:

Pada dokumen tertentu, Assignment Jabatan mana yang menjadi pembuat, pemeriksa, persetujuan, finalisasi, penandatangan, pengirim disposisi, atau penerima disposisi?

Document Actor bukan:

- role menu,
- level user,
- hak akses karyawan,
- konfigurasi sidebar.

Role/menu access menentukan siapa boleh membuka fitur.

Document Actor mencatat siapa yang benar-benar berperan pada transaksi dokumen tertentu.

## 2. Root cause

Sebelum EF-007, actor workflow tersebar di tabel modul masing-masing.

Contoh:

- Surat Keluar menyimpan pembuat/pemeriksa/penandatangan pada struktur surat.
- Surat Masuk menyimpan penerima/penginput pada struktur surat masuk.
- Disposisi menyimpan pengirim/penerima pada struktur disposisi.
- Arsip membutuhkan actor dari berbagai sumber.

Risiko dari pola lama:

- tiap modul memiliki format actor sendiri;
- sebagian actor masih rawan berbasis user/karyawan;
- consumer berisiko membuat fallback;
- arsip harus membaca banyak sumber;
- snapshot actor historis tidak seragam.

EF-007 menyiapkan tabel canonical lintas modul agar actor dokumen selalu berbasis Assignment First.

## 3. Business rule

Actor dokumen adalah Assignment Jabatan.

Bukan:

- user,
- karyawan,
- level,
- nama pegawai.

Alur:

User login

↓

Pilih Active Assignment

↓

Assignment Jabatan menjadi actor dokumen

↓

Producer menyimpan assignment id + snapshot

↓

Consumer membaca data actor

Jika karyawan resign, pindah jabatan, atau assignment selesai, dokumen lama tetap menyimpan actor assignment historis.

## 4. Schema yang dibuat

Migration:

`database/migrations/2026_08_04_000001_create_document_actors_foundation.php`

Tabel:

`tb_document_actors`

Kolom:

- `id`
- `document_type`
- `document_id`
- `actor_role`
- `actor_sequence`
- `assignment_id`
- `assignment_snapshot_id`
- `assignment_snapshot`
- `display_label`
- `acted_at`
- `created_at`
- `updated_at`

Index:

- `document_type, document_id`
- `actor_role`
- `assignment_id`
- `assignment_snapshot_id`
- unique `document_type, document_id, actor_role, actor_sequence`

## 5. Model yang dibuat

File:

`app/Models/DocumentActor.php`

Role awal:

- `creator`
- `reviewer`
- `approver`
- `finalizer`
- `signer`
- `surat_masuk_recipient`
- `disposition_sender`
- `disposition_recipient`

Catatan:

Role penerima/tembusan dokumen lebih lengkap akan ditangani pada Unified Recipient Foundation.

## 6. Producer canonical

File:

`app/Services/DocumentActorService.php`

Tanggung jawab:

- menerima `JabatanAssignment`;
- membuat assignment snapshot lewat `AssignmentSnapshotService`;
- menyimpan actor canonical ke `tb_document_actors`;
- menyimpan `assignment_id`, `assignment_snapshot_id`, `assignment_snapshot`, dan `display_label`.

Service ini tidak menerima user/karyawan sebagai identity utama.

## 7. Batas implementasi EF-007

EF-007 hanya menyiapkan foundation.

Belum dilakukan:

- switch consumer;
- mengubah controller Surat Keluar;
- mengubah controller Surat Masuk;
- mengubah controller Disposisi;
- mengubah PDF;
- mengubah UI;
- mengubah workflow;
- backfill data lama.

## 8. Hubungan dengan Role/Menu Access

`tb_level`, Hak Akses Karyawan, Akses Menu, dan Workflow menu adalah konfigurasi akses aplikasi.

Contoh:

- user boleh buka Surat Keluar;
- admin boleh buka master;
- superadmin boleh buka sistem.

`tb_document_actors` adalah catatan transaksi dokumen.

Contoh:

- dokumen 001 dibuat oleh Assignment AVP IT;
- dokumen 001 diperiksa oleh Assignment VP IT;
- dokumen 001 ditandatangani oleh Assignment Direktur Utama.

Keduanya tidak boleh disatukan.

Alasan:

Permission bisa berubah, tetapi riwayat actor dokumen tidak boleh berubah.

## 9. Guardrail

EF-007 tidak menambahkan:

- fallback;
- compatibility;
- legacy path;
- dual read;
- dual write;
- helper repair;
- parsing identity di consumer.

Jika producer workflow nanti belum bisa menghasilkan actor assignment lengkap, perbaikannya ada di producer atau schema, bukan consumer.

## 10. Rekomendasi task berikutnya

TASK-EF-008 - Unified Recipient Foundation

Scope:

- schema recipient unified;
- membedakan `kepada` dan `tembusan`;
- membedakan recipient assignment dan manual;
- memasukkan rule EF-006:
  - `Tembusan Surat Masuk` bisa disposisi jika punya bawahan;
  - `Tembusan Disposisi` terminal/informational;
- belum switch consumer sampai producer dan backfill siap.
