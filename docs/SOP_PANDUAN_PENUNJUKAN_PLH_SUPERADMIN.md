# STANDAR OPERASIONAL PROSEDUR (SOP)
## PENGELOLAAN PENUGASAN PLH (PELAKSANA HARIAN) DI SIPADI

*Sistem Informasi Pengelolaan Arsip dan Dokumen Terintegrasi (SIPADI)*  
*Panduan Khusus Tim Superadmin & Administrator Server*

---

> [!CAUTION]
> ### ⚠️ ATURAN EMAS (THE GOLDEN RULE)
> **DILARANG KERAS** mengubah jabatan atau membuat akun baru di menu **Master Karyawan** untuk urusan Plh/Plt!  
> - Jangan pernah membuat NIK samaran berakhiran `.plh` atau `.plt`.  
> - 1 Orang Pegawai hanya boleh memiliki **1 Akun Resmi (NIK Asli)**.  
> - **Semua urusan penunjukan, perpanjangan, dan penonaktifan Plh 100% dilakukan di menu: `Jabatan Assignment`.**

---

## 1. Konsep Dasar Multi-Assignment SIPADI

Untuk menghindari kebingungan, pahami 3 pilar penugasan di sistem SIPADI:

| Elemen | Definisi | Contoh Nyata |
| :--- | :--- | :--- |
| **Karyawan** *(Orangnya)* | Akun fisik manusia (NIK, Nama, Email, Akun Login). | **Bpk. Budi S.** (NIK: `19850101xxxx`) &bull; *Hanya 1 akun tunggal.* |
| **Jabatan** *(Kursinya)* | Posisi/kursi struktural di organisasi. | **Direktur Operasi & Komersial** |
| **Assignment** *(Penugasan)* | Hubungan siapa yang duduk di kursi, jenis statusnya, dan masa berlakunya. | Bpk. Budi S. ditugaskan sebagai **PLH** (10 Nov 2026 s/d 13 Nov 2026). |

---

## 1.1. Pemisahan Peran: Menu Karyawan vs Menu Assignment Jabatan

Agar alur kerja tidak membingungkan dan tidak terjadi kesalahan input:

| Kegiatan | Menu yang Digunakan | Penjelasan |
| :--- | :--- | :--- |
| **Karyawan Baru Masuk Perusahaan** | **Kelola Master Data $\rightarrow$ Karyawan $\rightarrow$ Tambah Karyawan** | Daftarkan data dasar manusia (Nama, NIK KTP/Asli, Email login, Password, Foto). |
| **Ubah Identitas / Reset Password / Ganti No HP** | **Kelola Master Data $\rightarrow$ Karyawan $\rightarrow$ Edit Karyawan** | Buka **Tab 1: Identitas & Akun Login** untuk mengubah data diri pegawai. |
| **Penunjukan Plh / Plt Baru** | **Kelola Master Data $\rightarrow$ Assignment Jabatan $\rightarrow$ Tambah Assignment** | Pilih pegawai dan jabatan terkait, set jenis **PLH/PLT**, isi tanggal mulai & selesai, upload SK. |
| **Perpanjangan / Pengaktifan Plh Lama** | **Kelola Master Data $\rightarrow$ Assignment Jabatan $\rightarrow$ Edit Assignment** | Buka assignment Plh pegawai tersebut, set status **Aktif**, perbarui tanggal berakhir. |
| **Rotasi / Promosi Jabatan Definitif** | **Kelola Master Data $\rightarrow$ Assignment Jabatan $\rightarrow$ Tambah / Edit Assignment** | Daftarkan SK promosi/mutasi resmi melalui assignment jabatan. |

> [!WARNING]
> **PENTING UNTUK SUPERADMIN:**  
> Jangan mencari-cari atau memaksakan penambahan penugasan Plh dari form *Edit Karyawan*. Form Edit Karyawan difokuskan untuk identitas akun pegawai. Seluruh urusan Plh, Plt, dan mutasi jabatan selalu bermuara di **Assignment Jabatan**.

---

## 2. Alur Keputusan Penunjukan Plh

```mermaid
flowchart TD
    Start(["Ada Penugasan Plh Baru / Perpanjangan"]) --> AksesMenu["1. Login Superadmin & Buka Menu:<br><b>Jabatan Assignment</b><br>(URL: /superadmin/jabatan-assignment)"]
    
    AksesMenu --> CekKondisi{"2. Apakah pegawai & jabatan ini<br>sudah pernah tercatat sebelumnya?"}
    
    %% Skenario A
    CekKondisi -- "Ya, Pernah (Data Lama Ada)" --> SkenarioA["<b>SKENARIO A: Aktifkan / Perpanjang Data Lama</b><br>(Paling Cepat & Praktis)"]
    SkenarioA --> CariTabel["Cari baris penugasan pegawai di tabel<br>(Status saat ini: Tidak Aktif)"]
    CariTabel --> KlikEdit["Klik tombol <b>Edit (✏️)</b>"]
    KlikEdit --> FormEdit["• Ubah Status: <b>Aktif</b><br>• Perbarui: <b>Tanggal Mulai & Selesai</b><br>• Update No. SK & PDF SK (jika ada)"]
    FormEdit --> SimpanA["Klik <b>Simpan Perubahan</b>"]
    
    %% Skenario B
    CekKondisi -- "Belum Pernah / Butuh Arsip SK Baru" --> SkenarioB["<b>SKENARIO B: Tambah Penugasan Baru</b><br>(Rapi untuk Arsip SK Baru)"]
    SkenarioB --> KlikTambah["Klik tombol <b>[+ Tambah Assignment]</b>"]
    KlikTambah --> FormTambah["• Pilih Karyawan: <b>Bpk. Budi S. (NIK Asli)</b><br>• Pilih Jabatan: <b>Direktur Operasi & Komersial</b><br>• Tipe Assignment: <b>PLH</b><br>• Isi Tanggal: <b>Mulai & Selesai</b><br>• Masukkan No. SK & Upload PDF SK"]
    FormTambah --> SimpanB["Klik <b>Simpan Assignment</b>"]
    
    %% Selesai
    SimpanA --> Selesai(["SELESAI: Penugasan Aktif!<br>Pejabat otomatis bisa memproses Paraf & Tanda Tangan Surat"])
    SimpanB --> Selesai
```

