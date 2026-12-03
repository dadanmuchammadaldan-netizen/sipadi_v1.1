# Panduan Deploy, Patch Otomatis, dan Rilis Server SIPADI

Dokumen ini merupakan panduan operasional resmi untuk tim pengembang dan tim administrator server dalam melakukan rilis dan deployment perbaikan sistem SIPADI secara aman, konsisten, dan otomatis.

---

## 1. Konsep Dual Packaging (Dua Jenis Paket)

Untuk mempermudah proses pembaruan dan menjaga efisiensi transfer data ke server, rilis SIPADI selalu dipisahkan menjadi dua jenis paket:

| Jenis Paket | Nama File (Otomatis Tanggal) | Estimasi Ukuran | Karakteristik & Kegunaan |
| :--- | :--- | :--- | :--- |
| **Paket Ringan (Patch Zip)** | `SIPADI_Patch_YYYYMMDD.zip`<br>*(alias: `SIPADI_Patch_Audit_..._YYYYMMDD.zip`)* | **~300 KB** | **Direkomendasikan untuk update rutin.** Hanya berisi file-file yang dimodifikasi (Controller, Service, Blade View, CSS, Docs). Mengunggah sangat cepat dan meminimalisir risiko bentrok dengan file konfigurasi server (`.env`, `storage/`). |
| **Paket Lengkap (Full Build Zip)** | `SIPADI_SiapKeServer_YYYYMMDD.zip` | **~48 MB** | Berisi seluruh source code aplikasi yang diekspor langsung dari *Git HEAD* (bersih dari cache dan file sampah). Digunakan untuk instalasi baru atau sinkronisasi total jika diperlukan. |

---

## 2. Mekanisme Penamaan dan Automasi Tanggal (`YYYYMMDD`)

Proses pembuatan file zip telah diotomatisasi penuh menggunakan script PHP.
* **Deteksi Tanggal Otomatis:** Script akan membaca tanggal sistem pada saat dijalankan.
  * Jika dijalankan tanggal 11 November 2026 $\rightarrow$ File berakhiran `_20261111.zip`.
  * Jika ada perbaikan di hari berikutnya (12 November 2026) $\rightarrow$ File otomatis menjadi `_20261112.zip`.
* **Deteksi Perubahan Otomatis:** Script membaca daftar modifikasi dari *Git diff* sprint dan daftar file kurasi inti, memastikan tidak ada file controller, view, CSS, atau panduan yang tertinggal.
* **Pembersihan Otomatis:** File sampah pengujian (`scratch/`, `.tmp/`, `.cache/`, log) disaring secara otomatis sehingga tidak ikut masuk ke dalam file zip.

---

## 3. Cara Menjalankan Rilis Otomatis (Sisi Developer)

Setiap kali selesai melakukan perbaikan atau penambahan fitur di lokal:

1. **Pastikan perubahan sudah di-commit di Git:**
   ```bash
   git add .
   git commit -m "feat/fix: deskripsi perbaikan"
   ```

2. **Jalankan script rilis otomatis dengan 1 perintah:**
   ```bash
   php scripts/build_release.php
   ```

3. **Output Otomatis:**
   Script akan memproses:
   * Menyusun `SIPADI_Patch_YYYYMMDD.zip` ke folder `E:\Local\SiapKeserver_8Nov2026\`.
   * Menyusun `SIPADI_SiapKeServer_YYYYMMDD.zip` ke folder `E:\Local\SiapKeserver_8Nov2026\`.
   * Menyalin file catatan deploy `CATATAN_UPDATE_SERVER_YYYYMMDD.txt` langsung ke folder tersebut.

---

## 4. Prosedur Deployment di Server (Sisi Admin Server)

### Opsi A: Menggunakan File Ringan / Patch Zip (Sangat Disarankan)

1. **Upload File Patch:**
   Unggah file `SIPADI_Patch_YYYYMMDD.zip` ke server SIPADI.
2. **Ekstrak & Timpa (Overwrite):**
   Ekstrak isi file zip langsung ke direktori root aplikasi SIPADI di server:
   ```bash
   unzip -o SIPADI_Patch_YYYYMMDD.zip -d /var/www/sipadi
   ```
   *(Semua path di dalam zip sudah sesuai struktur folder: `app/`, `resources/views/`, `public/`, `docs/`, dll).*
3. **Bersihkan Cache Laravel:**
   Jalankan perintah berikut di direktori root aplikasi server:
   ```bash
   php artisan view:clear
   php artisan route:clear
   php artisan config:clear
   ```
4. **Selesai.** Perubahan langsung aktif.

---

### Opsi B: Menggunakan File Lengkap / Full Build Zip

1. Pastikan file `.env` di server sudah dibackup terlebih dahulu.
2. Ekstrak file `SIPADI_SiapKeServer_YYYYMMDD.zip`.
3. Pastikan folder `storage/` dan `bootstrap/cache/` memiliki izin akses tulis (*write permissions*):
   ```bash
   chmod -R 775 storage bootstrap/cache
   ```
4. Jalankan perintah pembersihan cache Laravel:
   ```bash
   php artisan view:clear
   php artisan route:clear
   php artisan config:clear
   ```

---

## 5. PANTANGAN MUTLAK DI SERVER (WAJIB DIPATUHI)

> [!CAUTION]
> 1. **DILARANG menjalankan `php artisan migrate`**
>    Seluruh rangkaian update ini didesain dengan prinsip **Zero Database Schema Changes** (tanpa penambahan tabel atau perubahan kolom). Menjalankan migrate tidak diperlukan dan berisiko mengganggu integritas database eksisting.
>
> 2. **DILARANG menjalankan `npm run build` atau `npm run dev`**
>    Seluruh aset visual (`public/App/css/`, aset blade) sudah siap pakai (*production-ready*). Server tidak perlu melakukan compile ulang aset.
>
> 3. **Folder `storage/`, `vendor/`, dan `node_modules/` DIKECUALIKAN dari seluruh paket zip**
>    * `storage/`: Agar file arsip, lampiran PDF, foto, sesi, dan log di server produksi **tidak tertimpa atau hilang**.
>    * `vendor/` & `node_modules/`: Dependensi pihak ketiga tidak diutak-atik sehingga ukuran zip tetap ramping dan aman.

---

## 5. Konfigurasi Environment & Hardening (Produksi)

### Variabel `TRUSTED_PROXIES` (.env)
Aplikasi mendukung pengaturan daftar proxy terpercaya untuk mengamankan fitur *rate limiting/throttle* (mencegah pemalsuan header `X-Forwarded-For`):
```env
# Jika di belakang Reverse Proxy / Load Balancer (misal Nginx / Cloudflare):
TRUSTED_PROXIES=127.0.0.1,10.0.0.1

