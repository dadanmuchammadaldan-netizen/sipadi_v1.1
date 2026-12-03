# EF-014A — Surat Masuk Assignment First Schema

Status: IMPLEMENTED

Tanggal: 2026-08-04

## Executive Summary

Tahap ini menyiapkan schema `Surat Masuk` dan `Tembusan Surat Masuk` agar dapat menjadi Source of Truth Assignment First pada tahap producer berikutnya.

Perubahan ini hanya schema dan model readiness.

Belum ada perubahan workflow, distribusi, consumer, PDF, notification, atau authorization.

## Root Cause

Distribusi Surat Keluar ke Surat Masuk masih bergantung pada struktur lama:

- `tb_surat_masuk.tujuan_id`
- `tb_tembusan_suratmasuk.id_karyawan`

Padahal arsitektur final membutuhkan Surat Masuk sebagai source of truth operasional berbasis Assignment Jabatan.

Jika producer distribusi dipindahkan tanpa schema ini, sistem akan kembali membutuhkan mapping/fallback dari Assignment ke Karyawan pada runtime.

## Schema yang Diubah

### `tb_surat_masuk`

Kolom Assignment First yang distandarkan:

- `pengirim_assignment_id`
- `pengirim_nama_snapshot`
- `pengirim_jabatan_snapshot`
- `pengirim_assignment_snapshot`
- `pengirim_display_label`
- `tujuan_assignment_id`
- `tujuan_assignment_snapshot_id`
- `tujuan_jabatan_id`
- `tujuan_nama_snapshot`
- `tujuan_jabatan_snapshot`
- `tujuan_assignment_snapshot`
- `tujuan_display_label`
- `diinput_assignment_id`
- `diinput_nama_snapshot`
- `diinput_jabatan_snapshot`
- `diinput_assignment_snapshot`

### `tb_tembusan_suratmasuk`

Kolom Assignment First yang distandarkan:

- `assignment_id`
- `assignment_snapshot_id`
- `jabatan_id`
- `nama_snapshot`
- `jabatan_snapshot`
- `assignment_snapshot`
- `display_label`

## Migration

Migration baru:

- `2026_08_04_000004_add_assignment_first_to_surat_masuk_tables.php`
- `2026_08_04_000005_complete_assignment_first_surat_masuk_schema.php`

Kedua migration:

- reversible
- memakai guard `hasColumn`
- aman untuk database yang sebagian kolomnya sudah ada
- tidak menghapus data lama
- tidak mengubah nilai existing

## Model Readiness

Model yang diperbarui:

- `App\Models\SuratMasuk`
- `App\Models\TembusanSuratMasuk`

Perubahan hanya:

- `fillable`
- `casts`

## Producer

Belum diubah pada tahap ini.

Producer distribusi akan dipindahkan pada EF-014B.

## Consumer

Belum diubah pada tahap ini.

Consumer tetap berjalan seperti sebelumnya sampai producer canonical Surat Masuk tersedia.

## Guardrail

EF-014A tidak menambahkan:

- fallback
- compatibility
- legacy path baru
- dual read
- dual write
- perubahan workflow
- perubahan business rule
- perubahan authorization
- perubahan notification

## Verifikasi

Sudah dijalankan:

- `docker exec sipadi-php php artisan migrate`
- syntax check migration
- syntax check model
- schema check kolom final

## Rekomendasi Tahap Berikutnya

EF-014B:

Distribusi Surat Keluar harus membaca `tb_document_recipients` sebagai source producer.

Aturan:

- Recipient Assignment → menghasilkan Surat Masuk.
- Recipient Manual → tidak menghasilkan Surat Masuk.
- Tembusan Assignment → menghasilkan Tembusan Surat Masuk.
- Tembusan Manual → tidak menghasilkan Tembusan Surat Masuk.
- Semua hasil distribusi membawa assignment id dan snapshot.
