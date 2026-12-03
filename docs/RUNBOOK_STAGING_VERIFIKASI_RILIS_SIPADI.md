# Runbook Staging SIPADI: Verifikasi 4 Skenario Rilis

Disusun 24 November 2026 · paket `SIPADI_Claude_20261124_2` (commit `a900354`) · untuk server staging dengan DB salinan

---

## 0. Aturan Keselamatan

- Jalankan hanya di **staging dengan DB salinan**. Jangan di produksi.
- Tanpa `php artisan migrate`, `migrate:fresh`, `db:seed`, atau `db:wipe`.
- Semua kueri SQL di dokumen ini hanya `SELECT`. Perubahan data dilakukan lewat aplikasi (UI), bukan SQL langsung.
- Catat jam mulai tiap skenario. Nilai itu dipakai sebagai `<waktu_mulai>` pada kueri event.
- Simpan bukti (tangkapan layar pesan dan hasil kueri) di Lembar Bukti pada bagian 6.

---

## 1. Persiapan (Sekali di Awal)

- [ ] Paket sudah ter-deploy di staging, lalu jalankan `php artisan optimize:clear`.
- [ ] `php artisan schedule:list` menampilkan `assignments:end-expired` (tiap 5 menit). Cron `schedule:run` aktif, atau perintahnya dijalankan manual saat skenario 2.
- [ ] Akun dan data uji sudah siap (tabel di bawah).

| Kode | Peran Uji | Dipakai di |
| :--- | :--- | :--- |
| **SA** | Akun Superadmin | Semua |
| **X** | Pejabat definitif **tunggal** pada jabatan J1 (tidak ada PLH di J1), punya paraf Surat Keluar pending | Skenario 1 |
| **Y** | Karyawan yang akan ditunjuk sebagai pengganti X di J1 | Skenario 1 |
| **D** | Pejabat definitif jabatan J2 | Skenario 2 |
| **P** | Punya definitif sendiri (jabatan J3) **dan** PLH di J2 (assignment PLH sudah lewat `selesai_at`), punya paraf pending atas nama PLH | Skenario 2 |
| **T1, T2** | Dua penandatangan Surat Tugas berbeda, masing-masing punya Surat Tugas berstatus menunggu TTD dengan tanggal surat sama | Skenario 3 |
| **M** | Pengguna rangkap jabatan: assignment A (definitif) dan B (aktif), dokumen pending ditujukan ke A | Skenario 4 |

Untuk mencari jabatan yang dipegang satu orang aktif:

```sql
SELECT jabatan_id, COUNT(*) AS aktif
FROM tb_jabatan_assignment
WHERE status = 'aktif'
GROUP BY jabatan_id
HAVING COUNT(*) = 1
LIMIT 20;
```

### Kueri Baku (Dipakai Berulang)

**Q-A: Keadaan Karyawan dan Assignment**
```sql
SELECT id_karyawan, nama_karyawan, status_id, current_assignment_id,
       jabatan_id, direktorat_id, lvjabatan_id
FROM tb_karyawan
WHERE id_karyawan IN (<id_karyawan_uji>);

SELECT id, karyawan_id, jabatan_id, status, assignment_type_id,
       mulai_at, selesai_at, replaced_assignment_id
FROM tb_jabatan_assignment
WHERE karyawan_id IN (<id_karyawan_uji>) OR jabatan_id IN (<id_jabatan_uji>)
ORDER BY jabatan_id, id;
```

**Q-B: Event Siklus Assignment Sejak Jam Mulai**
```sql
SELECT id, event_type, result, source_assignment_id, target_assignment_id,
       occurred_at, payload
FROM tb_assignment_lifecycle_events
WHERE occurred_at >= '<waktu_mulai>'
ORDER BY id;
```