# Fallback default (jika variabel tidak didefinisikan, aplikasi tetap trust all '*'):
# TRUSTED_PROXIES=*
```
Disarankan mengisi `TRUSTED_PROXIES` dengan IP proxy internal produksi Anda.

---

## 6. Rekapitulasi Cakupan Modul dalam Paket Rilis

| No | Modul / Fitur | Ringkasan Penyesuaian |
| :---: | :--- | :--- |
| 1 | **Status Baca Dokumen Lama** | Resolusi status baca dokumen lawas (sebelum sistem multi-assignment) menggunakan fallback hirarki dan mapping penandatangan tanpa migrasi database. |
| 2 | **Preservasi Kop Surat Historis** | Dokumen yang telah terbit tetap menggunakan kop surat saat dokumen dibuat; kop surat baru hanya berlaku untuk naskah baru. |
| 3 | **Multi Assignment & Tembusan** | Penyelarasan delegasi multi-jabatan untuk penerimaan disposisi dan distribusi tembusan surat masuk & memorandum. |
| 4 | **Alur Pembatalan Dokumen** | Penyeragaman banner pembatalan resmi dan watermark `DIBATALKAN` untuk naskah pra-final maupun pasca-final pada Memorandum dan Surat Keluar. |
| 5 | **Surat Tugas (Index, Alur, & Cetak)** | <ul><li>Penyelarasan alur distribusi ke menu Surat Masuk penerima tugas secara otomatis saat status Selesai.</li><li>Tabel index: Header diubah menjadi **`Kepada`** dengan penomoran urut jika $\ge 2$ personil dan batas 3 personil (`+ lihat detail`).</li><li>Halaman detail: Label status selesai disesuaikan menjadi *`Surat tugas sudah terdistribusi ke penerima`* dengan badge *`Selesai`*.</li><li>Cetak PDF: Menghilangkan tabel detail penugasan agar dokumen mengalir bersih ke blok ttd & QR.</li></ul> |
| 6 | **Cetak PDF Memo & Surat (A4 & Margin)** | <ul><li>Penetapan ukuran kertas standar **A4 portrait** (menggantikan F4 pada memo).</li><li>Standarisasi margin Tata Naskah Dinas BUMN: **Atas 2.5 cm, Kanan 2.0 cm, Bawah 2.5 cm, Kiri 2.5 cm**.</li><li>Proteksi teks terpotong (*anti-slicing*) menggunakan CSS `orphans: 2; widows: 2;` dan batas aman margin bawah terhadap gambar footer dinamis.</li></ul> |

---

## 7. Verifikasi Pasca-Deploy

Setelah melakukan pembaruan di server, lakukan uji petik pada:
1. **Kotak Proses $\rightarrow$ Surat Tugas:** Cek halaman Draft, Persetujuan, Finalisasi, dan Status. Kolom `Kepada` harus rapi dan tanggal surat tidak melipat.
2. **Detail Surat Tugas Selesai:** Pastikan panel bagian bawah bertuliskan *"Surat tugas sudah terdistribusi ke penerima"*.
3. **Cetak PDF Surat Tugas:** Pastikan tabel Detail Penugasan sudah tidak muncul di cetakan.
4. **Cetak PDF Memorandum:** Pastikan hasil cetak di kertas A4 utuh dan tidak ada baris teks yang terpotong di bagian bawah halaman.

