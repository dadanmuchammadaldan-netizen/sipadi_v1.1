# Changelog

## 1.13.5 — 2026-12-03 — Halaman Detail Kontrak TSP Lengkap (Setara Web Portal)
- **Backend (`ContractApiController@show`, `routes/api.php`):** Menambahkan endpoint `GET /api/tsp_v1/contracts/{contract}` yang mengembalikan ringkasan kontrak lengkap beserta relasi `farmer`, `branch`, `creator`, `application.logs.actor`, `monitorings`, `dpRequests`, `deliveries.qcInspection`, dan `settlements` sesuai otorisasi cabang/petani.
- **Mobile (`contract_detail_screen.dart`, `contracts_screen.dart`, `api_config.dart`):** Mengganti bottom sheet ringkas pada menu Kontrak menjadi halaman penuh **Detail Kontrak TSP** berisi Ringkasan Kontrak, tombol **Lihat Pengajuan Asal**, Riwayat Monitoring Tanam, Pengajuan Uang Muka (DP), Penerimaan CBKS & Hasil QC, dan Pelunasan.

## 1.13.4 — 2026-12-03 — Fix Cetak Form Persetujuan Mobile & Penyelarasan Urutan Alur Juknis
- **Backend (`ApplicationController@print`, `DashboardSummaryApiController`, `application/print.blade.php`):**
  - Mengizinkan akses `GET /applications/{application}/print-signed` yang memiliki *signed URL* valid (`hasValidSignature()`) tanpa mewajibkan sesi login web (`$request->user()` null-safe), sehingga tombol **Lihat / Cetak Form Persetujuan** di mobile berjalan lancar.
  - Mengubah `<meta name="viewport" content="width=840">` pada `application/print.blade.php` agar form cetak A4 otomatis muat penuh & rapi di browser HP tanpa perlu mode *Desktop site*.
  - Menyelaraskan urutan tahap ringkasan kemitraan sesuai Juknis (`docs/02-ALUR-BISNIS-TSP.md`): **Monitoring Tanam** (tahap 3) sebelum **Uang Muka DP** (tahap 4).
- **Mobile (`dashboard_screen.dart`, `logo_tsp_wide.png`):**
  - Menukar posisi label stepper tahap 3 & 4 menjadi `Pengajuan` → `Kontrak` → `Monitoring` → `Uang Muka` → `Panen & QC` → `Pelunasan`.
  - Membuat latar `logo_tsp_wide.png` transparan, menambahkan `surfaceTintColor: Colors.transparent` + `scrolledUnderElevation: 0` pada `AppBar` agar logo tidak terlihat seperti tempelan stiker saat di-scroll, serta menambah ruang vertikal hero header (`164px`) agar avatar & teks sapaan tidak terpotong.

## 1.13.3 — 2026-12-03 — Endpoint Ringkas Dashboard (1 Request), Cache Startup Instan, & Suara Notifikasi Android
- **Backend (`DashboardSummaryApiController`, `routes/api.php`):** Menambahkan endpoint `GET /api/tsp_v1/dashboard-summary` yang mengembalikan profil, KPI agregat, status 6 tahap, jumlah notifikasi, cabang, dan 3 aktivitas terbaru dalam **1 kali request ringan** (menggantikan 9 request paralel yang mengantre di PHP-FPM).
- **Mobile Cache & Asset (`api_client.dart`, `main.dart`, `dashboard_screen.dart`, `banner_padi.png`):**
  - Menyimpan cache `dashboard-summary` di `SharedPreferences` sehingga saat aplikasi dibuka (`_AuthGate`), Dashboard langsung tampil instan (0ms) lalu sinkron di latar belakang.
  - Mengompresi `banner_padi.png` dari 2,49 MB menjadi ~73 KB agar decode & startup jauh lebih cepat.
- **Suara Notifikasi Native Android (`MainActivity.kt`, `api_client.dart`, `dashboard_screen.dart`):** Menambahkan `MethodChannel` (`id.co.ptshs.tsp/sound`) menggunakan `RingtoneManager.TYPE_NOTIFICATION` agar notifikasi persetujuan berbunyi langsung di perangkat Android.
- **Izin Jaringan Release (`AndroidManifest.xml`):** Menambahkan `<uses-permission android:name="android.permission.INTERNET"/>` dan `android:usesCleartextTraffic="true"` agar APK Release dapat mengakses API server HTTP lokal.

## 1.13.2 — 2026-12-03 — Responsif Semua Ukuran HP & Optimasi Kecepatan Loading Mobile
- **Performa & Anti-Lemot (`api_client.dart`, `dashboard_screen.dart`, 6 Layar Daftar):**
  - Menggunakan `http.Client` persisten (*keep-alive*) dan cache token di memori pada `ApiClient` agar koneksi paralel lebih cepat.
  - Dashboard langsung tampil instan saat `initialProfile` tersedia (indikator sinkronisasi tipis di atas tanpa *blocking spinner*), `/me` dijalankan paralel, dan gambar `banner_padi.png` memakai `cacheWidth: 900`.
  - Meneruskan `initialItems` ke ke-6 layar daftar (`Pengajuan`, `Kontrak`, `Monitoring`, `Uang Muka`, `Panen & QC`, `Pelunasan`) agar terbuka instan 0ms sambil menyegarkan data di latar belakang.
- **Responsif Semua Ukuran HP (`dashboard_screen.dart`, `tsp_ui.dart`, `tsp_workflow_detail_screen.dart`):**
  - Header `Ringkasan Kemitraan` + badge status, nilai KPI (`FittedBox`), logo `AppBar`, dan grid `Menu Layanan TSP` (`LayoutBuilder`) kini adaptif dari HP layar kecil (`320dp`) hingga tablet.
  - Baris detail (`tsp_ui.dart` & `tsp_workflow_detail_screen.dart`) memakai rasio `flex` proporsional dan batas `maxWidth: 720`.

## 1.13.1 — 2026-12-03 — Perlebar Kartu Daftar, Padding Bawah Pill, & Label Menunggu Proses
- **Label Ramah Mitra (`tsp_ui.dart`, `applications_screen.dart`, `dp_requests_screen.dart`, `settlements_screen.dart`):** Mengubah label tampilan `Menunggu Divisi NO` menjadi **`Menunggu Proses`** dan `Verifikasi Divisi NO` menjadi **`Proses Verifikasi`** agar lebih netral untuk mitra eksternal tanpa mengubah key API backend (`pending_no` / `no_review`).
- **Proporsi Kartu Daftar (6 Layar Daftar):** Memperlebar kartu (`ListView` horizontal padding `12px`, `ListTile` `horizontalTitleGap: 10`, `minLeadingWidth: 36`) dan menambah ruang bawah kartu (`contentPadding` bawah `12` + `SizedBox(height: 8)` di bawah `statusPill`) agar tidak terasa sempit atau tipis di tepi bawah.

## 1.13.0 — 2026-12-03 — Dashboard Enterprise Mobile (Banner Malai Padi, 6-Step Stepper, & Aktivitas Terbaru)
- **Dashboard Mobile (`dashboard_screen.dart`, `banner_padi.png`, `api_config.dart`, `pubspec.yaml`):**
  - Memasang foto banner `malai_padi.png` dengan gradien Navy pada hero header serta lonceng notifikasi pada AppBar putih.
  - Menambahkan **6-Step Horizontal Stepper**, **Progress Bar 0%–100%**, **3 Mini KPI** (`Kontrak Aktif`, `Uang Muka DP`, `Pelunasan`), menu **Layanan TSP** (`Lihat Semua`), dan section **Aktivitas Terbaru** dari data API asli.
