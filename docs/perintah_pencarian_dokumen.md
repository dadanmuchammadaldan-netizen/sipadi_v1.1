# Perintah Pencarian Dokumen Arsip / E-Office

Dokumen ini berisi instruksi dan parameter untuk melakukan penarikan data (pencarian dokumen) berdasarkan kriteria konseptor dan rentang waktu tertentu.

---

## 1. Parameter Pencarian (Filter Sistem)
Gunakan parameter berikut pada sistem manajemen dokumen / *e-office* / *database*:

* **Peran Pembuat:** Konseptor (Pembuat Draf)
* **NIK Karyawan:** `0208030`
* **Jenis Dokumen:** 
  1. Surat Keluar
  2. Memorandum
* **Periode Tanggal:** `02 Juni 2026` s.d. `28 Agustus 2026`

---

## 2. Instruksi Pencarian (Untuk Tim Admin / Arsip / IT)

> **Kepada Yth. Tim Pengelola Dokumen / IT Support,**
> 
> Mohon bantuannya untuk melakukan penarikan data dan rekapitulasi dokumen pada sistem arsip perusahaan dengan rincian berikut:
> - **Konseptor:** NIK 0208030
> - **Kategori naskah:** Surat Keluar dan Memorandum
> - **Rentang waktu pembuatan/penerbitan:** 2 Juni 2026 hingga 28 Agustus 2026
> 
> Mohon agar hasil pencarian tersebut dapat dilampirkan beserta salinan dokumennya (format PDF/tautan berkas) dan direkapitulasi ke dalam tabel di bawah ini. Terima kasih.

---

## 3. Prompt Perintah (Untuk Asisten AI / Sistem Pencarian Pintar)
*Salin teks di bawah ini jika Anda menggunakan fitur pencarian berbasis AI di sistem internal Anda:*

```text
Tolong carikan dan tampilkan daftar seluruh dokumen dengan jenis "Surat Keluar" dan "Memorandum" yang dibuat oleh konseptor dengan NIK karyawan "0208030" pada periode tanggal 2 Juni 2026 sampai dengan 28 Agustus 2026. Urutkan hasilnya berdasarkan tanggal secara kronologis (dari yang terlama ke terbaru) dan tampilkan Nomor Dokumen, Tanggal, Jenis Dokumen, Perihal, serta Tujuan Dokumen.
```

---

## 4. Contoh Query Database (Opsional - Untuk Tim Teknis)
*Jika penarikan dilakukan langsung melalui database SQL:*

```sql
SELECT 
    nomor_dokumen,
    tanggal_dokumen,
    jenis_dokumen,
    perihal,
    nik_konseptor,
    status_dokumen
FROM 
    tabel_dokumen
WHERE 
    nik_konseptor = '0208030'
    AND jenis_dokumen IN ('Surat Keluar', 'Memorandum')
    AND tanggal_dokumen BETWEEN '2026-06-02' AND '2026-08-28'
ORDER BY 
    tanggal_dokumen ASC;
```

---

## 5. Tabel Rekapitulasi Hasil Pencarian

> **Ringkasan Hasil Penarikan Data:**
> - **Nama Pegawai (Konseptor):** Selfiana Afrita Tarigan, SE (NIK `0208030`)
> - **Jabatan Pegawai:** Spv Risk Management Bagian Risk Management pada Divisi Governance, Risk & Compliance
> - **Total Dokumen Ditemukan:** 30 Dokumen (6 Surat Keluar, 24 Memorandum)
> - **Status Dokumen:** 28 Selesai (Memiliki Nomor & TTE/QR), 2 Batal
> - **Berkas Arsip / Salinan PDF:** Telah dikompresi ke dalam berkas **`RISK MANAGEMENT.zip`**

