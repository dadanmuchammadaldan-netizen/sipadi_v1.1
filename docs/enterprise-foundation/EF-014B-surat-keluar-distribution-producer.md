# EF-014B — Surat Keluar Distribution Producer

Status: IMPLEMENTED

## Executive Summary

EF-014B menyelesaikan producer distribusi Surat Keluar ke Surat Masuk agar menggunakan recipient canonical Assignment First.

Distribusi tidak lagi mengambil sumber penerima dari tabel penerima/tembusan lama sebagai dasar producer. Source producer sekarang adalah `tb_document_recipients` yang sudah berisi:

- `assignment_id`
- `assignment_snapshot_id`
- `assignment_snapshot`
- `display_label`

Recipient manual/custom tetap menjadi bagian dokumen Surat Keluar, tetapi tidak menghasilkan Surat Masuk.

## Root Cause

Producer distribusi Surat Keluar sebelumnya masih berangkat dari identity karyawan pada struktur penerima/tembusan lama. Akibatnya Surat Masuk dan Tembusan Surat Masuk masih berpotensi dibuat berdasarkan `id_karyawan`, bukan `assignment_id`.

Ini belum cukup untuk Assignment First karena ownership workflow Surat Masuk harus diwariskan dari Assignment Jabatan, bukan dari orang/user.

## Schema yang Berubah

### `tb_surat_masuk`

Unique distribution key direkey dari:

- `surat_keluar_id`
- `tujuan_id`

menjadi:

- `surat_keluar_id`
- `tujuan_assignment_id`

Index lama berbasis karyawan hanya dipertahankan sebagai index non-unique untuk kolom existing yang masih ada di tabel, bukan sebagai source of truth workflow.

### `tb_tembusan_suratmasuk`

Unique distribution key direkey dari:

- `id_surat_masuk`
- `id_karyawan`

menjadi:

- `id_surat_masuk`
- `assignment_id`

Duplicate unique index pada pasangan `id_surat_masuk + assignment_id` juga dinormalkan agar hanya ada satu canonical unique index.

## Migration

- `2026_08_04_000006_rekey_surat_masuk_distribution_unique_to_assignment.php`
- `2026_08_04_000007_normalize_tembusan_suratmasuk_assignment_unique_index.php`

Keduanya reversible.

## Producer yang Berubah

`app/Http/Controllers/Kotakproses/SuratKeluarController.php`

Method distribusi Surat Keluar ke Surat Masuk sekarang membaca `DocumentRecipient` canonical:

- `recipient_group = kepada`
- `recipient_role = document_recipient`
- `recipient_type = assignment`

Untuk Tembusan:

- `recipient_group = tembusan`
- `recipient_role = document_cc`
- `recipient_type = assignment`

Producer membuat:

- `tb_surat_masuk` untuk recipient Assignment internal.
- `tb_tembusan_suratmasuk` untuk tembusan Assignment.
- `tb_document_inbox` untuk Surat Masuk dan Tembusan Surat Masuk.

Recipient manual/custom tidak menghasilkan Surat Masuk.

## Consumer Terdampak

Belum ada consumer yang direfactor pada EF-014B.

EF-014B adalah tahap producer completion. Consumer COUNT/LIST/DETAIL akan ditertibkan pada tahap berikutnya agar membaca data Assignment First yang sudah diproduksi.

## Database sebagai Source of Truth

Setelah EF-014B, data distribusi operasional Surat Masuk tidak lagi ditentukan dari nama pegawai atau parsing snapshot.

Identity utama tersimpan eksplisit pada:

- `tujuan_assignment_id`
- `tujuan_assignment_snapshot_id`
- `tujuan_assignment_snapshot`
- `tujuan_display_label`
- `pengirim_assignment_id`
- `pengirim_assignment_snapshot`
- `pengirim_display_label`
- `diinput_assignment_id`
- `diinput_assignment_snapshot`

Untuk tembusan Surat Masuk:

- `assignment_id`
- `assignment_snapshot_id`
- `assignment_snapshot`
- `display_label`

## Guardrail

EF-014B tidak menambahkan:

- fallback baru
- compatibility baru
- legacy path baru
- parsing identity dari snapshot
- perubahan workflow approval/pemeriksa/TTD
- perubahan business rule distribusi

## Risiko UAT

- Dokumen lama yang belum memiliki canonical `tb_document_recipients` tidak menjadi target EF-014B. Dokumen baru harus melalui producer Surat Keluar canonical.
- Tahap consumer berikutnya wajib memastikan COUNT/LIST/DETAIL/Inbox membaca ownership Assignment yang sama.

## Checklist UAT

1. Surat Keluar internal dengan satu recipient Assignment menghasilkan satu Surat Masuk.
2. Surat Keluar internal dengan beberapa recipient Assignment menghasilkan Surat Masuk per Assignment.
3. Recipient manual/custom tidak menghasilkan Surat Masuk.
4. Campuran Assignment + Manual hanya menghasilkan Surat Masuk untuk Assignment.
5. Tembusan Assignment menghasilkan Tembusan Surat Masuk.
6. Tembusan manual/custom tidak menghasilkan Tembusan Surat Masuk.
7. Inbox Surat Masuk terbentuk berdasarkan `recipient_assignment_id`.
8. Tidak ada duplicate Surat Masuk untuk Assignment yang sama.
