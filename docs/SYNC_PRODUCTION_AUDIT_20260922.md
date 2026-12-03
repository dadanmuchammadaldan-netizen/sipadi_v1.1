# Audit awal sinkronisasi production SIPADI

Tanggal audit: 2026-09-22

## Kondisi

- Sumber production: `database/20260922085643.sql` (full MySQL dump, 237 MB).
- Dump berisi `DROP TABLE`, sehingga tidak boleh dijalankan ke database aktif.
- Dump memiliki master `tb_karyawan`, `tb_jabatan`, `tb_kodejabatan`, `tb_direktorat`, dan `tb_lvjabatan`.
- Dump tidak memiliki tabel `tb_jabatan_assignment` dan `tb_assignment_type`.
- Source code local memiliki migration dan kode yang membutuhkan kedua tabel assignment tersebut.
- Migration local terbaru berjalan sampai 2026-09-11, sedangkan tabel `migrations` di dump berhenti pada migration 2026-05-19.

## Kesimpulan tahap awal

Database staging harus dibangun dari dump production, kemudian dinaikkan dengan migration local. Master jabatan dan kode jabatan dari dump menjadi sumber pemetaan assignment. Assignment tidak dapat disalin dari dump karena memang belum tersedia di sana.

## Tahap berikutnya

1. Sediakan server MySQL/client untuk membuat database staging.
2. Restore dump ke database staging terpisah.
3. Jalankan migration local pada staging.
4. Periksa hasil pembuatan tabel assignment dan kompatibilitas foreign key.
5. Susun mapping berdasarkan `tb_karyawan`, `tb_jabatan`, `tb_kodejabatan`, `tb_direktorat`, dan `tb_lvjabatan`.

Tidak ada database yang diubah dalam audit ini.
