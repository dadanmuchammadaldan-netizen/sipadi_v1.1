# EF-014D — Surat Masuk Consumer Assignment First

Status: IMPLEMENTED

## Executive Summary

EF-014D memindahkan consumer utama Surat Masuk agar membaca ownership dari Assignment First.

Scope tahap ini:

- Badge/Bell Surat Masuk
- List Surat Masuk
- Detail Surat Masuk access
- Card count dashboard Surat Masuk
- List/Detail Tembusan Surat Masuk

Submit/producer Disposisi belum dipindahkan pada tahap ini.

## Root Cause

Setelah producer Surat Keluar dan Rekam Surat Masuk menghasilkan `assignment_id`, consumer Surat Masuk masih membaca ownership lama:

- `tb_surat_masuk.tujuan_id`
- `tb_surat_masuk_cc.karyawan_id`
- `tb_tembusan_suratmasuk.id_karyawan`

Ini menyebabkan risiko badge/list/detail berbeda dan bertentangan dengan Assignment First.

## Consumer yang Diubah

### Surat Masuk utama

List dan detail sekarang memakai:

- `tb_surat_masuk.tujuan_assignment_id`
- `tb_surat_masuk_cc.assignment_id`

Assignment aktif user berasal dari:

- `tb_karyawan.current_assignment_id`

Untuk sekretaris, assignment pendamping dihitung dari:

- active assignment sekretaris
- `tb_hirarki`
- active assignment jabatan atasan

Tidak memakai `getAtasanIdsForSekretaris()` pada consumer Surat Masuk utama.

### Badge/Bell

Badge Surat Masuk utama sekarang menghitung unread dari:

- `tb_surat_masuk.tujuan_assignment_id`
- `dilihat_tujuan_at IS NULL`

Badge Tembusan Surat Masuk sekarang mengikuti:

- `tb_tembusan_suratmasuk.assignment_id`
- `dilihat_tembusan_at IS NULL`

### Dashboard

Card count Surat Masuk sekarang memakai assignment scope yang sama:

- direct active assignment
- assignment atasan untuk sekretaris
- `tb_surat_masuk_cc.assignment_id`

### Tembusan Surat Masuk

List/detail Tembusan Surat Masuk sekarang memakai:

- `tb_tembusan_suratmasuk.assignment_id`

Mark as read juga berdasarkan `assignment_id`.

## Yang Tidak Diubah

EF-014D tidak mengubah:

- workflow
- producer Surat Masuk
- producer Surat Keluar
- submit Disposisi
- schema database
- migration
- PDF
- Arsip

## Guardrail

EF-014D tidak membuat:

- fallback baru
- compatibility baru
- legacy path baru
- dual read
- dual write

Sisa pembacaan `id_karyawan/kepada_id/dibuat_oleh` yang masih ada berada pada modul lain yang belum masuk scope tahap ini, terutama:

- Disposisi Surat Masuk
- Tembusan Disposisi
- Surat Keluar legacy display/export
- Dashboard detail access lama

Area tersebut harus dipindahkan pada task berikutnya, bukan ditambal di consumer Surat Masuk.

## Checklist UAT

1. Login dengan assignment penerima Surat Masuk.
2. Badge Surat Masuk muncul sesuai unread.
3. List Surat Masuk menampilkan dokumen yang sama dengan badge.
4. Detail Surat Masuk bisa dibuka oleh assignment penerima.
5. Sekretaris melihat Surat Masuk sesuai assignment jabatan atasan.
6. Tembusan Surat Masuk tampil berdasarkan assignment tembusan.
7. Tembusan Surat Masuk read/unread berubah pada row assignment yang benar.
8. Card dashboard Surat Masuk sama dengan list Surat Masuk.

## Rekomendasi Berikutnya

Lanjutkan ke Disposisi Surat Masuk Assignment First:

- List Disposisi Masuk/Keluar
- Form Buat Disposisi
- Submit Disposisi
- Penerima Disposisi
- Tembusan Disposisi
- Riwayat Disposisi
