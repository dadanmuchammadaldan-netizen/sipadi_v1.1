# Standar Operasional Prosedur (SOP) & Alur Aman Rekonsiliasi Dokumen Transaksi ke Pondasi Assignment & Snapshot Jabatan

Dokumen ini menjelaskan alur baku, metodologi, dan formula keamanan dalam menyelaraskan seluruh dokumen transaksi (**Memorandum, Surat Masuk, Surat Keluar, Surat Tugas, dan Arsip**) agar **terikat secara sah pada pondasi assignment jabatan historis** tanpa merusak data custom, tanpa menimpa naskah asli, dan tanpa pernah memunculkan jabatan dummy non-aktif.

---

## 1. Tiga Pilar Kebijakan Keamanan Dokumen

1. **Prinsip "Custom Tetap Custom"**:
   - Kolom-kolom teks bebas seperti `kepada_custom` pada memo, tujuan surat manual, atau naskah ad-hoc **TIDAK BOLEH ditimpa atau dipaksa** menjadi relasi ID master jabatan. Teks custom harus dipertahankan 100% apa adanya (*as-is*).
2. **Prinsip Pencegahan Jabatan Dummy Non-Aktif**:
   - Di master database terdapat entitas dummy `jabatan_id = 909` (bernama `"Non aktif"`).
   - **Aturan Mutlak**: Seluruh query pencocokan assignment pada dokumen transaksi **DI-BLACKLIST secara mutlak** dari `jabatan_id = 909` dan nama jabatan yang memuat kata `"Non aktif"`. Dokumen naskah dinas tidak boleh bertandatangan atau diperiksa oleh jabatan "Non aktif".
3. **Prinsip Pencocokan Tanggal Terbit Dokumen (*Temporal Matching*)**:
   - Penugasan pejabat (`pembuat_assignment_id`, `pemeriksa_assignment_id`, `penandatangan_assignment_id`) **WAJIB** mencocokkan tanggal terbit dokumen (`tanggal_memo` / `tanggal_surat`) dengan masa berlaku SK penugasan (`mulai_at` s/d `selesai_at`).
   - Dokumen masa lalu tidak boleh dipaksa memanggil penugasan aktif hari ini.

---

## 2. Diagram Alur Rekonsiliasi Dokumen

```mermaid
flowchart TD
    A["Dokumen Transaksi (tb_memo / tb_surat_masuk / tb_surat_keluar)"] --> B{"Apakah Berformat Custom?"}
    
    B -- Ya (kepada_custom IS NOT NULL) --> C["Pertahankan Nilai Custom Apa Adanya"]
    B -- Tidak / Berelasi Karyawan --> D["Evaluasi Tanggal Dokumen vs Masa SK Assignment"]
    
    D --> E["Filter Keamanan Anti Non-Aktif"]
    E --> F["Syarat: jabatan_id != 909 AND nama_jabatan NOT LIKE '%Non aktif%'"]
    
    F --> G["Tautkan ke Assignment ID yang Sah pada Masa Itu"]
    G --> H{"Apakah Tabel Mendukung Snapshot?"}
    
    H -- Ya (tb_surat_masuk, tb_arsip_sipadi) --> I["Bekukan Snapshot Teks: nama_snapshot & jabatan_snapshot"]
    H -- Tidak (tb_memo, tb_surat_keluar) --> J["Tautkan ke *_assignment_id yang Terikat Histori Sah"]
    
    I --> K["Dokumen Otentik & Kebal Restrukturisasi Masa Depan"]
    J --> K
```

---

## 3. Matriks Aturan Penyelarasan Transisi (Studi Kasus 2026)

Berdasarkan SK Direksi No: `1/KEP/SHS.01/28/VIII/2026` dan SK Plh:

| Aktor Pejabat | Tanggal Terbit Dokumen | Assignment yang WAJIB Ditunjuk | Nama Jabatan yang Tampil di Dokumen |
|---|---|---|---|
| **Yuris Satria Herlambang** | 03 Juli 2026 – 13 Juli 2026 | **Assignment ID 853** (Plh) | `Plh. Corporate Secretary & Risk Management` |
| **Yuris Satria Herlambang** | Selain tanggal Plh di atas | **Assignment ID 19** (Definitif) | `AVP Legal pada Divisi Corporate Secretary` |
| **Agus Suharjono** | 13 Juli 2026 – 28 Agustus 2026 | **Assignment ID 860** (Definitif Lama) | `Corporate Secretary & Risk Management` |
| **Agus Suharjono** | 28 Agustus 2026 – Sekarang | **Assignment ID 859** (Definitif Baru) | `Corporate Secretary` |
| **Nur Aini** | s/d 13 Juli 2026 | **Assignment ID 17** (Definitif) | `Corporate Secretary & Risk Management` |
| **Nur Aini** | 13 Juli 2026 – 28 Agustus 2026 | **Assignment ID 856** (Definitif) | `Vice President Human Resources & General Affair` |
| **Nur Aini** | 28 Agustus 2026 – Sekarang | **Assignment ID 858** (Definitif Baru) | `Vice President Governance, Risk & Compliance` |
| **Fani Dwi Sepnita** | 13 Juli 2026 – 28 Agustus 2026 | **Assignment ID 854** (Plh) | `Plh. Vice President Human Resources & General Affair` |
| **Fani Dwi Sepnita** | 28 Agustus 2026 – Sekarang | **Assignment ID 857** (Definitif Baru) | `Vice President Human Resources & General Affair` |