- **Perapihan Detail & Daftar (`tsp_workflow_detail_screen.dart`, 6 layar daftar):** Menambahkan persentase `0%–100%` + titik indikator pada progress bar detail workflow, status 100% selesai pada tahap akhir, dan spasi bawah kartu daftar agar badge tidak terpotong.

## 1.12.4 — 2026-12-02 — Halaman Detail Workflow Mobile, Cetak Form Persetujuan, & Shadow Kartu
- **Backend API (`ApplicationApiController`, `DpRequestApiController`, `SettlementApiController`, `routes/api.php`, `routes/web.php`):** Menyertakan `logs.actor` pada response Pengajuan, DP, dan Pelunasan serta menambahkan endpoint `GET /api/tsp_v1/applications/{application}/print-url` (Signed URL 15 menit ke `/applications/{application}/print-signed`).
- **Mobile UI (`tsp_ui.dart`, `tsp_workflow_detail_screen.dart`, 6 Layar Daftar, `pubspec.yaml`):** Menambahkan latar `#F1F5F9` dan `TspUi.listCard` ber-shadow lembut + aksen warna di 6 layar daftar, halaman Detail penuh ber-workflow stepper & timeline untuk Pengajuan TSP, Uang Muka DP, dan Pelunasan, serta tombol **Lihat / Cetak Form Persetujuan** via `url_launcher`.

## 1.12.3 — 2026-12-02 — Logo TSP di AppBar Putih & Rincian Detail Lengkap di 6 Layar Mobile
- **AppBar & Asset (`mobile/assets/images/logo_tsp_wide.png`, `pubspec.yaml`, `dashboard_screen.dart`):** Memasang logo horizontal **TSP | Trusted Supply Partner** pada AppBar putih bersih dengan aksen garis emas.
- **Komponen & 6 Layar Daftar (`mobile/lib/core/widgets/tsp_ui.dart`, `applications`, `contracts`, `monitorings`, `dp_requests`, `deliveries`, `settlements`):** Menambahkan header judul + jumlah data, badge status bahasa Indonesia yang rapi, format Rupiah & tanggal yang bersih, serta **Detail Bottom Sheet** interaktif saat item diklik pada seluruh 6 layar.

## 1.12.2 — 2026-12-02 — Konfigurasi IP Server 170.1.20.181:8089 untuk Android Mobile
- **Konfigurasi API Mobile (`mobile/lib/core/config/api_config.dart`):** Mengubah default URL API Android/Mobile menjadi `http://170.1.20.181:8089/api/tsp_v1` agar MuMu Player dan perangkat Android di jaringan yang sama langsung terhubung tanpa perlu `adb reverse`.

## 1.12.1 — 2026-12-02 — Redesign Modern Mobile App Flutter (4-Tab Navigation, Live KPI, & Kartu Mitra)
- **Dashboard Mobile (`mobile/lib/features/dashboard/dashboard_screen.dart`):**
  - Mengubah header menjadi gaya melengkung modern dengan Avatar inisial (tanpa kotak logo) dan format badge tier rapi (`TSP 1 • SILVER`, tanpa underscore).
  - Menambahkan **Floating Summary Card** berisi progress bar tahapan kemitraan serta ringkasan live **Kontrak Aktif**, **Uang Muka (DP)**, dan **Pelunasan**.
  - Menambahkan **Bottom Navigation Bar 4 Tab** (`Beranda`, `Aktivitas`, `Kartu Mitra` / `Cabang`, `Profil`) dan menu 3 kolom ikon bulat yang ringkas.

## 1.12.0 — 2026-12-02 — Tampilan Enterprise Flutter & Sembunyikan Daftar Cabang untuk Petani Mitra
- **Login Enterprise (`mobile/lib/features/auth/login_screen.dart`):** Mendesain ulang halaman login bergaya korporat PT Sang Hyang Seri (latar gradien navy–hijau, kartu terpusat responsif `maxWidth: 430` dengan aksen emas, header resmi perusahaan, dan tombol masuk penuh).
- **Dashboard Enterprise (`mobile/lib/features/dashboard/dashboard_screen.dart`):** Menyembunyikan bagian & pemanggilan API `Daftar Cabang Aktif PT SHS` khusus saat login sebagai **Petani Mitra** (`user_type == 'farmer'`), serta merapikan grid 6 modul layanan kemitraan secara responsif.

## 1.11.5 — 2026-12-02 — Dukungan Flutter Web & CORS API
- **CORS Backend (`backend/config/cors.php`):** Mengaktifkan konfigurasi CORS pada `api/*` agar Flutter Web di `localhost` dapat terhubung ke `/api/tsp_v1`.
- **Flutter Web (`mobile/web/`, `mobile/lib/core/config/api_config.dart`):** Mengaktifkan target platform `web` dan membuat `ApiConfig.baseUrl` otomatis memilih `http://localhost:8089/api/tsp_v1` saat dijalankan di browser (`kIsWeb`).

## 1.11.4 — 2026-12-02 — Fitur Cari Lokasi di Peta Pengajuan Baru & Monitoring Tanam
- **Layout & Peta (`layouts/admin.blade.php`, `application/create.blade.php`, `monitoring/index.blade.php`):** Menambahkan helper pencarian lokasi `tspBindMapSearch` (OpenStreetMap Nominatim wilayah Indonesia) lengkap dengan kotak pencarian desa/kecamatan/kabupaten agar pengguna bisa mencari area dan langsung klik/geser pin di peta selain menggunakan GPS.

## 1.11.3 — 2026-12-02 — Perbaikan Input Upload `.custom-file` & Grid 2 Kolom Pengajuan Baru
- **Komponen Upload (`components/documents_input.blade.php`, `layouts/admin.blade.php`):** Mengganti `.form-control-file.form-control-sm` yang terpotong menjadi komponen Bootstrap `.custom-file` lengkap dengan update label nama/jumlah file otomatis.
- **Form Pengajuan Baru (`application/create.blade.php`):** Menata ulang form menjadi 2 kolom seimbang (`col-md-6` kiri: data mitra & rencana tanam; `col-md-6` kanan: peta Leaflet mini + tombol `Ambil GPS Saya` + catatan).

## 1.11.2 — 2026-12-02 — Penataan Grid 2 Kolom Form Petani (Kiri Data Pribadi, Kanan Cabang & Kategori)
- **UI Form Petani (`farmer/_form.blade.php`):** Menata ulang Card 1 menjadi 2 kolom seimbang (`col-md-6` kiri: Nama, NIK, NPWP, No. WA, Password, Luas Lahan; `col-md-6` kanan: Cabang, Kategori Mitra, Status, dan Alamat).

## 1.11.1 — 2026-12-02 — Perapihan Grid Form & Kotak Upload Sejajar di Halaman Petani
- **UI Form Petani (`farmer/_form.blade.php`):** Merapikan grid Card 1 menjadi 12 kolom penuh (termasuk auto-deteksi kategori saat halaman dimuat dan `textarea` alamat), serta menyeragamkan tinggi & posisi 3 kotak upload (`Foto Profil`, `e-KTP`, `NPWP`) memakai `.custom-file` dan bingkai pratinjau tinggi tetap `150px`.

