# EF-012 — Surat Keluar Producer Integration Implementation

Status: IMPLEMENTED

Tanggal: 2026-08-04

## Executive Summary

Tahap ini mulai menghubungkan producer Surat Keluar ke fondasi Enterprise Assignment First.

Perubahan dibatasi pada producer saat Rekam Surat Keluar dan edit Draft/Revise Surat Keluar. Consumer, PDF, workflow approval, distribusi, Surat Masuk, dan Arsip belum dipindahkan pada tahap ini.

## Root Cause

Sebelum EF-012, Surat Keluar masih menghasilkan data operasional utama berbasis `karyawan_id` pada jalur:

- pembuat
- pemeriksa
- penandatangan
- penerima internal
- tembusan internal

Fondasi canonical sudah tersedia melalui:

- `tb_document_actors`
- `tb_document_recipients`
- `tb_workflow_assignment_snapshots`

Namun producer Surat Keluar belum mengisi tabel canonical tersebut.

## Perubahan Producer

Ditambahkan producer khusus:

- `App\Services\SuratKeluar\SuratKeluarEnterpriseProducer`

Producer ini mengisi:

- actor pembuat
- actor pemeriksa
- actor penandatangan
- recipient Kepada assignment
- recipient Kepada manual/custom
- recipient Tembusan assignment
- recipient Tembusan manual/custom

## Titik Integrasi

Integrasi dilakukan pada:

- Rekam Surat Keluar baru.
- Full update Draft/Revisi.
- Update Tujuan.
- Update Tembusan.
- Update Pemeriksa.
- Update urutan Pemeriksa.
- Update Penandatangan.

## Resolver Assignment

Karena UI aktif masih memilih `karyawan_id`, producer hanya menerjemahkan `karyawan_id` menjadi Assignment jika ditemukan tepat satu assignment aktif.

Jika tidak ada assignment aktif atau lebih dari satu assignment aktif, producer berhenti.

Ini disengaja agar sistem tidak menebak identity workflow.

## Database

Tidak ada migration baru.

EF-012 memakai tabel foundation yang sudah aktif:

- `tb_document_actors`
- `tb_document_recipients`
- `tb_workflow_assignment_snapshots`

## Consumer

Tidak ada consumer yang dipindahkan pada tahap ini.

Consumer masih akan dipindahkan pada tahap berikutnya setelah producer canonical stabil.

## Guardrail

EF-012 tidak menambahkan:

- fallback baru
- compatibility baru
- legacy path baru
- parsing identity dari JSON
- lookup nama pegawai sebagai identity workflow
- perubahan workflow approval
- perubahan business rule distribusi

## Risiko UAT

Risiko utama ada pada data master Assignment:

- Jika target penerima/pemeriksa/penandatangan belum memiliki assignment aktif, producer akan gagal.
- Jika satu karyawan memiliki lebih dari satu assignment aktif, UI lama belum cukup untuk menentukan assignment mana yang dimaksud.

Hal ini bukan bug consumer. Itu sinyal bahwa tahap berikutnya perlu memindahkan pilihan aktor/recipient dari `karyawan_id` menjadi `assignment_id`.

## Checklist UAT Berikutnya

1. Rekam Surat Keluar internal dengan penerima assignment tunggal.
2. Rekam Surat Keluar external/manual.
3. Rekam Surat Keluar campuran assignment + manual.
4. Edit tujuan pada Draft.
5. Edit tembusan pada Draft.
6. Edit pemeriksa pada Draft.
7. Edit penandatangan pada Draft.
8. Verifikasi tabel:
   - `tb_document_actors`
   - `tb_document_recipients`
   - `tb_workflow_assignment_snapshots`

## Rekomendasi Tahap Berikutnya

EF-013 sebaiknya memindahkan UI pemilihan aktor/recipient Surat Keluar agar memilih Assignment secara eksplisit, bukan memilih Karyawan.

Dengan begitu producer tidak perlu lagi menerjemahkan `karyawan_id` menjadi Assignment.
