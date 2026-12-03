# EF-015 - Surat Keluar PDF Render Foundation

Status: IMPLEMENTED / UAT TUNED

Tanggal: 2026-08-13

## Tujuan

Menetapkan fondasi render PDF Surat Keluar agar ukuran A4, kop surat, area isi,
footer, dan section tanda tangan konsisten di halaman pertama maupun halaman
lanjutan.

## Source of Truth

Render PDF Surat Keluar hanya menggunakan:

- Template: `resources/views/kotakproses/suratkeluar/pdf/cetak_surat.blade.php`
- Data template aktif: `tb_kop_surat_template`
- Artifact kop: file header dan footer terpisah

Tidak boleh dibuat renderer PDF alternatif atau fallback runtime baru.

## Geometri A4

- Ukuran halaman: A4.
- Padding default: `59px 70px 92px 70px`.
- Fallback padding bila payload kosong: `59px 70px 118px 70px`.
- Margin atas isi halaman pertama dan halaman lanjutan memakai nilai yang sama,
  yaitu margin atas kop ditambah `30px`.
- Isi surat menggunakan area halaman, bukan canvas atau ukuran A4 baru di dalam
  template PDF.

## Kop Header

Header adalah artifact fixed yang berada di luar flow isi surat. Tuning saat ini:

- `top: -90px`
- `left: -64px`
- gambar header `width: 140%`

Setting ini hanya mengatur posisi dan skala visual artifact header. Tidak boleh
mengubah HTML isi surat, data database, workflow, atau ukuran A4.

## Kop Footer

Footer adalah artifact fixed yang berada di luar flow isi surat. Tuning saat ini:

- `bottom: -pageBottomMargin`
- melebar mengikuti area margin kiri-kanan halaman
- `translateX(80px)` sebagai penyesuaian manual final
- gambar footer `width: 115%`

Footer harus tetap berada dekat batas bawah kertas dan tidak menjadi bagian dari
isi TinyMCE.

## Struktur Konten

Section tanda tangan dan section tembusan harus berdiri terpisah:

```text
Isi Surat
  |
  +-- Section TTD
  |
  +-- Section Tembusan
```

Keduanya menggunakan aturan `page-break-inside: avoid` sejauh engine PDF
mendukungnya. Perubahan pemisahan section tidak boleh mengubah data penerima
atau workflow distribusi.

## Guardrail

Perubahan berikut berada di luar fondasi ini dan memerlukan ADR/change request:

- perubahan ukuran A4;
- penggantian template kop;
- penggabungan header/footer ke HTML isi surat;
- perubahan workflow, assignment, producer, atau arsip;
- penambahan renderer PDF kedua;
- perubahan isi TinyMCE atau sanitizer.
