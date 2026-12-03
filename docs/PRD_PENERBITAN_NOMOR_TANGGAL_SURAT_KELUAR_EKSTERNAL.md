# PRODUCT REQUIREMENT DOCUMENT (PRD)
## PENERBITAN NOMOR & TANGGAL SURAT KELUAR EKSTERNAL (NON-QR / TTD BASAH)

| Dokumen Kontrol | Keterangan |
| :--- | :--- |
| **Judul Fitur** | Early Number & Date Issuance for External Outgoing Letter (Non-QR Flow) |
| **Aplikasi / Modul** | SIPADI - Sistem Informasi Pengelolaan Arsip dan Dokumen Digital / Kotak Proses & Surat Keluar |
| **Versi Dokumen** | 1.0.0 (Resmi Disepakati) |
| **Status Dokumen** | **FINAL / DISETUJUI** |
| **Tanggal Efektif** | 29 Oktober 2026 |

---

## 1. LATAR BELAKANG & TUJUAN BISNIS

### 1.1 Latar Belakang
Pada alur persuratan keluar eksternal yang menggunakan metode konvensional/tanda tangan basah (Non-QR), proses penandatanganan fisik seringkali memerlukan waktu tunggu karena ketersediaan atau mobilitas penandatangan. Di sisi lain, unit kerja pembuat surat membutuhkan dokumen fisik yang sudah memiliki nomor dan tanggal resmi untuk segera dicetak, dipersiapkan lampirannya, dan diajukan secara fisik ke penandatangan. 

Pada sistem sebelumnya, nomor dan tanggal surat baru terbit di tahap akhir setelah penandatangan menyelesaikan aksinya secara digital, sehingga menghambat proses cetak fisik dan pengajuan berkas.

### 1.2 Tujuan
1. Mempercepat siklus operasional surat keluar eksternal dengan menerbitkan nomor dan tanggal surat resmi tepat setelah **Pemeriksa Terakhir** menyetujui dokumen.
2. Memfasilitasi kebutuhan cetak fisik dokumen lengkap dengan nomor dan tanggal resmi sebelum penandatanganan basah dilakukan.
3. Menjamin akurasi tata kelola penomoran buku agenda agar tidak terjadi nomor loncat/bolong jika penandatangan meminta revisi redaksional.
4. Menegaskan batasan hak akses (termasuk peran Sekretaris sebagai *read-only*) tanpa mengubah tata letak cetak (*print layout*) yang sudah baku.

---

## 2. RUANG LINGKUP (SCOPE & BOUNDARIES)

### 2.1 Masuk dalam Ruang Lingkup (In-Scope)
* **Hanya berlaku untuk Surat Keluar Eksternal Non-QR (Tanda Tangan Basah)**.
* Logika transisi status saat pemeriksa terakhir menyetujui dokumen.
* Penerbitan dan penguncian `nomor_surat` dan `tanggal_surat` di database.
* Penanganan status revisi oleh penandatangan tanpa membuang/mereset nomor yang telah terbit.
* Pengaturan hak cetak dan hak akses Sekretaris (Read-Only saat bukan sebagai konseptor).

### 2.2 Di Luar Ruang Lingkup (Out-of-Scope)
* **Surat Keluar Internal (Memo, Nota Dinas, Surat Internal, dll):** **SAMA SEKALI TIDAK DIUBAH** dan tetap mengikuti alur eksisting penomoran saat penandatangan selesai.
* **Surat Eksternal Bersertifikasi QR / TTE (Tanda Tangan Elektronik):** Tetap mengikuti siklus digital signature standar.
* **Tata Letak / Ruang Cetak (*Print Layout*):** **TIDAK ADA PERUBAHAN TATA LETAK**. Tidak ada penambahan teks instansi baru, NIK, atau gelar pejabat di luar template yang sudah ada. Hanya bidang nomor dan tanggal yang otomatis terisi nilainya.

---

## 3. SPESIFIKASI ALUR KERJA (WORKFLOW SPECIFICATION)

### 3.1 Diagram Status Lifecycle