## 1.11.0 — 2026-12-02 — Halaman Penuh Pendaftaran/Edit Petani & Upload Foto Profil, e-KTP, NPWP
- **Database & Model (`2026_12_02_050000_add_identity_files_to_farmers_table`, `Farmer.php`):** Menambahkan kolom `photo_path`, `ktp_path`, dan `npwp_path` pada tabel `farmers`.
- **Controller & Route (`FarmerController::create/edit/file/saveIdentityFiles`, `routes/web.php`):** Mengganti modal sempit menjadi halaman penuh `farmers/create` & `farmers/edit` serta endpoint aman `GET /farmers/{farmer}/file/{field}`.
- **UI & Kartu Mitra (`farmer/_form.blade.php`, `farmer/create`, `farmer/edit`, `farmer/index`, `farmer/show`, `farmer/card`):** Menambahkan card khusus 3 kotak upload (Foto Profil, e-KTP/NIK, NPWP) dengan live preview, auto-deteksi kategori TSP dari luas lahan, serta menampilkan Foto Profil asli di **Kartu Mitra TSP**.

## 1.10.4 — 2026-12-02 — Penyeragaman Header Judul & Identitas Sejajar di 4 Halaman Detail
- **Halaman Detail (`contract/show`, `monitoring/show`, `delivery/show`, `qc_inspection/show`):** Menyeragamkan header card menjadi judul dokumen resmi, memindahkan identitas mitra ke blok `table-borderless` 2 kolom sejajar di dalam card body, dan melonggarkan padding tabel ringkasan (`py-2`) agar konsisten dengan *Detail Pelunasan*.

## 1.10.3 — 2026-12-02 — Perapihan Layout Cetak CR-80 & Posisi QR Belakang Kartu
- **Kartu Mitra (`farmer/card.blade.php`):** Memperbaiki `@media print` menggunakan skala proporsional (`zoom: 0.718`) agar hasil cetak ukuran KTP `85,6 × 54 mm` tidak terpotong, merapikan header belakang menjadi 1 baris, menyesuaikan ukuran & posisi QR (`86 × 86 px`), serta menggunakan rata kiri yang rapi untuk teks keterangan resmi.

## 1.10.2 — 2026-12-02 — Penyesuaian Warna Badge Metalik 5 Tier pada Kartu Mitra TSP
- **Model & View (`Farmer::tierMeta`, `farmer/card.blade.php`):** Mengubah warna badge tier menjadi metalik sesuai nama levelnya (`SILVER`, `GOLD`, `PLATINUM`, `DIAMOND`, `REGULER`) dengan border tegas.

## 1.10.1 — 2026-12-02 — Penyempurnaan Desain Korporat & Privasi Kartu Mitra TSP
- **Kartu Mitra (`farmer/card.blade.php`):** Mengganti kotak logo tempelan menjadi header putih korporat bersih, menghapus tampilan nominal uang (diganti **Cabang Wilayah**), menambahkan efek kilau metalik halus, serta memperbaiki kalimat resmi di belakang kartu agar jelas dan tidak ambigu.
- **Verifikasi QR (`farmer/verify_card.blade.php`):** Mengganti baris `Plafon Uang Muka` menjadi `Alamat Terdaftar` demi privasi finansial saat QR dipindai publik.

## 1.10.0 — 2026-12-02 — Kartu Mitra Tani TSP (Ukuran ID Card / KTP, 5 Tier Otomatis, & QR Verifikasi Resmi)
- **Asset Lokal (`backend/public/vendor/qrcode/qrcode.min.js`):** Menambahkan library generator QR Code lokal (tanpa CDN).
- **Model, Controller, & Route (`Farmer::tierMeta`, `FarmerController::card`, `FarmerController::verifyCard`, `routes/web.php`):** Menambahkan konfigurasi 5 tier otomatis (`REGULER`, `TSP 1 SILVER`, `TSP 2 GOLD`, `TSP 3 PLATINUM`, `TSP 4 DIAMOND`), halaman kartu `/farmers/{farmer}/card`, dan halaman verifikasi publik `/verify-card/{code}`.
- **UI Kartu ID (`farmer/card.blade.php`, `farmer/verify_card.blade.php`, `farmer/index.blade.php`, `farmer/show.blade.php`, `contract/show.blade.php`):** Menampilkan Kartu Mitra ukuran standar KTP/CR-80 (`85.6mm × 54mm`) tampak depan (logo Danantara & PT SHS, nama, kode kontrak, luas, plafon DP, komoditas) dan tampak belakang (QR Code terverifikasi & keterangan resmi kepemilikan PT Sang Hyang Seri).

## 1.9.8 — 2026-12-02 — Halaman Detail Petani Mitra TSP
- **Model, Controller, & Route (`Farmer.php`, `FarmerController::show`, `routes/web.php`):** Menambahkan relasi `applications()` & `contracts()`, route `GET /farmers/{farmer}` (`farmers.show`), dan method `show()` dengan validasi akses cabang.
- **Daftar & Detail Petani (`farmer/index.blade.php`, `farmer/show.blade.php`):** Menambahkan tombol `Detail` pada kolom `Aksi` dan halaman Detail Petani (biodata sejajar 2 kolom, rekening bank blok abu-abu, serta riwayat Pengajuan & Kontrak TSP).

## 1.9.7 — 2026-12-02 — Penyelarasan Label Status & Tombol Aksi di Pengajuan TSP
- **Model & View (`TspApplication.php`, `application/index.blade.php`):** Mengubah label status `'contracted'` menjadi `Selesai (Kontrak Terbit)` serta mengubah tombol aksi dari `Proses` menjadi `Detail` untuk pengajuan yang sudah berstatus `contracted` atau `rejected`.

## 1.9.6 — 2026-12-02 — Perataan Titik Dua & Nilai Identitas Mitra di Detail Pelunasan
- **UI Detail Pelunasan (`settlement/show.blade.php`):** Mengubah blok Identitas Mitra & Rekening Tujuan menggunakan `table-borderless` 2 kolom agar seluruh label, titik dua (`:`), dan isi nilainya lurus sejajar.

## 1.9.5 — 2026-12-02 — Header Judul Dokumen & Spasi Lega di Detail Pelunasan
- **UI Detail Pelunasan (`settlement/show.blade.php`):** Mengubah header card menjadi judul dokumen **Ringkasan Rekonsiliasi & Pelunasan**, memindahkan identitas petani, cabang, kontrak, dan rekening tujuan ke blok 2 kolom di dalam card body, serta melonggarkan padding tabel ringkasan agar lebih nyaman dibaca.

## 1.9.4 — 2026-12-02 — Penempatan Dokumen Pendukung di Dalam Card Utama (Sebelum Persetujuan)
- **Komponen & Halaman Detail (`components/documents_section.blade.php`, `settlement/show`, `contract/show`, `monitoring/show`, `delivery/show`, `qc_inspection/show`, `dp_request/show`, `application/show`):** Memindahkan tampilan **Dokumen Pendukung** ke dalam Card Utama (tepat sebelum bagian *Proses Persetujuan* pada halaman approval) agar reviewer bisa langsung mengecek lampiran sebelum mengambil keputusan.

## 1.9.3 — 2026-12-02 — Penyelarasan Alur Upload Dokumen (Upload di Form Input, Read-Only di Detail)
- **Halaman Detail (`components/documents_card.blade.php`):** Menghapus form upload dari seluruh 7 halaman Detail sehingga halaman Detail fokus menampilkan daftar file terlampir dan tombol `Unduh` (lebih bersih & sesuai alur bisnis).
- **Form & Modal Input (`monitoring/index.blade.php`, `delivery/index.blade.php`, `qc_inspection/index.blade.php`, `application/show.blade.php` [Form Terbitkan Kontrak]):** Menambahkan fasilitas upload multi-file (maks. 30 MB/file, total 100 MB) beserta penyimpanan di `MonitoringController`, `DeliveryController`, `QcInspectionController`, dan `ContractController`.