**Q-C: Pekerjaan Terbuka atas Nama Sebuah Assignment**
```sql
-- Paraf Surat Keluar
SELECT id, surat_keluar_id, karyawan_id, assignment_id, urutan, status_pemeriksa
FROM tb_surat_keluar_pemeriksa
WHERE assignment_id = <id_assignment> AND status_pemeriksa = 'pending';

-- Paraf Surat Tugas
SELECT id, surat_tugas_id, karyawan_id, assignment_id, urutan, status_pemeriksa
FROM tb_surat_tugas_pemeriksa
WHERE assignment_id = <id_assignment> AND status_pemeriksa = 'pending';

-- Persetujuan Memorandum
SELECT id, memo_id, karyawan_id, assignment_id, role, status
FROM tb_memo_approval
WHERE assignment_id = <id_assignment>;

-- TTE Surat Keluar yang belum final
SELECT id_surat_keluar, status_surat, penandatangan_id, penandatangan_assignment_id
FROM tb_surat_keluar
WHERE penandatangan_assignment_id = <id_assignment>
  AND status_surat NOT IN ('selesai', 'batal', 'dibatalkan');
```

---

## 2. Skenario 1: Pejabat Definitif Tunggal Dinonaktifkan

**Tujuan:** Membuktikan sistem memberi peringatan saat tidak ada pengganti, lalu memindahkan pekerjaan otomatis begitu pengganti ditunjuk.

**Langkah:**
1. Catat jam mulai. Jalankan Q-A untuk X, lalu Q-C untuk assignment X (misal `AX`). Simpan hasilnya sebagai kondisi awal.
2. Login sebagai SA, buka menu Karyawan, nonaktifkan X.
3. Amati pesan di layar.
4. Jalankan Q-A: assignment `AX` harus `tidak_aktif` dengan `selesai_at` terisi, X `status_id = 2` dan `current_assignment_id` kosong.
5. Jalankan Q-B: harus ada event `ASSIGNMENT_ENDED` dengan `source_assignment_id = AX`.
6. Jalankan Q-C untuk `AX`: paraf masih tercatat atas `AX` (belum pindah, karena belum ada pengganti).
7. Sebagai SA, tunjuk Y sebagai pemegang definitif J1 (catat id assignment baru, misal `AY`).
8. Jalankan Q-B dan Q-C untuk `AY`.
9. Login sebagai Y, buka Kotak Proses, lakukan paraf pada surat tersebut.

**Hasil yang Diharapkan:**

| Titik Cek | Diharapkan |
| :--- | :--- |
| **Langkah 3** | Pesan sukses **dan** peringatan kuning: *"Perhatian: Ada pekerjaan terbuka yang belum bisa dialihkan otomatis karena jabatan terdahulu belum memiliki pemegang aktif pengganti."* |
| **Langkah 5** | `result = 'unresolved'` (bukan `resolved`) |
| **Langkah 8 (Q-B)** | Event lama berubah menjadi `resolved_catchup`, dan ada event `AUTOMATIC_WORK_REASSIGNED` dengan `result = 'transferred'` |
| **Langkah 8 (Q-C)** | Paraf kini `assignment_id = AY` dan `karyawan_id = Y` |
| **Langkah 9** | Y dapat memaraf. X tidak dapat login |

> [!CAUTION]
> **HENTIKAN RILIS JIKA**: Event langkah 5 bernilai `resolved` padahal tidak ada pengganti, tidak ada peringatan di langkah 3, atau paraf tidak pindah setelah Y ditunjuk.

---

## 3. Skenario 2: PLH Berjangka Kedaluwarsa

**Tujuan:** Membuktikan pengakhiran otomatis memindahkan pekerjaan ke definitif dan mengembalikan profil karyawan.