---

## 3. Langkah demi Langkah Pelaksanaan

### Tahap Awal: Masuk ke Halaman yang Tepat
1. Login sebagai **Superadmin**.
2. Di sidebar navigasi, klik menu **Jabatan Assignment** (URL: `/superadmin/jabatan-assignment`).

### PILIHAN 1: Perpanjangan Waktu / Aktifkan Kembali (Data Lama Ada)
*Gunakan jika Plh kemarin mau diperpanjang harinya:*
1. Di tabel, cari nama pegawai pada jabatan Plh tersebut.
2. Klik tombol **Edit (✏️)**.
3. Pada form edit:
   - Pastikan **Status** disetel ke: **`Aktif`**.
   - Sesuaikan kolom **Tanggal Selesai** dengan batas waktu penugasan yang baru.
   - Perbarui nomor SK atau upload PDF SK terbaru (jika ada).
4. Klik **Simpan Perubahan**. Selesai!

### PILIHAN 2: Penunjukan Plh Baru / SK Baru
*Gunakan jika pegawai ini baru pertama kali menjadi Plh jabatan tersebut, atau jika ingin arsip nomor SK tercatat terpisah:*
1. Di halaman index Jabatan Assignment, klik tombol **`+ Tambah Assignment`** di kanan atas.
2. Isi formulir:
   - **Karyawan:** Pilih nama pegawai (gunakan akun dengan **NIK asli**, bukan kloningan).
   - **Jabatan:** Pilih kursi jabatan yang di-Plh-kan (contoh: *Direktur Operasi & Komersial*).
   - **Tipe Assignment:** Pilih **`PLH`**.
   - **Masa Penugasan:** Masukkan tanggal **Mulai** dan tanggal **Selesai**.
   - **Nomor SK & Berkas:** Isi nomor SK dan lampirkan dokumen PDF SK penugasan.
3. Klik **Simpan Assignment**. Selesai!

---

## 4. Tanya Jawab Penting & Keamanan Data (FAQ)

### Q1: Apakah Penunjukan Plh Berdampak ke Dokumen Surat yang Sudah Terbit?
**TIDAK BERDAMPAK SAMA SEKALI.**  
Sistem SIPADI menggunakan mekanisme **`Snapshot`** (`WorkflowAssignmentSnapshot` dan `SuratKeluarPemeriksa`). Saat surat ditandatangani/diparaf, nama pejabat dan gelarnya pada detik itu langsung dikunci permanen. Dokumen lama tidak akan pernah berubah atau rusak meskipun pejabat Plh dinonaktifkan kemudian hari.

### Q2: Bagaimana Jika dalam 1 Surat Ada Pejabat Definitif dan Plh Sekaligus?
**SANGAT AMAN.**
- **Tembusan (Cc):** Surat bisa ditembuskan ke Pejabat Definitif dan Plh sekaligus. Keduanya akan menerima arsip dokumen di inbox masing-masing secara independen.
- **Pemeriksa (Reviewer / Paraf):** Sistem memeriksa antrean surat berdasarkan `assignment_id`. Saat pejabat Plh login dan membuka kotak proses, dokumen otomatis masuk ke antrean tugas paraf beliau sebagai Plh.
- **Penandatangan:** Judul penandatangan pada lembar naskah otomatis berbunyi resmi: *"Plh. [Nama Jabatan]"*.

### Q3: Bagaimana Cara Mengakhiri Masa Tugas Plh?
Jika masa tugas sudah selesai atau pejabat definitif telah aktif kembali sebelum masa Plh berakhir:
1. Buka menu **Jabatan Assignment**.
2. Klik tombol **Edit (✏️)** pada baris assignment Plh tersebut.
3. Ubah kolom **Status** menjadi **`Tidak Aktif`** (atau sesuaikan tanggal selesainya menjadi hari ini).
4. Klik **Simpan Perubahan**. Selesai. Jabatan definitif pegawai tersebut tidak terganggu sama sekali.

### Q4: Larangan Hapus / Drop Data Lama
Jangan pernah menghapus (`DELETE` / `DROP`) baris data karyawan atau assignment lama yang statusnya tidak aktif. Data tersebut tetap dibutuhkan oleh sistem sebagai relasi riwayat audit pada surat-surat yang pernah ditandatangani di masa lalu.
