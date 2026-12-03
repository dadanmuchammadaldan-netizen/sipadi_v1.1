# EF-014C — Rekam Surat Masuk Assignment Producer

Status: IMPLEMENTED

## Executive Summary

EF-014C menyelesaikan producer Rekam Surat Masuk agar data baru mengikuti Assignment First.

Form Rekam Surat Masuk tetap memakai field UI yang sama, tetapi value yang dikirim untuk:

- Tujuan Surat
- Sekretaris
- Tembusan

sekarang adalah `assignment_id`, bukan `id_karyawan`.

## Root Cause

Sebelum EF-014C, Rekam Surat Masuk masih membuat transaksi dari identity pegawai:

- `tujuan_id`
- `sekretaris_id`
- `tembusan_ids`

Akibatnya consumer Surat Masuk tidak bisa dipindahkan penuh ke Assignment First tanpa membuat fallback ke `id_karyawan`.

## Producer Baru

Producer Rekam Surat Masuk sekarang menghasilkan:

### `tb_surat_masuk`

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

### `tb_surat_masuk_cc`

- `assignment_id`
- `jabatan_id`
- `nama_snapshot`
- `jabatan_snapshot`
- `assignment_snapshot`

### `tb_tembusan_suratmasuk`

- `assignment_id`
- `assignment_snapshot_id`
- `jabatan_id`
- `nama_snapshot`
- `jabatan_snapshot`
- `assignment_snapshot`
- `display_label`

### `tb_document_inbox`

Producer juga membuat inbox untuk:

- penerima utama Surat Masuk
- tembusan Surat Masuk

## Schema

Tidak ada migration baru pada EF-014C.

Kolom Assignment First yang dibutuhkan sudah tersedia dari EF-014A/EF-014B.

## Guardrail

EF-014C tidak membuat:

- fallback baru
- compatibility baru
- legacy path baru
- schema baru
- perubahan workflow
- perubahan authorization

Kolom lama yang masih diisi pada tabel existing hanya untuk menjaga struktur transaksi yang sudah ada sampai tahap consumer dipindahkan. Identity producer baru tetap `assignment_id + assignment_snapshot`.

## Consumer

Consumer belum dipindahkan pada EF-014C.

Setelah producer Rekam Surat Masuk selesai, tahap berikutnya adalah memindahkan consumer Surat Masuk:

- COUNT
- LIST
- DETAIL
- lampiran/preview access
- tembusan masuk

agar membaca ownership Assignment yang sama.

## Checklist UAT

1. Rekam Surat Masuk external dengan Tujuan Assignment berhasil disimpan.
2. Sekretaris yang tersedia mengikuti hirarki jabatan tujuan.
3. Tembusan memilih Assignment aktif.
4. `tb_surat_masuk.tujuan_assignment_id` terisi.
5. `tb_surat_masuk.tujuan_assignment_snapshot` terisi.
6. `tb_surat_masuk.diinput_assignment_id` terisi.
7. `tb_surat_masuk_cc.assignment_id` terisi.
8. `tb_tembusan_suratmasuk.assignment_id` terisi jika ada tembusan.
9. `tb_document_inbox.recipient_assignment_id` terisi untuk penerima utama dan tembusan.