## 1.9.2 — 2026-12-02 — Penyederhanaan Tabel Riwayat pada Cetak Form Pengajuan A4
- **Print A4 (`application/print.blade.php`):** Mengubah header kolom Section C menjadi `Tanggal | Pegawai | Status | Catatan`, menghilangkan role `(superadmin)`, label `draft ->`, dan kata `SUBMIT —`, serta menampilkan nama pegawai dan label status bahasa Indonesia.

## 1.9.1 — 2026-12-02 — Format Tabel pada Popup Peta Sebaran Petani di Dashboard
- **UI Dashboard (`dashboard/index.blade.php`):** Mengubah isi popup pin peta Leaflet menjadi judul **Informasi Lahan & Petani TSP** dan tabel 2 kolom (label & nilai) agar lebih rapi dan mudah dibaca.

## 1.9.0 — 2026-12-02 — Sistem Upload Dokumen Pendukung (Maks 30 MB/File, Total 100 MB)
- **Konfigurasi Server (`docker/nginx/default.conf`, `docker/php/uploads.ini`, `docker/php/Dockerfile`):** Menaikkan `client_max_body_size` Nginx ke `105M` serta `upload_max_filesize = 35M` dan `post_max_size = 105M` pada PHP 8.3.
- **Database & Backend Polimorfik (`2026_12_02_040000_create_tsp_documents_table`, `TspDocument`, `HasDocuments`, `DocumentService`, `DocumentController`, `routes/web.php`):** Mendukung upload multi-file (`pdf, doc/x, xls/x, ppt/x, csv, txt, jpg, png, webp, zip, rar, 7z`) dengan batas 30 MB per file dan 100 MB total, penyimpanan aman di `storage/app/private`, unduh terautentikasi, dan hapus oleh pengunggah/Superadmin.
- **UI Terintegrasi (`components/documents_card.blade.php`, `components/documents_input.blade.php`):** Dipasang di seluruh 7 halaman Detail (Pengajuan TSP, Kontrak TSP, Monitoring Tanam, Uang Muka DP, Penerimaan CBKS, Uji QC & Rafaksi, Pelunasan) serta form buat Pengajuan, DP, dan Pelunasan lengkap dengan validasi ukuran real-time di browser.

## 1.8.5 — 2026-12-02 — Peta Sebaran Petani di Dashboard & Halaman Detail BASTB/QC
- **Dashboard (`DashboardController::index`, `dashboard/index.blade.php`):** Menambahkan card **Peta Sebaran Lahan & Petani TSP** menggunakan Leaflet lokal (Peta Jalan & Satelit) dari koordinat GPS Monitoring Tanam terbaru, lengkap dengan popup detail petani/kontrak dan tombol `Lihat Detail` & `Kontrak`.
- **Penerimaan CBKS & Uji QC (`DeliveryController::show`, `QcInspectionController::show`, `delivery/show.blade.php`, `qc_inspection/show.blade.php`, `routes/web.php`):** Menambahkan kolom `Aksi` (`Detail`) pada kedua tabel daftar serta halaman detail masing-masing dengan layout 1 Card Utama bersih.

## 1.8.4 — 2026-12-02 — Submenu & Halaman Hitung & Ajukan Pelunasan Otomatis
- **Service & Controller (`SettlementService::calculateAmounts`, `SettlementController::create`, `routes/web.php`):** Mengekstrak helper perhitungan otomatis dan menambahkan route `GET /settlements/create` (`settlements.create`).
- **Sidebar & View (`layouts/admin.blade.php`, `settlement/create.blade.php`, `settlement/index.blade.php`):** Menambahkan submenu `Hitung & Ajukan Pelunasan` di bawah menu `Pelunasan` serta halaman form dengan preview perhitungan real-time (Bruto CBKS, Potongan Benih, Potongan DP, dan Nilai Bersih) saat kontrak dipilih.

## 1.8.3 — 2026-12-02 — Submenu & Halaman Form Pengajuan Uang Muka (DP) Baru
- **Sidebar & Route (`layouts/admin.blade.php`, `routes/web.php`):** Menambahkan submenu `Ajukan DP Baru` (`/dp-requests/create`) di bawah menu `Uang Muka (DP)` serta route `dp-requests.create`.
- **Controller & View (`DpRequestController::create`, `dp_request/create.blade.php`, `dp_request/index.blade.php`):** Membuat halaman form pengajuan DP tersendiri lengkap dengan ringkasan otomatis kontrak terpilih (petani, cabang, plafon maksimal DP, dan rekening tujuan), serta mengarahkan tombol `+ Ajukan DP` ke halaman tersebut.

## 1.8.2 — 2026-12-02 — Halaman Detail Kontrak TSP & Kolom Aksi
- **Model & Controller (`TspContract.php`, `ContractController::show`, `routes/web.php`):** Menambahkan relasi `monitorings()` & `settlements()` pada kontrak serta route `GET /contracts/{contract}` (`contracts.show`) dengan validasi akses cabang.
- **Daftar & Detail Kontrak (`contract/index.blade.php`, `contract/show.blade.php`):** Menambahkan kolom `Aksi` (`Detail`) dan halaman Detail Kontrak dengan layout 1 Card Utama yang merangkum parameter kontrak, tautan Pengajuan asal, Monitoring Tanam, Uang Muka DP, Penerimaan BASTB/QC, dan Pelunasan.

## 1.8.1 — 2026-12-02 — Halaman Detail Monitoring Tanam & Dropdown Status Kesiapan Panen
- **Monitoring Tanam (`monitoring/index.blade.php`):** Mengubah judul kolom `Siap Panen?` menjadi `Status`, menambahkan kolom `Aksi` dengan tombol `Detail`, dan mengganti checkbox polos pada modal tambah menjadi dropdown berlabel **Status Kesiapan Panen** (`Belum Siap Panen` / `Siap Panen (Layak Verifikasi DP)`).
- **Controller & Route (`MonitoringController::show`, `routes/web.php`):** Menambahkan route `GET /monitorings/{monitoring}` (`monitorings.show`) beserta validasi akses cabang.
- **Halaman Detail (`monitoring/show.blade.php`):** Menampilkan ringkasan Agrofarm, petugas pengawal, temuan & tindak lanjut, dokumentasi foto (jika ada), serta peta Leaflet Satelit/Jalan tersemat.

## 1.8.0 — 2026-12-02 — Integrasi Peta Leaflet Lokal & GPS di Monitoring Tanam
- **Asset Lokal (`backend/public/vendor/leaflet/`):** Menambahkan library **Leaflet 1.9.4** beserta ikon marker secara lokal (tanpa CDN).
- **Layout Admin (`layouts/admin.blade.php`):** Menambahkan `@stack('styles')` di `<head>`.
- **Monitoring Tanam (`monitoring/index.blade.php`):**
  - Menambahkan peta interaktif Leaflet (pilihan layer **Peta Jalan** & **Satelit**) + tombol **Ambil Lokasi GPS Saya** (`navigator.geolocation`) + pin yang bisa diklik/digeser pada modal **Catat Monitoring Lapangan**.
  - Menambahkan kolom **Lokasi GPS** dengan tombol **Lihat Peta** pada tabel riwayat monitoring untuk memantau titik lokasi lahan langsung di peta satelit/jalan.

## 1.7.30 — 2026-12-02 — Penyesuaian Skala Tampilan Admin Panel 85%
- **Layout Admin (`layouts/admin.blade.php`):** Menambahkan `html { font-size: 85%; }` agar tampilan di browser zoom 100% terasa lebih lega dan proporsional (setara zoom out 85%) tanpa mengganggu posisi dropdown Select2 atau modal.

