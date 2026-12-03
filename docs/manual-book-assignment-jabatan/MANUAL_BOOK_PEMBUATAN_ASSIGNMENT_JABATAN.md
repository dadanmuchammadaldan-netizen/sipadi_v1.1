# BUKU MANUAL OPERASIONAL: TATA KELOLA & PEMBUATAN ASSIGNMENT JABATAN SIPADI ENTERPRISE
**PT Sang Hyang Seri • Danantara Indonesia**  
*Dokumen Rilis: 24 November 2026*  
*Target: Superadmin, Corporate Secretary & Tim IT*  
*Versi Sistem: SIPADI v1.1 Enterprise*

---

## DAFTAR ISI
1. [BAB 1: Fondasi Arsitektur & Prinsip Multi-Assignment SIPADI](#bab-1-fondasi-arsitektur--prinsip-multi-assignment-sipadi)
2. [BAB 2: Skenario 1 — Penetapan Jabatan Definitif (AVP IT)](#bab-2-skenario-1--penetapan-jabatan-definitif-avp-it)
   - 2.1 Prasyarat: Pengakhiran Pejabat Lama (Alvia Nur Prasetyo, ID #44)
   - 2.2 Jalur 1: Penambahan via Menu Detail Master Karyawan (Terkunci Otomatis)
   - 2.3 Jalur 2: Penambahan Langsung via Menu Master Assignment Jabatan
   - 2.4 Matriks Perbandingan Efisiensi Jalur 1 vs Jalur 2
   - 2.5 Diagram Flowchart 2.1
3. [BAB 3: Skenario 2 — Penambahan Multi-Assignment (Plh. VP Asset & IT)](#bab-3-skenario-2--penambahan-multi-assignment-plh-vp-asset--it)
4. [BAB 4: Verifikasi Sisi Pengguna (Role Switcher & TTE Resmi)](#bab-4-verifikasi-sisi-pengguna-role-switcher--tte-resmi)
5. [BAB 5: SOP & Panduan Pencegahan Masalah Superadmin](#bab-5-sop--panduan-pencegahan-masalah-superadmin)

---

## BAB 1: Fondasi Arsitektur & Prinsip Multi-Assignment SIPADI
* **SSOT Architecture:** Pengelolaan penugasan terpusat pada tabel `tb_jabatan_assignment`. Kolom pada `tb_karyawan` diselaraskan otomatis.
* **Aturan Definitif:** Maksimal 1 orang per kursi jabatan. Kursi tidak boleh diduduki dua pejabat definitif sekaligus.
* **Wewenang Rangkap (Plh/Plt):** Diizinkan berdampingan dengan pejabat definitif tanpa mematikan jabatan pokoknya.
* **Dua Jalur Penambahan:**
  - **Jalur 1 (Detail Karyawan):** Nama pegawai terkunci otomatis (`return_context=show_karyawan`). Sangat aman dari salah pilih.
  - **Jalur 2 (Master Assignment):** Pilihan pegawai fleksibel via dropdown untuk penugasan massal / lintas pegawai.

---

## BAB 2: Skenario 1 — Penetapan Jabatan Definitif (AVP IT)
Mengangkat **TES BOD 1 (ID: 910)** menjadi **AVP Information Technology** (ID Jabatan: 86):
* **Prasyarat (Pengakhiran Pejabat Lama):** Buka penugasan Alvia Nur Prasetyo, S.T. (Assignment ID: 44). Ubah status menjadi `Tidak Aktif` dengan tanggal selesai TMT.
* **Jalur 1 (Detail Karyawan):**
  1. Buka Master Karyawan, cari `tes`, klik tombol detail mata biru.
  2. Pada panel *Riwayat Assignment Jabatan*, klik `+ Tambah Assignment`.
  3. Form terbuka dengan nama TES BOD 1 terkunci otomatis. Pilih jabatan AVP IT, jenis Definitif, simpan penugasan.
* **Jalur 2 (Master Assignment):**
  1. Buka Master Assignment Jabatan, klik `+ Tambah Assignment`.
  2. Pilih TES BOD 1 dari dropdown, pilih jabatan AVP IT, jenis Definitif, simpan penugasan.
* **Diagram 2.1:** Tersedia flowchart lengkap langkah-demi-langkah dengan badge berjarak lega.

---

## BAB 3: Skenario 2 — Penambahan Multi-Assignment (Plh. VP Asset & IT)
Menambahkan wewenang rangkap **Plh. VP Asset & Information Technology**:
* **Aturan Khusus Plh:** Pejabat definitif (Isma Rezza Indrata, S.E.) **TIDAK DINONAKTIFKAN**. Cukup pastikan penugasan Plh lama (jika ada) telah ditutup.
* **Input Penugasan:** Pilih jabatan VP Asset & IT, jenis `Plh.`, status `Aktif`, dan tentukan rentang TMT Mulai s.d. Selesai.
* **Hasil:** Pegawai TES BOD 1 sah memegang 2 penugasan aktif (AVP IT Definitif + Plh. VP Asset & IT).
* **Diagram 3.1:** Tersedia flowchart multi-assignment tanpa merusak jabatan pokok.

---

## BAB 4: Verifikasi Sisi Pengguna
* **Login Multi-Role:** Sistem mendeteksi 2 penugasan aktif dan menyediakan layar transisi *Pilih Assignment*.
* **Modal Navbar:** Pegawai dapat beralih peran kapan saja tanpa logout melalui tombol *Ganti Jabatan* di navbar.
* **Notifikasi Sukses:** *"Sukses: Assignment aktif berhasil diganti ke Plh. VP Asset & Information Technology."*
* **TTE Legal:** Naskah dinas terbit sah membubuhkan titel `Plh. VP Asset & Information Technology` lengkap dengan QR Code validasi.
* **Diagram 4.1:** Alur interaksi pengguna saat login, switch role, dan eksekusi TTE.

---

## BAB 5: SOP & Best Practice
* Pengakhiran masa Plh saat pejabat definitif kembali bertugas.
* Proteksi Reassignment Work Adapters anti-deadlock naskah gantung.