| No | Tanggal Dokumen | Jenis Dokumen | Nomor Dokumen | Perihal / Subjek | Tujuan / Penerima | Status / Keterangan |
| :---: | :---: | :---: | :--- | :--- | :--- | :---: |
| 1 | 11-06-2026 | Memorandum | 001/MM/ORG.80/SHS.01.02.03/11/VI/2026 | Permohonan Penggantian Biaya Service Laptop | Wakil Tim Task Force Penertiban Rumah Dinas Sukamandi | Selesai |
| 2 | 14-06-2026 | Surat Keluar | 001/SE/ORG.40.1/SHS.01.02/14/VI/2026 | Undangan Rapat | Isma Rezza Indrata, S.E., Carsono, S.E. | Selesai |
| 3 | 19-06-2026 | Surat Keluar | 002/SE/ORG.40.1/SHS.01.02/19/VI/2026 | Undangan Rapat | Direktur Pertani Properti, Tim Advisor Penataan PT Pertani Properti Sdr Yogi Hendaya, Tim Advisor Penataan PT Pertani Properti Sdr Agus Suharjono | Selesai |
| 4 | 19-06-2026 | Memorandum | 029/MM/RTK.20/SHS.01.02/19/VI/2026 | Permohonan Jamuan Rapat | Corporate Secretary | Selesai |
| 5 | 20-06-2026 | Memorandum | 005/MM/ORG.80/SHS.01.02/20/VI/2026 | Kajian Manajemen Risiko Penghapusbukuan dan Pemindahtanganan Aset Kendaraan PT Sang Hyang Seri | VP Asset & Information Technology merangkap Ketua Tim Task Force Penertiban Rumah Dinas Sukamandi | Selesai |
| 6 | 22-06-2026 | Memorandum | 058/MM/HKP.20.0/SHS.01.02/22/VI/2026 | Permohonan Persetujuan Penyusunan Peraturan Direksi tentang Pedoman Pembuatan Risk Register PT Sang Hyang Seri | Direktur Operasi & Komersial | Selesai |
| 7 | 29-06-2026 | Memorandum | 043/MM/LOG.00.1/SHS.01.02.03/29/VI/2026 | Permohonan Pembelian Charger Laptop | Wakil Tim Task Force Penertiban Rumah Dinas Sukamandi | Selesai |
| 8 | 15-07-2026 | Memorandum | 2/MM/RTK.20/SHS.01.02/15/VII/2026 | Permohonan Jamuan Rapat | VP Human Resources & General Affair | Selesai |
| 9 | 15-07-2026 | Memorandum | 1/MM/ORG.80/SHS.01.02/15/VII/2026 | Penyampaian Laporan Manajemen Risiko PT Sang Hyang Seri Triwulan II Tahun 2026 | Direktur Operasi & Komersial | Selesai |
| 10 | 17-07-2026 | Surat Keluar | 003/SKL/ORG.80/SHS.01/17/VII/2026 | Laporan Manajemen Risiko PT Sang Hyang Seri Triwulan II Tahun 2026 | Komite Pemantau Manajemen Risiko dan Aset, Dewan Komisaris PT Sang Hyang Seri | Selesai |
| 11 | 17-07-2026 | Memorandum | *(Tanpa Nomor / Draf)* | Permohonan Penggantian Biaya Operasional | VP Human Resources & General Affair | Batal |
| 12 | 22-07-2026 | Surat Keluar | 001/SE/ORG.80/SHS.01.02/22/VII/2026 | Hasil Reviu Kajian Manajemen Risiko Penjualan Barang Bekas & Alsintan Tahap 2 PT Sang Hyang Seri | Ketua Tim Penjualan Barang Bekas Tahap 2, PT Sang Hyang Seri | Selesai |
| 13 | 25-07-2026 | Surat Keluar | 001/SKL/KEU.00/SHS.01.02/25/VII/2026 | Penyampaian Data Realisasi Capex, Ekspor, dan Komposit Risiko Triwulan II Tahun 2026 | Kepala Pusat Data dan Teknologi Informasi, BP â€“ BUMN Republik Indonesia | Selesai |
| 14 | 27-07-2026 | Memorandum | 1/MM/SDM.100/SHS.01.02.03/27/VII/2026 | Permohonan Izin | Corporate Secretary | Selesai |
| 15 | 30-07-2026 | Memorandum | 1/MM/SDM.30/SHS.01.02.03/30/VII/2026 | Permohonan izin tidak dapat melakukan absensi melalui Aplikasi GajiHub | AVP Industrial Relationship & Human Resources Operational Pada Divisi Human Resources & General Affair | Selesai |
| 16 | 31-07-2026 | Memorandum | 2/MM/SDM.90/SHS.01.02/31/VII/2026 | Penyampaian Materi Modul Perusahaan - Manajemen Risiko (Enterprise Risk Management) | VP Human Resources & General Affair | Selesai |
| 17 | 03-08-2026 | Memorandum | 1/MM/ORG.80/SHS.01.02/03/VIII/2026 | Permintaan Data Penyusunan Action Plan Implementasi Kebijakan Zero Over Dimension Over Loading (Zero ODOL) | VP Supply Chain Management | Selesai |
| 18 | 07-08-2026 | Surat Keluar | 001/SKL/ORG.80/SHS.01.02/07/VIII/2026 | Negosiasi Penawaran Paket Biaya Pelatihan dan Sertifikasi Certified Risk Professional (CRP)-Lisensi BNSP | Direktur, PT Mitra Finanz Wicaksana | Selesai |
| 19 | 07-08-2026 | Memorandum | 1/MM/ORG.80/SHS.01.02/07/VIII/2026 | Monitoring Mitigasi Risiko s.d Bulan Juli 2026 | VP Retail Market; VP Asset & Information Technology merangkap Ketua Tim Task Force Penertiban Rumah Dinas Sukamandi; VP Koordinator Bidang Finance, Strategy, HR, GA, Asset & IT, Governance, Risk & Compliance; VP Governance, Risk & Compliance; VP National Operation; VP Research; VP Seed Production; VP Supply Chain Management | Selesai |
| 20 | 10-08-2026 | Memorandum | 2/MM/HKP.20.0/SHS.01.02/10/VIII/2026 | Penyampaian Hasil Reviu atas SOP Pembuatan Risk Register | VP Asset & Information Technology merangkap Ketua Tim Task Force Penertiban Rumah Dinas Sukamandi | Selesai |
| 21 | 11-08-2026 | Memorandum | *(Tanpa Nomor / Draf)* | Undangan Rapat Mitigasi Risiko | VP Asset & Information Technology merangkap Ketua Tim Task Force Penertiban Rumah Dinas Sukamandi; VP Koordinator Bidang Finance, Strategy, HR, GA, Asset & IT, Governance, Risk & Compliance; VP Governance, Risk & Compliance; VP National Operation; VP Research; VP Seed Production; VP Supply Chain Management | Batal |
| 22 | 11-08-2026 | Memorandum | 1/MM/ORG.80/SHS.01.02.03/11/VIII/2026 | Permintaan Booking Ruang Rapat Benih | Wakil Tim Task Force Penertiban Rumah Dinas Sukamandi | Selesai |
| 23 | 11-08-2026 | Memorandum | 1/MM/KEU.90/SHS.01.02/11/VIII/2026 | Permohonan Proses Pembayaran Jasa Konsultan PT Pertani Properti | VP Koordinator Bidang Finance, Strategy, HR, GA, Asset & IT, Governance, Risk & Compliance | Selesai |
| 24 | 13-08-2026 | Memorandum | 3/MM/ORG.80/SHS.01.02/13/VIII/2026 | Penyampaian Kajian Manajemen Risiko atas Pencabutan Status MOC PT Sang Hyang Seri | VP Koordinator Bidang Finance, Strategy, HR, GA, Asset & IT, Governance, Risk & Compliance | Selesai |
| 25 | 19-08-2026 | Memorandum | 6/MM/KEU.90/SHS.01.02/19/VIII/2026 | Permohonan Penggantian Biaya Operasional | VP Governance, Risk & Compliance | Selesai |
| 26 | 24-08-2026 | Memorandum | 2/MM/ORG.80/SHS.01.02/24/VIII/2026 | Usulan Program Sosialisasi dan Pendampingan Penyusunan Risk Register Cabang untuk Tahun 2027 | Direktur Operasi & Komersial | Selesai |
| 27 | 24-08-2026 | Memorandum | 1/MM/ORG.80/SHS.01.02.03/24/VIII/2026 | Permintaan Booking Ruang Rapat | Wakil Tim Task Force Penertiban Rumah Dinas Sukamandi | Selesai |
| 28 | 27-08-2026 | Memorandum | 1/MM/SDM.70/SHS.01.02/27/VIII/2026 | Tanggapan atas Reminder Penyusunan Performance Goal dan Performance Feedback II PMS Tahun Kinerja 2026 | VP Governance, Risk & Compliance | Selesai |
| 29 | 27-08-2026 | Memorandum | 3/MM/ORG.80/SHS.01.02/27/VIII/2026 | Monitoring Mitigasi Risiko s.d Bulan Agustus 2026 | VP Retail Market; VP Asset & Information Technology merangkap Ketua Tim Task Force Penertiban Rumah Dinas Sukamandi; VP Koordinator Bidang Finance, Strategy, HR, GA, Asset & IT, Governance, Risk & Compliance; VP Governance, Risk & Compliance; VP National Operation; VP Research; VP Seed Production; VP Supply Chain Management | Selesai |
| 30 | 28-08-2026 | Memorandum | 2/MM/SDM.50.6/SHS.01.02/28/VIII/2026 | Surat Tugas Program Sosialisasi dan Pendampingan Penyusunan Risk Register | AVP Risk Management pada Divisi Governance, Risk & Compliance | Selesai |

---

## 6. Berkas Lampiran / Salinan Dokumen Digital
Seluruh salinan dokumen PDF resmi telah di-generate sesuai format cetak SIPADI PT Sang Hyang Seri dan dikompresi ke dalam paket arsip:
* **Nama Berkas ZIP:** `RISK MANAGEMENT.zip`
* **Lokasi Penyimpanan:**
  1. `E:\Local\SiapKeserver_8Nov2026\RISK MANAGEMENT.zip`
  2. `E:\Local\SIPADI\RISK MANAGEMENT.zip`
  3. Folder Ekstraksi PDF: `E:\Local\SiapKeserver_8Nov2026\RISK MANAGEMENT\` (berisi 30 berkas PDF lengkap)
