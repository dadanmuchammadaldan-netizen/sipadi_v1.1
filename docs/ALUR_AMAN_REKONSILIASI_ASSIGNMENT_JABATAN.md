# Panduan & Alur Aman Rekonsiliasi Riwayat Assignment Jabatan & Restrukturisasi

Dokumen ini mendokumentasikan metodologi baku dan aman dalam menelusuri, memvalidasi, serta merekonsiliasi data **Assignment Jabatan & Riwayat Pejabat (Definitif/Plh/Plt)** antara database production lama dengan database Staging (**Port 3308**) tanpa merusak database dan tanpa menebak data.

---

## 1. Latar Belakang Masalah (Akar Penyebab)

1. **Restrukturisasi Organisasi (28 Agustus 2026)**:
   - Berdasarkan SK Direksi No: `1/KEP/SHS.01/28/VIII/2026`, divisi lama **Corporate Secretary & Risk Management** dipecah menjadi:
     - **Divisi Corporate Secretary** (dipimpin Agus Suharjono)
     - **Divisi Governance, Risk & Compliance / GRC** (dipimpin Nur Aini)
2. **Hilangnya Entitas Jabatan Historis di Backup**:
   - Di file backup production lama, jabatan induk `Corporate Secretary & Risk Management` sempat terhapus/berganti nama menjadi `Corporate Secretary` saja (ID 18).
   - Akibatnya, riwayat penugasan sebelum 28 Agustus 2026 kehilangan referensi ID jabatan aslinya dan tergeser secara salah ke baris terakhir (`ID 1324 - Staff Government Market`).
   - Contoh kasus:
     - **Yuris Satria Herlambang**: Pernah menjadi Plh. Corporate Secretary & Risk Management (3–13 Juli 2026), namun di UI tampil sebagai *Staff Government Market*.
     - **Nur Aini**: Pimpinan definitif Corporate Secretary & Risk Management (s/d 13 Juli 2026), namun di UI tampil sebagai *Staff Government Market*.
     - **Agus Suharjono**: Pimpinan definitif Corporate Secretary & Risk Management (13 Juli – 28 Agustus 2026), sempat tergeser ke *Staff Government Market*.

---

## 2. Diagram Alur Investigasi & Penataan Aman

```mermaid
flowchart TD
    A["Terdeteksi Anomali di UI (misal: Plh salah jabatan)"] --> B["1. Investigasi Offline Murni (Zero Database Impact)"]
    B --> C["Stream File Backup *.sql (Read-Only)"]
    C --> D["Ekstrak Teks Isi Memo / SK Fisik Terkait"]
    
    D --> E["2. Validasi Dokumen Hukum (Ground Truth)"]
    E --> F["SK Direksi No. 1/KEP/SHS.01/28/VIII/2026"]
    
    F --> G["3. Diskusi & Konfirmasi Kronologi Sejarah"]
    G --> H{"Alur Disetujui?"}
    
    H -- Tidak --> G
    H -- Ya --> I["4. Daftarkan Jabatan Historis (Status: tidak_aktif)"]
    
    I --> J["5. Koreksi Riwayat Transisi & Penugasan"]
    J --> K["Set Mulai, Selesai, dan Nomor SK Resmi"]
    K --> L["6. Verifikasi Integritas di UI SIPADI"]
```

---

## 3. Tahapan Metodologi Aman (Step-by-Step)

### Langkah 1: Investigasi Offline (Membaca Tanpa Menyentuh Database)
- **Jangan jalankan query UPDATE sembarangan sebelum tahu duduk perkara aslinya**.
- Baca file dump SQL secara offline menggunakan script stream PHP:
  - Cari klausa `INSERT INTO tb_jabatan` untuk memetakan nama jabatan yang pernah ada.
  - Cari klausa `INSERT INTO tb_memo` untuk membaca isi surat penunjukan resmi (contoh: Memo ID `1088` tanggal 3 Juli 2026 yang memuat dasar penunjukan Plh Yuris).
- **Port 3306 & Port 3308 tidak disentuh sama sekali** pada tahap ini.

### Langkah 2: Pengecekan Terhadap SK Fisik (*Ground Truth*)
Gunakan dokumen resmi dari manajemen/direksi sebagai acuan mutlak. Dalam kasus ini:
- **SK Direksi PT Sang Hyang Seri (Persero)** No: `1/KEP/SHS.01/28/VIII/2026` tanggal **28 Agustus 2026** tentang *Alih Tugas dan Pengangkatan Jabatan Pegawai*.
- Lampiran SK ini memuat tabel 32 pejabat dengan format:
  `[Nama Pejabat] | [Tugas/Jabatan Lama] | [Tugas/Jabatan Baru]`.

### Langkah 3: Menghidupkan Kembali Jabatan Historis (Arsip)
Jika nama jabatan lama tidak ada di sistem karena restrukturisasi:
- **JANGAN menimpa jabatan aktif yang baru!**
- **Buat baris baru di `tb_jabatan` khusus untuk arsip sejarah**:
  ```sql
  INSERT INTO tb_jabatan (
      nama_jabatan, alias_jabatan, status_id, direktorat_id, lvjabatan_id, urutan, created_at, updated_at
  ) VALUES (
      'Corporate Secretary & Risk Management', 'CS & RM', 2, 13, 4, 0, NOW(), NOW()
  );
  -- status_id = 2 (tidak_aktif / arsip historis)
  -- lvjabatan_id = 4 (Setara Kepala Divisi / Corporate Secretary)
  ```
  *(Catatan: Jabatan ini berstatus `tidak_aktif` agar tidak muncul di pilihan dropdown surat dinas baru hari ini, namun valid untuk arsip riwayat masa lalu).*

