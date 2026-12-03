# ADR-059 — Freeze Template Kop Surat dan Render PDF Surat Keluar

Status: APPROVED / UAT TUNED / FREEZE

Tanggal: 2026-08-13

## Latar Belakang

Selama UAT Surat Keluar dilakukan penyempurnaan tampilan Kop Surat dan cetak PDF agar dokumen resmi konsisten dengan template yang dikelola Super Admin.

Sebelumnya terdapat dua sumber tampilan cetak:

- Blade utama cetak Surat Keluar.
- File fallback cetak Surat Keluar.

Kondisi tersebut membuat tuning posisi body, header, dan footer berpotensi tidak konsisten.

## Keputusan

Template Kop Surat resmi menggunakan tabel:

- `tb_kop_surat_template`

Template terdiri dari dua artifact:

- Header SVG
- Footer SVG

Render PDF Surat Keluar hanya boleh memakai satu template:

- `resources/views/kotakproses/suratkeluar/pdf/cetak_surat.blade.php`

File fallback cetak Surat Keluar dihapus dan tidak boleh dibuat kembali sebagai jalur runtime.

## Rule Template Kop Surat

Super Admin mengelola template kop surat melalui halaman Template Kop Surat.

Template baru wajib memiliki:

- Nama Template
- File Header
- File Footer

Template aktif menjadi source untuk cetak Surat Keluar.

## Rule Cetak PDF Surat Keluar

PDF Surat Keluar membaca header/footer dari Template Kop Surat aktif.

Posisi final hasil UAT:

- Ukuran halaman: A4.
- Content padding default dari `KopSuratService`: `59px 70px 92px 70px`.
- Fallback padding Blade jika payload kosong: `59px 70px 118px 70px`.
- Margin atas halaman pertama dan halaman lanjutan memakai nilai yang sama:
  `pageTopMargin + 30px` (default efektif `89px`).
- Header adalah file terpisah yang dirender fixed, dengan posisi saat ini:
  `top: -90px`, `left: -64px`, dan gambar header `width: 140%`.
- Footer adalah file terpisah yang dirender fixed, mengikuti margin bawah dan
  margin kiri-kanan halaman, dengan `translateX(80px)` sebagai tuning manual,
  serta gambar footer `width: 115%`.
- Header/footer tidak menjadi bagian dari HTML isi surat dan tidak mengubah
  ukuran A4.
- Tembusan dipisahkan dari section tanda tangan.

## Aturan Tuning Geometri

Perubahan posisi header, footer, margin, atau skala gambar harus dilakukan pada
template render tunggal dan dicatat melalui ADR/change request. File kop aktif
tetap dikelola melalui `tb_kop_surat_template`; header dan footer tidak boleh
digabung kembali ke isi surat atau ke template TinyMCE.

## Guardrail Developer

Dilarang membuat kembali:

- fallback renderer PDF
- duplicate template PDF
- jalur compatibility untuk cetak Surat Keluar
- renderer alternatif yang mengubah tampilan tanpa UAT

Perubahan terhadap rule ini hanya boleh dilakukan melalui:

- Change Request resmi
- ADR baru
- Architecture Review

## Dampak

- Template Kop Surat menjadi source resmi untuk header/footer PDF.
- Tuning PDF tidak bercabang lagi.
- Cetak Draft dan Cetak Final memakai jalur render yang sama.
- Perubahan hanya pada presentation/rendering layer.

Tidak mengubah:

- workflow Surat Keluar
- business rule Surat Keluar
- approval
- assignment first
- database workflow
- producer distribusi