## 1.7.29 — 2026-12-02 — Urutan Tombol Setujui & Tolak di Detail Pelunasan
- **UI Detail Pelunasan (`settlement/show.blade.php`):** Menukar urutan tombol menjadi `Setujui / Selesaikan Pembayaran` di depan dan `Tolak` di belakang (rata kanan).

## 1.7.28 — 2026-12-02 — Card Terpisah Riwayat & Titik Indikator Laju Progres
- **UI Detail Pelunasan (`settlement/show.blade.php`):** Memisahkan **Riwayat & Progres Pelunasan** menjadi card tersendiri di bawah card utama dengan header netral (`#f1f5f9`), serta menambahkan titik indikator laju berwarna Gold/Oranye PT SHS (`#F59E0B`) di ujung progress bar.

## 1.7.27 — 2026-12-02 — AdminLTE 3 Timeline & Progress Bar 4 Tahap di Detail Pelunasan
- **UI Detail Pelunasan (`settlement/show.blade.php`):** Mengganti daftar riwayat polos menjadi **Progress Bar 4 Tahap** (`1. Pengajuan` → `2. Verifikasi Divisi NO` → `3. Siap Bayar` → `4. Lunas / Dibayar`) dan komponen **AdminLTE 3 Timeline (`.timeline`)** dengan ikon berwarna serta kartu `.timeline-item`.

## 1.7.26 — 2026-12-02 — Perbaikan Posisi Tombol & Bahasa Riwayat Pelunasan
- **UI Detail Pelunasan (`settlement/show.blade.php`):** Menggeser tombol `Tolak` dan `Setujui / Selesaikan Pembayaran` ke pojok kanan bawah form (`justify-content-end`), serta mengubah kode teknis pada Riwayat Pelunasan menjadi label bahasa Indonesia yang ramah dibaca (aksi, peran, dan status).

## 1.7.25 — 2026-12-02 — Penyederhanaan Detail Pelunasan Menjadi 1 Card Utama
- **UI Detail Pelunasan (`settlement/show.blade.php`):** Menggabungkan 5 card terpisah menjadi 1 card pembungkus utama dengan 1 header identitas Navy–Hijau di atas dan section abu-abu netral (`#f1f5f9` / `#f8fafc`) di dalamnya agar tampilan lebih rapi, tenang, dan tidak ramai.

## 1.7.24 — 2026-12-02 — Blok Abu-Abu Nomor Rekening di Detail Pelunasan
- **UI Detail Pelunasan (`settlement/show.blade.php`):** Mengubah tampilan nomor rekening tujuan transfer menjadi blok abu-abu (`background-color: #e2e8f0; color: #1e293b; border: 1px solid #cbd5e1;`) agar lebih menonjol saat verifikasi.

## 1.7.23 — 2026-12-02 — Perbaikan Tampilan Nomor Rekening di Detail Pelunasan
- **UI Detail Pelunasan (`settlement/show.blade.php`):** Menghapus class `small` dan tag `<code>` pada baris Rekening Tujuan Transfer Petani, lalu menggantinya dengan teks normal dan kotak nomor rekening tegas (`font-weight-bold text-dark bg-white border rounded`) agar mudah dibaca saat verifikasi transfer.

## 1.7.22 — 2026-12-02 — Layout 1 Kolom Penuh di Detail Pelunasan
- **UI Detail Pelunasan (`settlement/show.blade.php`):** Mengubah layout 2 kolom (`col-lg-7` + `col-lg-5`) menjadi 1 kolom penuh (`col-12`) agar tidak ada ruang kosong di sisi kanan dan tabel rincian lebih lega dibaca.

## 1.7.21 — 2026-12-02 — Detail Pelunasan Lengkap (Rekening Petani, Rincian BASTB/QC, & DP)
- **Model & Controller (`TspContract.php`, `SettlementController::show`):** Menambahkan relasi `deliveries()` dan `dpRequests()` pada kontrak serta eager-loading untuk rincian pelunasan.
- **UI Detail Pelunasan (`settlement/show.blade.php`):** Menampilkan rekening tujuan transfer petani, tabel rincian lot BASTB & hasil QC/rafaksi, tabel potongan DP, kartu evaluasi kinerja (jika lunas), serta empty-state riwayat.

## 1.7.20 — 2026-12-02 — Garis Pembatas Antar Grup Menu Sidebar
- **UI Sidebar (`layouts/admin.blade.php`):** Menambahkan garis pembatas horizontal (`border-top`) di atas setiap `.nav-header` (selain `UTAMA`) agar pemisahan antar grup menu lebih tegas.

## 1.7.19 — 2026-12-02 — Pengelompokan Menu Sidebar Sesuai Alur Bisnis TSP (Tahap 1–3)
- **Sidebar (`layouts/admin.blade.php`):** Memecah grup `OPERASIONAL TSP` menjadi 3 grup berurutan sesuai alur bisnis: **1. KEMITRAAN & PENGAJUAN**, **2. PENGAWALAN & UANG MUKA**, dan **3. PANEN, QC & PELUNASAN** (otomatis tersembunyi jika user tidak memiliki akses ke item di dalamnya).

## 1.7.18 — 2026-12-02 — Menu Dropdown Uang Muka (DP) & Pelunasan di Sidebar
- **Sidebar & Header (`layouts/admin.blade.php`, `dp_request/index.blade.php`, `settlement/index.blade.php`):** Mengubah menu **Uang Muka (DP)** dan **Pelunasan** menjadi dropdown Treeview AdminLTE 3 (*Menunggu Persetujuan* + badge & *Daftar*), serta menghapus tab ganda di header card.

## 1.7.17 — 2026-12-02 — Perbesar & Center Logo Sidebar
- **UI Sidebar (`layouts/admin.blade.php`):** Memperbesar ukuran `tsp_sidebar.png` (`max-height: 68px`, `width: 92%`) dan memastikan posisi gambar tepat di tengah (`display: flex !important`, `margin: 0 auto`).

## 1.7.16 — 2026-12-02 — Perbesar Logo Sidebar & Latar Putih Kontras
- **UI Sidebar (`layouts/admin.blade.php`):** Mengubah background `.brand-link` menjadi putih (`#ffffff`) dengan garis bawah emas agar warna biru-hijau pada `tsp_sidebar.png` tampil kontras, dan memperbesar ukuran logo (`max-height: 54px`, `width: 100%`).

## 1.7.15 — 2026-12-02 — Logo Gambar Sidebar (`tsp_sidebar.png`) Tanpa Teks
- **UI Sidebar (`layouts/admin.blade.php`):** Mengganti logo + teks `TSP PT SHS` di bagian atas sidebar dengan gambar tunggal `images/logo/tsp_sidebar.png`.

## 1.7.14 — 2026-12-02 — Hapus Jam pada Tanggal Riwayat Cetak Formulir
- **UI Cetak (`application/print.blade.php`):** Mengubah format tanggal di bagian *C. Riwayat Verifikasi & Disposisi* dari `d/m/Y H:i` menjadi `d/m/Y` (tanpa jam).

## 1.7.13 — 2026-12-02 — Font Segoe UI Khusus Halaman Cetak Formulir
- **UI Cetak (`application/print.blade.php`):** Menggunakan font `Segoe UI` untuk dokumen cetak A4 agar lebih formal, sementara tampilan Web Admin & Login tetap menggunakan **Poppins**.

## 1.7.12 — 2026-12-02 — Pemasangan Font Poppins Lokal (Tanpa CDN)
- **Aset Font (`public/vendor/fonts/poppins/`):** Mengunduh font **Poppins** (400, 500, 600, 700 `.woff2`) secara lokal beserta `poppins.css`, dan menerapkannya ke `layouts/admin.blade.php`, `login/index.blade.php`, dan `application/print.blade.php`.