---

## 4. Formula Query SQL Rekonsiliasi Dokumen Aman

### A. Penyelarasan Penandatangan Memorandum (`tb_memo`)
```sql
-- 1. Penyelarasan Temporal Berbasis Masa Berlaku Assignment yang Sah (Bukan Non-Aktif)
UPDATE tb_memo m
JOIN tb_jabatan_assignment a 
  ON a.karyawan_id = m.penandatangan_id
 AND a.jabatan_id != 909 -- Anti Non-Aktif
 AND m.tanggal_memo >= a.mulai_at
 AND (a.selesai_at IS NULL OR m.tanggal_memo <= a.selesai_at)
SET m.penandatangan_assignment_id = a.id
WHERE m.penandatangan_id IS NOT NULL;

-- 2. Penyelarasan Pemeriksa Memorandum
UPDATE tb_memo m
JOIN tb_jabatan_assignment a 
  ON a.karyawan_id = m.pemeriksa_id
 AND a.jabatan_id != 909
 AND m.tanggal_memo >= a.mulai_at
 AND (a.selesai_at IS NULL OR m.tanggal_memo <= a.selesai_at)
SET m.pemeriksa_assignment_id = a.id
WHERE m.pemeriksa_id IS NOT NULL;

-- 3. Penyelarasan Pembuat Memorandum
UPDATE tb_memo m
JOIN tb_jabatan_assignment a 
  ON a.karyawan_id = m.pembuat_id
 AND a.jabatan_id != 909
 AND m.tanggal_memo >= a.mulai_at
 AND (a.selesai_at IS NULL OR m.tanggal_memo <= a.selesai_at)
SET m.pembuat_assignment_id = a.id
WHERE m.pembuat_id IS NOT NULL;
```

### B. Penyelarasan Snapshot pada Surat Masuk (`tb_surat_masuk`)
```sql
-- Membekukan Snapshot Nama & Jabatan Penginput
UPDATE tb_surat_masuk sm
JOIN tb_jabatan_assignment a ON a.id = sm.diinput_assignment_id
JOIN tb_karyawan k ON k.id_karyawan = a.karyawan_id
JOIN tb_jabatan j ON j.id_jabatan = a.jabatan_id
SET 
    sm.diinput_nama_snapshot = k.nama_karyawan,
    sm.diinput_jabatan_snapshot = j.nama_jabatan
WHERE sm.diinput_assignment_id IS NOT NULL 
  AND (sm.diinput_nama_snapshot IS NULL OR sm.diinput_jabatan_snapshot IS NULL);
```

### C. Penyelarasan Snapshot pada Arsip SIPADI (`tb_arsip_sipadi`)
```sql
UPDATE tb_arsip_sipadi ars
JOIN tb_karyawan k ON k.id_karyawan = ars.penandatangan_id_snapshot
JOIN tb_jabatan_assignment a 
  ON a.karyawan_id = k.id_karyawan 
 AND a.jabatan_id != 909
 AND ars.created_at >= a.mulai_at
 AND (a.selesai_at IS NULL OR ars.created_at <= a.selesai_at)
JOIN tb_jabatan j ON j.id_jabatan = a.jabatan_id
SET ars.jabatan_penandatangan_snapshot = j.nama_jabatan
WHERE ars.jabatan_penandatangan_snapshot IS NULL 
   OR ars.jabatan_penandatangan_snapshot = 'Non aktif';
```

---

## 5. Checklist Validasi UAT Setelah Rekonsiliasi

Jalankan query pengujian berikut untuk menjamin integritas data 100%:

```sql
-- 1. Pastikan TIDAK ADA dokumen yang terhubung ke jabatan Non-Aktif (ID 909)
SELECT COUNT(*) AS total_anomali_nonaktif
FROM tb_memo m
JOIN tb_jabatan_assignment a ON a.id = m.penandatangan_assignment_id
WHERE a.jabatan_id = 909;
-- Target: 0 baris

-- 2. Pastikan Memo Agus Suharjono era 13 Juli - 28 Agustus memanggil Corporate Secretary & Risk Management
SELECT m.id_memo, m.nomor_memo, m.tanggal_memo, j.nama_jabatan
FROM tb_memo m
JOIN tb_jabatan_assignment a ON a.id = m.penandatangan_assignment_id
JOIN tb_jabatan j ON j.id_jabatan = a.jabatan_id
WHERE m.penandatangan_id = 60 
  AND m.tanggal_memo BETWEEN '2026-07-13' AND '2026-08-27'
LIMIT 5;
-- Target: 'Corporate Secretary & Risk Management'

-- 3. Pastikan Memo Nur Aini era 13 Juli - 28 Agustus memanggil VP Human Resources & General Affair
SELECT m.id_memo, m.nomor_memo, m.tanggal_memo, j.nama_jabatan
FROM tb_memo m
JOIN tb_jabatan_assignment a ON a.id = m.penandatangan_assignment_id
JOIN tb_jabatan j ON j.id_jabatan = a.jabatan_id
WHERE m.penandatangan_id = 32 
  AND m.tanggal_memo BETWEEN '2026-07-13' AND '2026-08-27'
LIMIT 5;
-- Target: 'Vice President Human Resources & General Affair'
```