```
[Draft Konseptor]
       │
       ▼
[Pemeriksa 1 .. N-1]
       │ (Setuju)
       ▼
[Pemeriksa Terakhir] ──(Setuju)──► [Terbitkan Nomor & Tanggal Resmi]
                                          │
                                          ▼
                                 [Status: menunggu_ttd]
                                 (Bisa dicetak fisik)
                                          │
                  ┌───────────────────────┴───────────────────────┐
                  ▼ (Minta Revisi)                                ▼ (Setuju / TTD Basah)
        [Status: revisi_konseptor]                        [Status: selesai]
    (Nomor & Tanggal TETAP MELEKAT)                       (Arsip Final Aktif)
                  │
                  ▼ (Konseptor submit ulang)
        [Pemeriksa / Penandatangan]
```

### 3.2 Rincian Tahapan Alur

#### Tahap 1: Persetujuan Pemeriksa Terakhir (Trigger Point)
1. Ketika pemeriksa terakhir dalam rantai verifikasi melakukan aksi **"Setujui"**:
   * Sistem mendeteksi bahwa dokumen adalah **Surat Keluar Eksternal (Non-QR)**.
   * Sistem secara atomik memanggil service penomoran untuk mereservasi `nomor_surat` resmi berikutnya dari buku agenda eksternal yang aktif.
   * Sistem mengunci `tanggal_surat` menggunakan tanggal hari tersebut (`current_date`).
   * Status dokumen berubah menjadi: **`menunggu_ttd`** (sesuai kesepakatan, terminologi `menunggu_ttd_asli` tidak digunakan).
2. Dokumen langsung menyimpan `nomor_surat`, `tanggal_surat`, dan `status = 'menunggu_ttd'` ke dalam database.

#### Tahap 2: Akses & Cetak Fisik Dokumen
1. Setelah berstatus `menunggu_ttd`, tombol/fitur **Cetak Dokumen** aktif dan dapat diakses.
2. Pihak yang memiliki wewenang cetak:
   * Semua user yang terlibat dalam alur dokumen (Konseptor, Pemeriksa, Penandatangan).
   * Sekretaris unit kerja / Sekretaris pimpinan terkait.
   * Superadmin.
3. Dokumen fisik yang dicetak menampilkan nomor surat dan tanggal surat resmi secara sempurna sesuai template dokumen eksisting tanpa perubahan layout.

#### Tahap 3: Penanganan Revisi oleh Penandatangan (Anti-Gap Numbering)
1. Jika Penandatangan memeriksa fisik/digital dan meminta perbaikan materi:
   * Penandatangan memilih aksi **"Revisi"** beserta catatan revisi.
   * Status dokumen berubah menjadi: **`revisi_konseptor`**.
2. **Aturan Integritas Nomor:**
   * **`nomor_surat` dan `tanggal_surat` TIDAK BOLEH DIHAPUS / DI-RESET**.
   * Nomor tetap terikat pada ID surat tersebut. Hal ini mencegah terjadinya nomor loncat/bolong (*sequence gap*) pada buku agenda keluar perusahaan.
   * Konseptor memperbaiki konten surat sesuai arahan dan mengajukan kembali tanpa mengubah nomor yang sudah terbit.

#### Tahap 4: Finalisasi Dokumen
1. Setelah dokumen fisik ditandatangani dan/atau Penandatangan menyetujui finalisasi pada sistem:
   * Status dokumen bertransisi menjadi: **`selesai`**.
   * Dokumen masuk ke dalam buku arsip surat keluar eksternal aktif.

---

## 4. MATRIKS HAK AKSES & PERAN (AUTHORIZATION MATRIX)

| Peran (Role) | Kondisi | Lihat Detail | Cetak Fisik | Ubah/Edit Draft | Setujui / Revisi |
| :--- | :--- | :---: | :---: | :---: | :---: |
| **Konseptor** | Pembuat surat | Ya | Ya | Ya (hanya saat draft / revisi) | Submit / Resubmit |
| **Pemeriksa (1..N)** | Ditunjuk dalam alur | Ya | Ya | Tidak | Setuju / Revisi |
| **Penandatangan** | Pejabat berwenang | Ya | Ya | Tidak | Setuju / Revisi |
| **Sekretaris** | Bukan pembuat (Read-Only) | **Ya** | **Ya** | **TIDAK** | **TIDAK** |
| **Sekretaris** | Bertindak sbg Konseptor | Ya | Ya | Ya (draft/revisi) | Submit / Resubmit |
| **Superadmin** | Administrasi sistem | Ya | Ya | Tidak | Monitoring |