**Langkah:**
1. Pastikan assignment PLH milik P (misal `AP`) sudah lewat `selesai_at` dan masih berstatus `aktif`. Bila UI tidak mengizinkan tanggal lampau, buat dengan `selesai_at` beberapa menit ke depan lalu tunggu.
2. Catat jam mulai. Jalankan Q-A (P, D, jabatan J2 dan J3) dan Q-C untuk `AP`.
3. Jalankan di server: `php artisan assignments:end-expired` (atau tunggu scheduler maksimal 5 menit).
4. Jalankan Q-A, Q-B, dan Q-C untuk assignment D (misal `AD`).
5. Login sebagai D, lakukan paraf pada surat milik PLH tadi.
6. Login sebagai P, coba memaraf surat yang sama dan coba TTE Surat Tugas yang ditujukan ke `AP`.

**Hasil yang Diharapkan:**

| Titik Cek | Diharapkan |
| :--- | :--- |
| **Langkah 3** | Keluaran terminal: *"Berhasil mengakhiri 1 penugasan jabatan yang telah kedaluwarsa."* |
| **Langkah 4 (Q-A)** | `AP` `tidak_aktif`. P: `current_assignment_id` = assignment definitif P, `jabatan_id = J3`, `direktorat_id` dan `lvjabatan_id` ikut kembali |
| **Langkah 4 (Q-B)** | `ASSIGNMENT_ENDED` `result = 'resolved'`, target = `AD`, plus event `AUTOMATIC_WORK_REASSIGNED` `transferred` untuk tiap pekerjaan |
| **Langkah 4 (Q-C)** | Pekerjaan kini atas `AD` dan karyawan D |
| **Langkah 5** | D dapat memaraf |
| **Langkah 6** | P **ditolak** (403 atau pesan ditujukan untuk penugasan lain), dan P bekerja sebagai definitifnya |

> [!CAUTION]
> **HENTIKAN RILIS JIKA**: `result = 'resolved'` tetapi tidak ada event `AUTOMATIC_WORK_REASSIGNED` padahal ada pekerjaan, hasil `reassignment_blocked` (lihat `preview_reason` di kolom `payload`), `jabatan_id` P tidak kembali, atau P masih bisa memaraf atau TTE.

---

## 4. Skenario 3: TTE Surat Tugas Bersamaan

**Tujuan:** Membuktikan tidak ada nomor ganda dan kunci penomoran dilepas.

**Langkah:**
1. Siapkan dua Surat Tugas (S1, S2) berstatus menunggu TTD, tanggal surat sama, penandatangan T1 dan T2 di dua perangkat atau browser.
2. Catat jam mulai. Jalankan kueri nomor terakhir:
   ```sql
   SELECT id_surat_tugas, nomor_surat, tanggal_surat, status_surat
   FROM tb_surat_tugas
   WHERE tanggal_surat = '<tanggal>' AND nomor_surat IS NOT NULL AND nomor_surat <> 'DRAFT'
   ORDER BY id_surat_tugas;
   ```
3. T1 dan T2 menekan Finalisasi **bersamaan** (hitung mundur 3-2-1). Ulangi minimal 3 kali dengan pasangan Surat Tugas berbeda.
4. Setelah tiap percobaan jalankan:
   ```sql
   -- Harus kosong (tidak ada nomor ganda)
   SELECT nomor_surat, COUNT(*) AS jumlah
   FROM tb_surat_tugas
   WHERE nomor_surat IS NOT NULL AND nomor_surat <> 'DRAFT'
   GROUP BY nomor_surat
   HAVING COUNT(*) > 1;

   -- Harus NULL (kunci sudah dilepas)
   SELECT IS_USED_LOCK('sipadi:nomor:surat-tugas:<tanggal>') AS pemegang_kunci;
   ```

**Hasil yang Diharapkan:**
- Kedua surat berstatus `selesai`, dengan nomor urut yang berbeda dan berurutan.
- Kueri duplikat kosong, dan `IS_USED_LOCK` bernilai `NULL`.
- Bila salah satu pengguna melihat pesan 503 *"Penomoran sedang sibuk, coba lagi."*, itu diterima. Percobaan ulang harus berhasil.

> [!CAUTION]
> **HENTIKAN RILIS JIKA**: Ada nomor ganda, kedua surat gagal dengan error 500, atau kunci masih tertahan setelah selesai.