## 1.7.11 — 2026-12-02 — Hapus Nomor Urut Tahap & Ubah Judul Kolom Menjadi Status
- **Model & View (`TspApplication.php`, `application/index.blade.php`):** Menghilangkan prefix angka (`2.`–`8.`) pada label `STAGES` dan mengubah judul kolom `Tahap Saat Ini` menjadi `Status`.

## 1.7.10 — 2026-12-02 — Hapus Tab Ganda di Header Tabel Pengajuan TSP
- **UI (`application/index.blade.php`):** Menghapus tombol tab ganda *Menunggu Persetujuan Saya / Status Pengajuan* di header card karena navigasi sudah tersedia rapi di submenu sidebar, diganti dengan judul card dinamis.

## 1.7.9 — 2026-12-02 — Penyesuaian Istilah Menu: Status Pengajuan
- **UI (`layouts/admin.blade.php`, `application/index.blade.php`):** Mengubah label menu & tab **Semua Pengajuan** menjadi **Status Pengajuan** agar lebih sesuai dengan fungsi pemantauan tahapan pengajuan TSP.

## 1.7.8 — 2026-12-02 — Menu Dropdown Master Data di Sidebar
- **Sidebar (`layouts/admin.blade.php`):** Mengelompokkan **Master Cabang** dan **Mapping Role HCM** ke dalam dropdown **Master Data** di bawah header `ADMINISTRASI` agar sidebar lebih ringkas.

## 1.7.7 — 2026-12-02 — Menu Dropdown Pengaturan Sistem → Notifikasi & Suara
- **Sidebar (`layouts/admin.blade.php`):** Mengubah menu **Pengaturan Sistem** menjadi dropdown Treeview AdminLTE 3 dengan submenu **Notifikasi & Suara** (`/settings`).

## 1.7.6 — 2026-12-02 — Cetak Formulir Pengajuan TSP Resmi (A4 + Kop Danantara & PT SHS)
- **Controller & Route (`ApplicationController::print`, `GET /applications/{application}/print`):** Menambahkan endpoint cetak formulir pengajuan dengan proteksi `tsp.perm:applications,view` dan isolasi `branch_id`.
- **View Cetak (`application/print.blade.php`, `application/show.blade.php`):** Halaman cetak A4 dengan kop resmi (`logo_danantara.png` kiri, `logo_shs_official.png` kanan), rincian data petani & teknis, riwayat verifikasi, serta 3 kolom tanda tangan, lengkap dengan tombol **Cetak Formulir Pengajuan** di halaman detail.

## 1.7.5 — 2026-12-02 — Kartu Kriteria TSP Bergaya ID Card + Highlight Otomatis
- **UI Form Pengajuan (`application/create.blade.php`):** Mengubah 4 box kriteria TSP 1–4 menjadi tampilan bergaya *ID Card / Membership Tier* (Silver, Gold, Platinum, Diamond) yang otomatis ter-*highlight* dengan garis emas sesuai angka luas tanam yang diketik.

## 1.7.4 — 2026-12-02 — Posisi Bawah & Styling 4 Info-Box Kriteria TSP
- **UI Form Pengajuan (`application/create.blade.php`):** Memindahkan panduan kriteria TSP 1–4 ke bagian bawah dalam card form dengan tampilan 4 `info-box` rapi, serta menempatkan badge *live preview* kategori di header card.

## 1.7.3 — 2026-12-02 — Callout Kriteria TSP & Live Preview Kategori di Form Pengajuan
- **UI Form Pengajuan (`application/create.blade.php`):** Menambahkan kotak informasi kriteria TSP 1–4 (luas, plafon DP/ha, syarat minimal 4 MT & serah 100%) beserta badge *live preview* kategori otomatis di bagian atas dalam card form.

## 1.7.2 — 2026-12-02 — Background Judul Card Nuansa PT SHS
- **UI Global (`layouts/admin.blade.php`):** Menambahkan styling global `.content .card > .card-header` dengan gradasi biru navy–hijau agraris PT SHS (`#062750 → #0A3D7A → #2E8B57`), garis aksen emas, serta teks putih & ikon emas agar konsisten di seluruh halaman.

## 1.7.1 — 2026-12-02 — Menu Dropdown Pengajuan TSP, Form Khusus, & Filter Menunggu Persetujuan
- **Sidebar Treeview (`layouts/admin.blade.php`):** Mengubah menu **Pengajuan TSP** menjadi dropdown dengan 3 submenu: **Buat Pengajuan Baru** (`/applications/create`), **Menunggu Persetujuan** (`/applications?pending=1` + badge count), dan **Semua Pengajuan** (`/applications`), serta mengarahkan link dropdown lonceng navbar langsung ke `?pending=1`.
- **Form Khusus (`application/create.blade.php`, `ApplicationController::create`):** Memindahkan formulir pengajuan calon mitra TSP dari modal ke halaman form khusus yang lebih lega.
- **Tab Filter Antrean (`ApplicationController`, `DpRequestController`, `SettlementController`, `ApprovalNotificationService`):** Menambahkan filter cepat **Menunggu Persetujuan Saya | Semua** (`?pending=1`) pada Pengajuan TSP, Uang Muka (DP), dan Pelunasan.

## 1.7.0 — 2026-12-02 — Notifikasi Persetujuan (Sidebar Badge, Bell Navbar, Suara) & Menu Pengaturan Superadmin
- **Database & Konfigurasi (`app_settings`, `AppSetting.php`):** Menambahkan tabel `app_settings` untuk menyimpan pengaturan aplikasi & notifikasi (`app_title`, `notification_sound_enabled`, `notification_sound_type`, `notification_poll_seconds`).
- **Notifikasi Persetujuan (`ApprovalNotificationService.php`, `NotificationController.php`, `NotificationApiController.php`):**
  - Menghitung otomatis jumlah antrean persetujuan (`applications`, `dp_requests`, `settlements`, `total`) sesuai `role_tsp`, isolasi `branch_id`, dan hak akses user.
  - Menampilkan badge angka di sidebar, ikon lonceng (*bell*) + dropdown di navbar, polling otomatis, serta **suara notifikasi lokal via Web Audio API** (`chime` / `bell` / `soft_ping`) tanpa file eksternal.
  - Menambahkan endpoint `GET /api/tsp_v1/notifications` untuk Flutter.
- **Menu Pengaturan Sistem (`SettingController.php`, `setting/index.blade.php`):** Halaman khusus `superadmin` di `/settings` dilengkapi tombol **Tes Suara Notifikasi**.

## 1.6.5 — 2026-12-02 — Pemasangan Logo & Ikon Aplikasi (`app-icons.zip`)
- **Web Admin Laravel (`backend/public/images/icons/`):** Mengekstrak ikon web dari `app-icons.zip` dan memasang favicon serta logo brand di sidebar `admin.blade.php` dan header `login/index.blade.php`.
- **Mobile Flutter (`mobile/`):** Menyalin seluruh `mipmap-*` (`ic_launcher.png`, `ic_launcher_round.png`) ke `mobile/android/app/src/main/res/`, mendaftarkan `assets/images/logo.png` di `pubspec.yaml`, dan menampilkannya di `login_screen.dart`.