### Langkah 4: Rekonsiliasi Riwayat Assignment Jabatan
Hubungkan karyawan ke jabatan historis tersebut sesuai periode tanggal SK:

#### A. Kasus Yuris Satria Herlambang (Karyawan ID: 34)
```sql
UPDATE tb_jabatan_assignment 
SET 
    jabatan_id = 1325, -- Corporate Secretary & Risk Management
    assignment_type_id = 2, -- PLH
    mulai_at = '2026-07-03 00:00:00',
    selesai_at = '2026-07-13 23:59:59',
    nomor_sk = '002/SKL/SDM.100/SHS.02/01/VII/2026',
    status = 'tidak_aktif',
    is_primary = 0
WHERE id = 853;
```

#### B. Kasus Nur Aini, SH (Karyawan ID: 32)
```sql
-- 1. Jabatan Lama s/d 13 Juli 2026
UPDATE tb_jabatan_assignment 
SET 
    jabatan_id = 1325, -- Corporate Secretary & Risk Management
    assignment_type_id = 1, -- Definitif
    mulai_at = '2026-01-01 00:00:00',
    selesai_at = '2026-07-13 07:07:00',
    status = 'tidak_aktif',
    is_primary = 0
WHERE id = 17;

-- 2. Jabatan Transisi (13 Juli - 28 Agustus 2026)
UPDATE tb_jabatan_assignment 
SET 
    selesai_at = '2026-08-28 23:59:59',
    status = 'tidak_aktif',
    is_primary = 0
WHERE id = 856; -- VP HR & GA

-- 3. Jabatan Baru per SK 28 Agustus 2026
UPDATE tb_jabatan_assignment 
SET 
    mulai_at = '2026-08-28 00:00:00',
    nomor_sk = '1/KEP/SHS.01/28/VIII/2026',
    status = 'aktif',
    is_primary = 1
WHERE id = 858; -- VP GRC
```

#### C. Kasus Agus Suharjono, S.E, Msi. (Karyawan ID: 60)
```sql
-- 1. Penugasan Transisi pasca-Plh Yuris (13 Juli - 28 Agustus 2026)
UPDATE tb_jabatan_assignment 
SET 
    jabatan_id = 1325, -- Corporate Secretary & Risk Management
    assignment_type_id = 1, -- Definitif
    mulai_at = '2026-07-13 00:00:00',
    selesai_at = '2026-08-28 23:59:59',
    status = 'tidak_aktif',
    is_primary = 0
WHERE id = 860;

-- 2. Penugasan Baru per SK 28 Agustus 2026
UPDATE tb_jabatan_assignment 
SET 
    jabatan_id = 18, -- Corporate Secretary
    mulai_at = '2026-08-28 00:00:00',
    nomor_sk = '1/KEP/SHS.01/28/VIII/2026',
    status = 'aktif',
    is_primary = 1
WHERE id = 859;
```

---

## 4. Rekap Pejabat Struktural Sesuai SK 28 Agustus 2026

Seluruh 30 pejabat struktural yang diangkat per **28 Agustus 2026** telah dikunci dengan atribut:
- **`mulai_at`**: `2026-08-28 00:00:00`
- **`nomor_sk`**: `1/KEP/SHS.01/28/VIII/2026`
- **`status`**: `aktif` & `is_primary = 1`

Daftar Pejabat Kunci:
1. **Agus Suharjono, S.E, Msi.** &rarr; `Corporate Secretary` (ID 18)
2. **Nur Aini, SH** &rarr; `Vice President Governance, Risk & Compliance` (ID 1310)
3. **Fani Dwi Sepnita, S.Psi, S.Pd** &rarr; `Vice President Human Resources & General Affair` (ID 60)
4. **Isma Rezza Indrata, S.E.** &rarr; `Vice President Asset & IT merangkap Ketua Tim Task Force...` (ID 1058)
5. **Yuris Satria Herlambang, SH** &rarr; `AVP Legal pada Divisi Corporate Secretary` (ID 1311)
6. **Anna Maria Siti Affiah, S.E.** &rarr; `AVP Risk Management pada Divisi GRC` (ID 1020)
7. **Selly Rizkia, S.Ikom** &rarr; `AVP Corporate Communication & Govt Relation` (ID 1014)
8. **Linda Yostiana, A.Md** &rarr; `AVP Tanggung Jawab Sosial & Lingkungan` (ID 20)
9. **Saka Aditya, S.Hut, MM.** &rarr; `AVP Human Resources Strategy & Development` (ID 1049)
10. **Lusi Yanuke Astarini, SP, MMA** &rarr; `AVP General Affair & Non-Trade Procurement` (ID 63)
11. **Sartono, SP, M.S.E** &rarr; `AVP Governance & Business Process Improvement` (ID 933)
12. **Rangga Granadia, S.E.** &rarr; `AVP Credit Controller` (ID 1318)
*(beserta seluruh Supervisor dan Staff struktural terkait).*

---

## 5. Ringkasan Keamanan & Prinsip Kerja
- **Port 3306**: Database local utama **100% aman dan tidak pernah disentuh**.
- **Port 3308**: Database staging **TIDAK ADA drop table**, data transaksi dan master assignment utuh serta terverifikasi secara hukum.
