# EF-013 — Surat Keluar Assignment Picker

Status: IMPLEMENTED

Tanggal: 2026-08-04

## Executive Summary

Tahap ini memindahkan sumber pilihan aktor dan recipient Surat Keluar dari `karyawan_id` menjadi `assignment_id`.

Perubahan ini menyelesaikan celah EF-012, yaitu producer canonical masih harus menerjemahkan pilihan UI berbasis karyawan menjadi assignment aktif tunggal.

Mulai EF-013, UI memilih Assignment Jabatan secara eksplisit.

## Scope

Field Surat Keluar yang dipindahkan ke Assignment Picker:

- Kepada internal
- Tembusan internal
- Pemeriksa
- Penandatangan

Nama field form tetap dipertahankan agar route dan struktur request tidak melebar, tetapi value yang dikirim berubah menjadi `assignment_id`.

## Producer

`SuratKeluarEnterpriseProducer` sekarang menerima:

- reviewer assignment ids
- signer assignment id
- recipient assignment ids
- cc assignment ids

Producer tidak lagi menyelesaikan identity dari `karyawan_id`.

## Workflow Existing

Kolom workflow existing seperti:

- `pemeriksa_id`
- `pemeriksa_ids`
- `penandatangan_id`
- relasi pemeriksa
- relasi tembusan existing

masih disimpan menggunakan `karyawan_id` karena workflow approval/distribusi belum dipindahkan pada tahap ini.

Nilai `karyawan_id` tersebut dihasilkan dari Assignment yang dipilih, bukan dari pilihan user langsung.

## Canonical Source

Tabel canonical yang diisi tetap:

- `tb_document_actors`
- `tb_document_recipients`
- `tb_workflow_assignment_snapshots`

Modal edit membaca selected value dari canonical actor/recipient jika sudah tersedia.

## Guardrail

EF-013 tidak menambahkan:

- fallback baru
- compatibility baru
- legacy path baru
- parsing identity dari JSON
- lookup nama pegawai untuk menentukan identity
- perubahan workflow approval
- perubahan distribusi
- perubahan PDF
- perubahan database

## Known Constraint

Dokumen Draft lama yang belum pernah melewati producer EF-012/EF-013 mungkin belum memiliki canonical actor/recipient.

Untuk dokumen seperti itu, modal parsial tertentu dapat berhenti dan meminta dokumen disimpan ulang melalui form utama agar canonical data terbentuk.

Ini disengaja agar sistem tidak menebak identity dari data lama.

## Risiko UAT

1. Opsi Assignment ganda untuk karyawan yang sama akan muncul sebagai baris berbeda.
2. Admin/user harus memilih jabatan assignment yang benar.
3. Dokumen lama tanpa canonical data perlu disimpan ulang melalui form utama sebelum modal parsial tertentu dapat menghasilkan producer canonical yang lengkap.

## Checklist UAT

1. Rekam Surat Keluar dengan penandatangan definitif.
2. Rekam Surat Keluar dengan penandatangan PLH/PLT.
3. Rekam Surat Keluar dengan penerima internal Assignment.
4. Rekam Surat Keluar dengan penerima custom/manual.
5. Rekam Surat Keluar campuran Assignment + manual.
6. Edit Draft: Tujuan.
7. Edit Draft: Tembusan.
8. Edit Draft: Pemeriksa.
9. Edit Draft: Penandatangan.
10. Verifikasi `tb_document_actors.assignment_id`.
11. Verifikasi `tb_document_recipients.assignment_id`.
12. Verifikasi snapshot assignment terbentuk.

## Rekomendasi Tahap Berikutnya

EF-014 sebaiknya mulai memindahkan producer distribusi Surat Keluar menjadi canonical:

Surat Keluar canonical recipient
↓
Generate Surat Masuk canonical inbox
↓
Surat Masuk menjadi source of truth operasional