## 1.6.4 — 2026-12-02 — Foto Profil Dinamis dari HCM via `.env` dengan Fallback Inisial
- **Database & Sync (`2026_12_02_020000_add_photo_to_users_table.php`, `HcmAuthService.php`):** Menambahkan kolom `photo` di `tsp.users` dan menyinkronkannya otomatis dari `hcm.personal_data.photo`.
- **Konfigurasi Dinamis (`config/services.php`, `.env`, `User::photoUrl()`):** Menambahkan `HCM_PHOTO_BASE_URL=` agar di server production cukup mengisi URL storage `sipadi` di `.env` tanpa mengubah kode.
- **Auto-Fallback (`layouts/admin.blade.php`):** Jika `HCM_PHOTO_BASE_URL` kosong atau gambar gagal dimuat (`onerror`), otomatis menampilkan avatar inisial tanpa error/broken image.

## 1.6.3 — 2026-12-02 — Navbar User Menu Dropdown Khas AdminLTE 3
- **UI Navbar (`layouts/admin.blade.php`):** Menambahkan tombol Fullscreen dan komponen `user-menu` dropdown khas AdminLTE 3 dengan avatar inisial lokal (tanpa URL luar), kartu profil gradasi biru-hijau PT SHS (Nama, Role TSP, Cabang, NPP), serta tombol Keluar di dalam dropdown.

## 1.6.2 — 2026-12-02 — Tampilkan 5 Data Awal di Select2 AJAX Pegawai HCM
- **Perbaikan UX (`UserRoleController::searchHcm`, `user/index.blade.php`):** Mengubah `minimumInputLength` dari `2` menjadi `0` dan mengembalikan 5 pegawai pertama saat kata kunci kosong agar dropdown tidak terlihat kosong saat pertama dibuka, sambil tetap menjaga HTML *Page Source* bebas dari dump data pegawai.

## 1.6.1 — 2026-12-02 — Aset Lokal Tanpa CDN & Tutup Kebocoran Page Source
- **Hapus Semua CDN (`public/vendor/`, `layouts/admin.blade.php`, `login/index.blade.php`):**
  - Mengunduh seluruh aset lokal AdminLTE 3.2, Bootstrap 4.6, jQuery 3.7, FontAwesome 5.15 (+ webfonts), Select2 4.0.13 (+ bootstrap4 theme), dan DataTables 1.13.8 ke `backend/public/vendor/`.
  - Menghapus `fonts.googleapis.com` dan mengganti seluruh link CDN menjadi `asset('vendor/...')`.
- **Tutup Kebocoran Data Pegawai HCM (`UserRoleController::searchHcm`, `user/index.blade.php`):**
  - Menghapus dump 373 `<option>` pegawai HCM dari HTML *Page Source*; diganti dengan **Select2 AJAX** (`GET /users/search-hcm?q=...`, `minimumInputLength: 2`, maks. 15 hasil, dilindungi `auth` + `tsp.perm:users,create`).
- **Tutup Kebocoran NIK/NPWP Petani (`FarmerController::showJson`, `farmer/index.blade.php`):**
  - Mengganti loop modal Edit per baris menjadi 1 modal Edit dinamis yang mengambil detail petani via AJAX (`GET /farmers/{farmer}/json`) saat tombol Edit diklik, sehingga NIK & NPWP tidak tercetak di HTML awal.

## 1.6.0 — 2026-12-02 — Keamanan Whitelist Login HCM & Matriks Hak Akses (Checkbox RBAC)
- **Keamanan Login (`HcmAuthService.php`):** Menutup celah *auto-register* seluruh pegawai HCM; sekarang hanya pegawai yang sudah didaftarkan di tabel `tsp.users` (`is_active = true`) yang diizinkan login ke Web Admin maupun API Flutter.
- **Matriks Hak Akses (`user_permissions`):**
  - Migrasi `2026_12_02_010000_create_user_permissions_table.php`, model `UserPermission.php`, dan `PermissionService.php` (11 modul + template default per `role_tsp`).
  - Middleware `CheckTspPermission` (`tsp.perm`) diterapkan di seluruh route `routes/web.php` dan visibilitas menu sidebar di `layouts/admin.blade.php`.
  - Halaman Matriks Checkbox `user/permissions.blade.php` (Centang Semua, Kosongkan Semua, Reset ke Default Role, Simpan) + tombol ikon kunci di `user/index.blade.php`.
  - API `login-internal` & `me` menyertakan objek `permissions` milik user.
- **Dokumentasi:** Memperbarui `docs/01-ARSITEKTUR-SISTEM.md` dan `docs/03-DESAIN-DATABASE-ERD.md`.

## 1.5.1 — 2026-12-02 — Perbaikan Bug Modal Edit di Dalam Tabel (AdminLTE 3)
- **Masalah:** Modal Edit (`#editBranch`, `#editUser`, `#editFarmer`) berada di dalam tag `<tbody>`, sehingga terpotong/tertutup *backdrop* dan tampil transparan saat dibuka.
- **Perbaikan:** Memindahkan seluruh blok `@foreach` modal Edit keluar dari `<table>` & `.card` di `branch/index.blade.php`, `user/index.blade.php`, dan `farmer/index.blade.php` dengan `bg-white`.

## 1.5.0 — 2026-12-02 — Redesign Admin Panel ke AdminLTE 3.2 (Nuansa PT SHS + Select2 + DataTables)
- **Layout & Tema (`layouts/admin.blade.php`, `login/index.blade.php`, `dashboard/index.blade.php`):**
  - Migrasi dari Bootstrap 5 polos ke **AdminLTE 3.2** dengan sidebar **biru navy gradasi hijau agraris ke bawah** (`#062750 → #0A3D7A → #2E8B57`) dan aksen emas PT SHS (`#F59E0B`).
  - Memasang **Select2** (`select2-bootstrap4-theme`) untuk dropdown *searchable* pada pilihan Pegawai HCM, Petani, dan Kontrak.
  - Memasang **DataTables** (`1.13.8`) di seluruh tabel modul agar mendukung pencarian cepat, sorting, dan pagination.
- **Layout Full-Width + Modal Pop-up:** Mengubah semua halaman modul (`branch`, `user`, `farmer`, `application`, `contract`, `monitoring`, `dp_request`, `delivery`, `qc_inspection`, `settlement`) menjadi tabel lebar penuh dengan tombol tambah via Modal agar tidak sempit.
- **Mapping Role HCM (`UserRoleController.php`):** Menghapus `limit(200)` agar seluruh pegawai aktif DB `hcm` dapat dicari langsung di Select2.

## 1.4.0 — 2026-12-01 — Tahap 3: Penerimaan CBKS, Uji QC & Rafaksi, Pelunasan & Evaluasi
- **Database (`tsp`):** Menambahkan migrasi `harvest_deliveries`, `qc_inspections`, `settlements`, dan `settlement_logs`.
- **Backend Laravel Modular MVC (`Delivery/`, `QcInspection/`, `Settlement/`):**
  - `SettlementService`: Menghitung otomatis nilai pelunasan `(CBKS Diterima × Harga Rafaksi) - Harga Benih Sumber - Total DP`, alur persetujuan (Cabang → NO → Cash Committee → Paid), serta evaluasi kinerja mitra (rating 1–5).
  - Controller Web & API (`DeliveryController`, `DeliveryApiController`, `QcInspectionController`, `QcInspectionApiController`, `SettlementController`, `SettlementApiController`).
  - Web Admin Panel: Menu & halaman `Penerimaan CBKS` (`delivery/index.blade.php`), `Uji QC & Rafaksi` (`qc_inspection/index.blade.php`), dan `Pelunasan` (`settlement/index.blade.php`, `settlement/show.blade.php`).
  - REST API baru di `/api/tsp_v1/deliveries`, `/api/tsp_v1/qc-inspections`, dan `/api/tsp_v1/settlements*`.
