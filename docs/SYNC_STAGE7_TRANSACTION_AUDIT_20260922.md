# Audit Tahap 7 - Relasi transaksi production ke assignment

Database yang diaudit: staging local `sipadi-sync-mysql`, port `3307`.

## Ringkasan

Assignment baseline sudah tersedia untuk 204 karyawan aktif. Audit berikut hanya membaca data dan belum mengubah transaksi.

| Sumber transaksi | Total | Sudah punya assignment | Dapat dipetakan lewat karyawan aktif |
|---|---:|---:|---:|
| `tb_surat_masuk` tujuan | 2,433 | 0 | Perlu aturan tujuan lama |
| `tb_tembusan_suratmasuk` | 4,148 | 0 | 4,118 |
| `tb_disposisi_suratmasuk` | 3,941 | 0 | Belum ada kolom karyawan tujuan langsung |
| `tb_tembusan_disposisi_memo` | 182 | 0 | 182 |
| `tb_surat_tugas_personil` | 45 | 0 | 45 |
| `tb_surat_tugas_pemeriksa` | 28 | 0 | 28 |
| `tb_surat_keluar_pemeriksa` | 2,295 | 0 | 2,268 |

`tb_document_actors` dan `tb_document_recipients` masih kosong pada backup production, sehingga tidak ada relasi assignment lama yang dapat dipertahankan dari kedua tabel tersebut.

## Catatan mapping

- Tembusan surat masuk, tembusan disposisi memo, personil/pemeriksa surat tugas, dan pemeriksa surat keluar dapat dipetakan dengan assignment primary aktif milik `id_karyawan`.
- Sebagian kecil baris tidak memiliki assignment aktif karena karyawan terkait tidak aktif atau tidak cocok; baris tersebut harus masuk laporan pengecualian.
- Tujuan surat masuk memakai `tujuan_id` lama dan belum memiliki assignment. Perlu dipetakan melalui jabatan/karyawan tujuan dengan aturan yang disetujui.
- Detail disposisi surat masuk production lama belum memiliki kolom assignment tujuan langsung, sehingga tidak boleh dipetakan dengan tebakan.
- Penerima memo lama hanya memiliki `karyawan_id`; tabel tersebut belum memiliki kolom assignment. Penambahan kolom dan backfill harus menjadi langkah terpisah.

## Rekomendasi langkah berikutnya

1. Backfill relasi yang memiliki kunci karyawan jelas dan dapat dipetakan unik.
2. Simpan daftar baris yang gagal dipetakan.
3. Susun aturan khusus untuk tujuan surat masuk, penerima memo, dan disposisi surat masuk.
4. Setelah mapping disetujui, jalankan import pada salinan staging baru.
