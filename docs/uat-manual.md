MANUAL UAT (User Acceptance Testing)

Tanggal: 2026-08-27
Dokumen: Manual UAT untuk perbaikan SIPADI

1. Tujuan

- Memberikan panduan langkah demi langkah bagi tim QA dan stakeholder untuk melakukan UAT terhadap perbaikan yang telah diimplementasikan.

2. Ruang Lingkup

- Modul: Surat Disposisi, Login, Lampiran
- Fokus pada alur pengguna utama dan skenario yang sebelumnya bermasalah.

3. Prasyarat

- Akses ke server UAT dan kredensial (disediakan oleh tim DevOps).
- Branch atau build: feature/fix-disposisi-uat
- Data: dataset uji (subset produksi anonim) sudah terpasang.

4. Peran dan Tanggung Jawab

- Penguji (QA): Menjalankan test case dan mencatat hasil.
- Stakeholder/UAT Owner: Menilai apakah hasil sesuai kebutuhan bisnis.
- Dev: Menindaklanjuti defect dan memperbaiki jika diperlukan.

5. Format Test Case

- ID: TC-XXX
- Judul: singkat dan jelas
- Langkah: langkah terurut untuk dieksekusi
- Data Uji: input yang dipakai
- Hasil yang Diharapkan: deskripsi kondisi sukses
- Hasil Aktual: catatan hasil eksekusi
- Status: Pass / Fail
- Catatan: screenshot, log, atau repro steps jika gagal

6. Contoh Test Case

- ID: TC-001
- Judul: Login berhasil dengan sesi panjang
- Langkah:
    1. Buka halaman login UAT.
    2. Masukkan kredensial valid.
    3. Masuk dan biarkan sesi tetap selama 30 menit.
    4. Akses fitur utama (lihat surat, disposisi).
- Data Uji: akun uat/test@example.com
- Hasil yang Diharapkan: tidak terjadi timeout, akses fungsi normal.

7. Skenario Prioritas

- Login simultan oleh 10 pengguna.
- Alur disposisi lengkap: buat, simpan, kirim, terima.
- Upload lampiran: file 100KB, 5MB, 20MB (melampaui batas).
- Validasi input disposisi: kirim payload duplikat/perintah kosong.

8. Langkah Eksekusi UAT

- Jalankan test case sesuai daftar prioritas.
- Catat semua hasil di template test report (spreadsheet atau tool test management).
- Jika menemukan defect, laporkan ke sistem tiket (sertakan langkah reproduksi dan log).

9. Kriteria Penerimaan

- Semua test case prioritas harus berstatus `Pass`.
- Tidak ada defect kritis atau blocker tersisa.
- Semua defect mayor/minor harus memiliki rencana mitigasi dan estimasi perbaikan.

10. Pelaporan & Sign-off

- QA Lead mengumpulkan hasil test dan membuat laporan ringkas.
- Stakeholder meninjau laporan dan memberikan sign-off jika kriteria terpenuhi.
- Setelah sign-off, tim dapat menjadwalkan release ke produksi.

11. Kontak

- QA Lead: Nama QA (email)
- Dev Lead: Nama Dev (email)
- Project Manager: Nama PM (email)

Terima kasih.