- **Mobile Flutter (`mobile/`):** Menambahkan `DeliveriesScreen`, `SettlementsScreen`, dan kartu navigasi di `DashboardScreen`.
- **Dokumentasi:** Memperbarui `docs/04-PANDUAN-PENGEMBANGAN-API.md` untuk endpoint Tahap 3.

## 1.3.0 — 2026-12-01 — Tahap 2B: Monitoring Tanam & Pengajuan Uang Muka (DP)
- **Database (`tsp`):** Menambahkan migrasi `field_monitorings`, `dp_requests`, dan `dp_request_logs`.
- **Backend Laravel Modular MVC (`Monitoring/` & `DpRequest/`):**
  - `DpWorkflowService`: Validasi plafon maksimal DP kontrak & alur persetujuan berjenjang (Cabang → NO → Cash Committee → Transfer NO ke Cabang → Bayar ke Petani).
  - Controller Web & API (`MonitoringController`, `MonitoringApiController`, `DpRequestController`, `DpRequestApiController`) dengan isolasi `branch_id`.
  - Web Admin Panel: Menu & halaman `Monitoring Tanam` (`monitoring/index.blade.php`) dan `Uang Muka (DP)` (`dp_request/index.blade.php`, `dp_request/show.blade.php`).
  - REST API baru di `/api/tsp_v1/monitorings` dan `/api/tsp_v1/dp-requests*`.
- **Mobile Flutter (`mobile/`):** Menambahkan `MonitoringsScreen`, `DpRequestsScreen`, dan kartu navigasi di `DashboardScreen`.
- **Dokumentasi:** Memperbarui `docs/04-PANDUAN-PENGEMBANGAN-API.md` untuk endpoint Tahap 2B.

## 1.2.0 — 2026-12-01 — Tahap 2A: Pengajuan, Verifikasi Berjenjang (8 Tahap) & Kontrak TSP
- **Database (`tsp`):** Menambahkan migrasi `tsp_applications`, `tsp_application_logs`, dan `tsp_contracts`.
- **Backend Laravel Modular MVC (`Application/` & `Contract/`):**
  - `TspWorkflowService`: State machine 8 tahapan (Cabang → NO → SCM → Dirkom → SK SCM → SK NO → Kontrak), audit trail, dan perhitungan plafon maksimal DP sesuai kategori `tsp_1..4`.
  - Controller Web & API (`ApplicationController`, `ApplicationApiController`, `ContractController`, `ContractApiController`) dengan isolasi `branch_id`.
  - Web Admin Panel: Halaman daftar & detail pengajuan TSP (`application/index.blade.php`, `application/show.blade.php`), tombol aksi verifikasi sesuai role, form penerbitan kontrak, serta daftar kontrak (`contract/index.blade.php`).
  - REST API baru di `/api/tsp_v1/applications*` dan `/api/tsp_v1/contracts`.
- **Mobile Flutter (`mobile/`):** Menambahkan `ApplicationsScreen`, `ContractsScreen`, dan navigasi cepat dari `DashboardScreen`.
- **Dokumentasi:** Memperbarui `docs/04-PANDUAN-PENGEMBANGAN-API.md` untuk kontrak endpoint Tahap 2A.

## 1.1.2 — 2026-12-01 — Lengkapi CRUD Penuh (Edit & Hapus) untuk Cabang, Mapping Role, dan Petani
- **Master Cabang (`BranchController` & `branch/index.blade.php`):**
  - Menambahkan route & aksi `DELETE /branches/{branch}` (dengan pengaman tidak bisa hapus jika masih ada pegawai/petani) serta modal **Edit** dan tombol **Hapus** di tabel.
- **Mapping Role HCM (`UserRoleController` & `user/index.blade.php`):**
  - Menambahkan route & aksi `PUT /users/{user}` dan `DELETE /users/{user}` (hanya menghapus *shadow user* di DB `tsp`, DB `hcm` tetap aman; disertai pengaman tidak bisa hapus/nonaktifkan akun sendiri yang sedang login) serta modal **Edit** dan tombol **Hapus** di tabel.
- **Petani Mitra TSP (`FarmerController` & `farmer/index.blade.php`):**
  - Menambahkan route & aksi `PUT /farmers/{farmer}` (termasuk edit kategori, status `active`/`inactive`/`blacklisted`, dan reset password opsional) dan `DELETE /farmers/{farmer}` dengan isolasi `branch_id`, serta modal **Edit** dan tombol **Hapus** di tabel.

## 1.1.1 — 2026-12-01 — Optimasi Performa Docker & PHP OPcache
- **Masalah:** Akses halaman web (`GET /login`) lambat (`19.864 ms`) karena `backend/vendor/` dibaca melalui *bind mount* Windows ↔ Docker Linux dan OPcache belum di-tuning.
- **Perbaikan:**
  - Menambahkan named volume Linux `tsp_vendor:/var/www/html/vendor` di `docker-compose.yml` untuk container `tsp_app` dan `tsp_nginx`.
  - Menambahkan konfigurasi `docker/php/opcache.ini` (`opcache.enable=1`, `memory_consumption=256`, `max_accelerated_files=20000`, `revalidate_freq=2`) dan menyalinnya di `docker/php/Dockerfile`.
  - Menjalankan ulang `composer install --optimize-autoloader` ke dalam volume `tsp_vendor`.
- **Hasil Validasi:** Waktu respon `GET /login` turun dari `19.864 ms` menjadi `2.129 ms` (cold) dan `560 ms` (warm OPcache).

## 1.1.0 — 2026-12-01 — Fondasi Tahap 1 Aplikasi TSP PT Sang Hyang Seri
- **Infrastruktur Docker:** Stack terpisah (`tsp_app`, `tsp_nginx` port `8089`, `tsp_mysql` port `3308` DB `tsp`) terhubung ke `sipadi_sipadi_network` (*read-only* ke DB `hcm` di `sipadi-mysql`).
- **Backend Laravel Modular MVC (`backend/`):**
  - Konfigurasi Dual DB (`mysql` → `tsp`, `hcm` → *strict read-only*).
  - Migrasi & Seeder awal (`branches`, `users`, `farmers`, `personal_access_tokens`).
  - Modul `Auth`, `Dashboard`, `Branch`, `User`, `Farmer` + endpoint REST API prefix `/api/tsp_v1/`.
  - Web Admin Panel bernuansa PT Sang Hyang Seri (biru navy, hijau agraris, emas).
- **Mobile Flutter (`mobile/`):** Scaffold Android min. SDK 31 (Android 12), tema PT SHS, API client `/api/tsp_v1/`, halaman Login & Dashboard.
- **Dokumentasi (`docs/`):** `01-ARSITEKTUR-SISTEM.md`, `02-ALUR-BISNIS-TSP.md`, `03-DESAIN-DATABASE-ERD.md`, `04-PANDUAN-PENGEMBANGAN-API.md` lengkap dengan diagram Mermaid.

## 1.0.0 — Initial toolkit draft
- Universal master instruction
- Discussion-first and explicit approval gate
- Token-efficient focused project analysis
- Modular coordinator, analyst, developer, debugger, reviewer, tester agents
- Skills for discussion, project analysis, planning, implementation, debugging, validation, and checkpoints

## 1.0.1 — Gentelella Slim Skill
- Added `gentelella-slim` skill for version-aware official docs/source audit and component selection.
- Added local-only asset/dependency rules, demo exclusion list, integration proposal format, approval gate, and focused validation guidance.

## 1.0.2 — Laravel-only Gentelella scope
- Explicitly restricted `gentelella-slim` to Laravel Web/Blade interfaces, including Admin, Super Admin, and Seller panels.
- Explicitly excluded Flutter Android/iOS UI and Flutter widgets from Gentelella usage.
- Updated README scope notes.