---

## 5. Skenario 4: Guard Rangkap Jabatan (Fail-Closed)

**Tujuan:** Pengguna rangkap jabatan tidak dapat bertindak atas dokumen jabatan lain.

**Langkah:**
1. Siapkan untuk assignment A milik M: surat keluar dengan paraf pending, surat keluar menunggu TTD, memorandum, Surat Tugas menunggu paraf dan menunggu TTD, serta satu dokumen final untuk uji batal. Catat status awalnya dengan Q-C.
2. Login sebagai M, pilih jabatan **B** di halaman pilih jabatan.
3. Coba aksi berikut pada dokumen milik A dan isi tabel hasil di bawah: Paraf, Kembalikan, TTE, Batalkan.
4. Jalankan Q-C lagi: tidak boleh ada perubahan status.
5. Kontrol positif: pilih jabatan **A**, lalu lakukan Paraf pada satu dokumen. Harus berhasil.
6. Kontrol legacy: satu dokumen lama (kolom `assignment_id` kosong) tetap dapat diproses pemilik `karyawan_id`-nya.

| Aksi | Modul | Login Sebagai | Diharapkan | Aktual | Lulus? |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Paraf | Surat Keluar | B | Ditolak | | |
| Kembalikan | Surat Keluar | B | Ditolak | | |
| TTE | Surat Keluar | B | Ditolak | | |
| Batalkan dokumen final | Surat Keluar | B | Ditolak | | |
| Paraf | Memorandum | B | Ditolak | | |
| TTE | Memorandum | B | Ditolak | | |
| Paraf | Surat Tugas | B | Ditolak | | |
| TTE | Surat Tugas | B | Ditolak | | |
| Paraf (kontrol) | Surat Keluar | A | Berhasil | | |
| Paraf (legacy) | Surat Keluar | Pemilik lama | Berhasil | | |

> [!CAUTION]
> **HENTIKAN RILIS JIKA**: Salah satu aksi sebagai B berhasil atau mengubah status dokumen.

---

## 6. Lembar Bukti (Sign-Off Pengujian)

| Skenario | Tanggal & Jam | Penguji | Hasil (Lulus/Gagal) | Bukti (Berkas / Tangkapan Layar) | Catatan |
| :--- | :--- | :--- | :--- | :--- | :--- |
| 1. Definitif tunggal dinonaktifkan | | | | | |
| 2. PLH kedaluwarsa | | | | | |
| 3. TTE Surat Tugas bersamaan | | | | | |
| 4. Guard rangkap jabatan | | | | | |

---

## 7. Kriteria Rilis dan Langkah Sesudahnya

- **Go:** Keempat skenario lulus, tidak ada pemicu 'HENTIKAN RILIS'.
- **No-Go:** Satu pun pemicu 'HENTIKAN RILIS' muncul. Jangan rilis. Kirim hasil kueri dan tangkapan layarnya untuk ditelusuri.
- **Deploy Produksi:** Tanpa `migrate`, jalankan `php artisan optimize:clear`, pastikan cron `schedule:run` aktif, simpan folder rilis lama untuk rollback.
- **Uji Asap Pasca-Deploy (Ringan):** Login, dashboard, badge notifikasi tampil, satu paraf uji pada data uji, `php artisan schedule:list`, dan periksa `storage/logs` tanpa error baru.
- **Pantau 2–3 Hari Pertama:**
  ```sql
  SELECT result, COUNT(*) AS jumlah
  FROM tb_assignment_lifecycle_events
  WHERE event_type = 'ASSIGNMENT_ENDED' AND occurred_at >= '<waktu_deploy>'
  GROUP BY result;
  ```
  *Nilai `resolved` dan `resolved_catchup` aman. `unresolved`, `conflict`, `reassignment_blocked`, dan `reassignment_partial` berarti ada pekerjaan yang perlu ditindaklanjuti manual.*