> **Prinsip Khusus Sekretaris:**
> Jika Sekretaris bukan merupakan konseptor pembuat dokumen, antarmuka Sekretaris murni bersifat **Read-Only** (hanya hak pantau dan tombol cetak fisik untuk kebutuhan pengajuan berkas ke meja pimpinan). Tidak ada tombol aksi yang dapat mengubah alur dokumen.

---

## 5. INTEGRITAS DATA & ATURAN BISNIS (BUSINESS RULES)

1. **BR-EXT-01 (Scope Isolation):**
   * Pemeriksaan kondisi tipe surat wajib dilakukan sebelum pemanggilan penomoran awal:
     `IF (surat.is_eksternal == true AND surat.is_qr == false AND is_last_reviewer == true)`
   * Surat internal (Memo, Nota Dinas) **dilarang keras** memicu reservasi nomor di level pemeriksa.
2. **BR-EXT-02 (Atomic Reservation):**
   * Pengambilan nomor wajib menggunakan transaksi database berkunci (*database lock*) agar nomor urut tidak terduplikasi saat beberapa pemeriksa menyetujui surat berbeda secara bersamaan.
3. **BR-EXT-03 (Immutability of Issued Number):**
   * Sekali nomor surat keluar eksternal diterbitkan pada status `menunggu_ttd`, field `nomor_surat` dan `tanggal_surat` bersifat *immutable* terhadap aksi revisi konseptor.
4. **BR-EXT-04 (Status Consistency):**
   * Kode status database yang digunakan adalah `menunggu_ttd` (nilai konstanta `SuratKeluar::STATUS_MENUNGGU_TTD`).
5. **BR-EXT-05 (Zero Layout Deviation):**
   * Template `cetak_surat.blade.php` tidak mengalami penambahan atribut baru seperti nama instansi tambahan, NIK, atau gelar yang tidak ada di template aslinya.

---

## 6. RENCANA UAT & VERIFIKASI (ACCEPTANCE CRITERIA)

| No | Kasus Uji | Skenario | Hasil yang Diharapkan |
| :---: | :--- | :--- | :--- |
| **TC-01** | Persetujuan Pemeriksa Terakhir | Pemeriksa terakhir klik "Setujui" pada surat eksternal non-QR. | Status berubah menjadi `menunggu_ttd`. Nomor surat dan tanggal terisi otomatis. |
| **TC-02** | Verifikasi Surat Internal | Pemeriksa terakhir klik "Setujui" pada Memo / Surat Internal. | Nomor surat **BELUM** terbit. Alur tetap normal menunggu penandatangan. |
| **TC-03** | Cetak Fisik Status `menunggu_ttd` | User / Sekretaris membuka menu cetak saat status `menunggu_ttd`. | PDF berhasil diunduh/dicetak dengan nomor dan tanggal tercantum rapi. |
| **TC-04** | Hak Akses Sekretaris | Sekretaris (bukan pembuat) membuka surat eksternal `menunggu_ttd`. | Tampil detail dan tombol cetak. Tombol persetujuan/edit tidak ada (Read-Only). |
| **TC-05** | Penandatangan Minta Revisi | Penandatangan klik "Revisi" pada surat yang sudah bernomor. | Status menjadi `revisi_konseptor`. Nomor surat dan tanggal **TIDAK HILANG / TIDAK BERUBAH**. |
| **TC-06** | Pengajuan Ulang Pasca Revisi | Konseptor memperbaiki isi surat dan mengajukan ulang ke alur. | Surat tetap membawa nomor yang sama sampai akhirnya disetujui (`selesai`). |

---

## 7. PERSETUJUAN & PENGESAHAN

Dokumen ini disusun atas dasar diskusi dan kesepakatan bersama pada tanggal **29 Oktober 2026** dan menjadi acuan utama (*single source of truth*) dalam implementasi teknis pada sistem SIPADI.
