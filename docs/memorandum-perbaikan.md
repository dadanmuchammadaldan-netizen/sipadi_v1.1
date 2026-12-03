MEMORANDUM PERBAIKAN

Tanggal: 2026-08-27
Dari: Tim Pengembang SIPADI
Kepada: Pemangku Kepentingan Proyek
Perihal: Rencana Perbaikan dan Verifikasi (UAT)

1. Tujuan

- Menjelaskan perbaikan yang akan dilakukan pada modul terkait dan langkah verifikasi UAT sebelum rilis.

2. Ringkasan Perbaikan

- Modul: Surat Disposisi, Login, Lampiran
- Ringkasan masalah: beberapa laporan anomali pada proses disposisi, kegagalan sinkronisasi attachment, dan timeout sesi saat login.
- Dampak: Pengguna tidak dapat menyelesaikan alur disposisi secara konsisten; risiko keterlambatan proses internal.

3. Daftar Perubahan yang Diusulkan

- Perbaikan validasi input pada endpoint disposisi untuk mencegah duplikat perintah.
- Perbaikan penanganan upload lampiran (retry + batas ukuran yang jelas).
- Optimasi proses autentikasi untuk mengurangi waktu respons dan mencegah timeout.
- Logging tambahan untuk memudahkan debugging (trace id pada request kritis).

4. Estimasi Waktu & Timeline

- Analisis dan implementasi: 3 hari kerja
- QA internal & integrasi: 1 hari kerja
- UAT stakeholder: 2 hari kerja
- Target rilis: sesuai hasil UAT dan sign-off

5. Lingkungan Pengujian

- Branch: feature/fix-disposisi-uat
- Server UAT: URL dan kredensial akan dikomunikasikan ke tim QA
- Data: subset data produksi anonim untuk reproduksi kasus

6. Kriteria Keberhasilan

- Semua skenario UAT prioritas tinggi lulus tanpa kegagalan kritis.
- Tidak ada regresi pada alur utama (login, lihat surat, disposisi, lampiran).

7. Penanggung Jawab

- Pengembang Lead: Nama Pengembang
- QA Lead: Nama QA
- Koordinasi & Komunikasi: Project Manager

8. Langkah Verifikasi Awal (untuk QA)

- Verifikasi hit endpoint disposisi dengan payload valid dan invalid.
- Uji upload lampiran dengan file berukuran kecil dan besar (melampaui limit).
- Uji kasus login simultan dan long-session.

9. Lampiran

- Daftar isu terkait (nomor tiket), contoh payload, dan log sampel akan dilampirkan.

Harap tinjau dan konfirmasi jadwal UAT serta tim yang akan melakukan pengujian.

Hormat kami,
Tim Pengembang SIPADI
