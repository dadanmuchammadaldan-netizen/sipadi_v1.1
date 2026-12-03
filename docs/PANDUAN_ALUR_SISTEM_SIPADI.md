# Buku Panduan Arsitektur & Alur Logika Sistem SIPADI
### PT Sang Hyang Seri (Member of ID FOOD)
*(Sistem Informasi Pengarsipan Digital)*

Dokumen ini memetakan seluruh alur logika bisnis, siklus hidup dokumen dinas, interaksi antar-modul, serta matriks kewenangan pengguna di lingkungan **PT Sang Hyang Seri**, disusun secara terstruktur dari awal hingga akhir lengkap dengan diagram alur (*flowchart*).

---

## 1. Peta Global Arsitektur SIPADI (High-Level Flow)

Diagram di bawah menggambarkan perjalanan dokumen naskah dinas di lingkungan **PT Sang Hyang Seri** dari tahap login pengguna, perancangan naskah, verifikasi bertingkat, penandatanganan elektronik, distribusi ke kotak masuk/disposisi, hingga penguncian pada modul arsip.

```mermaid
flowchart TD
    Start(["Pengguna Masuk / Login"]) --> SelectRole{"Memiliki Lebih dari<br/>1 Penugasan/Jabatan di PT SHS?"}
    SelectRole -- "Ya" --> ChooseAssignment["Pilih Penugasan Aktif (Assignment)"]
    SelectRole -- "Tidak" --> Dashboard["Masuk ke Dashboard Utama SIPADI"]
    ChooseAssignment --> Dashboard

    Dashboard --> MenuSelect{"Pilih Menu Aktivitas"}

    MenuSelect -- "Buat Naskah Baru" --> ModulRekam["MODUL REKAM NASKAH DINAS<br/>(Memo / Surat Keluar / Surat Tugas)"]
    MenuSelect -- "Pemeriksaan & TTE" --> ModulKotakProses["MODUL KOTAK PROSES<br/>(Review Pemeriksa & Penandatanganan)"]
    MenuSelect -- "Buka Surat / Disposisi" --> ModulKotakMasuk["MODUL AGENDA / KOTAK MASUK<br/>(Tindak Lanjut & Rantai Disposisi)"]
    MenuSelect -- "Pencarian Dokumen Sah" --> ModulArsip["MODUL ARSIP SIPADI<br/>(Repositori Digital per Direktorat PT SHS)"]
    MenuSelect -- "Kelola Kuota Tanggal" --> ModulBackdate["MODUL KUOTA BACKDATE<br/>(Khusus PIC Backdate PT SHS)"]
    MenuSelect -- "Koreksi Dokumen Sah" --> ModulBatal["MODUL PEMBATALAN<br/>(Proses Batal Naskah Terbit)"]

    ModulRekam -->|Kirim Naskah| ModulKotakProses
    ModulKotakProses -->|Final / TTE Terbit| AutoDistribute["Distribusi Otomatis Sistem"]
    
    AutoDistribute -->|Kirim ke Penerima & Tembusan| ModulKotakMasuk
    AutoDistribute -->|Simpan Snapshot Permanen| ModulArsip
```

---

## 2. Modul Autentikasi & Multi-Assignment PT Sang Hyang Seri

Sesuai tata kelola penugasan di **PT Sang Hyang Seri**, seorang pegawai dapat memiliki penugasan rangkap (misalnya: jabatan definitif *VP Asset & Information Technology* yang merangkap sebagai *Ketua Tim Task Force* atau *Plt. Pejabat* di unit kerja lain). Sistem SIPADI mengakomodasi kebutuhan ini melalui arsitektur **Multi-Assignment**:

```mermaid
flowchart TD
    A["Karyawan PT SHS Menginput Akun"] --> B{"Validasi Kredensial di Database"}
    B -- "Gagal" --> ErrLogin["Tolak Login (Password/Username Salah)"]
    B -- "Berhasil" --> C{"Cek Jumlah Assignment Aktif"}

    C -- "Assignment > 1" --> D["Tampilkan Layar Pemilihan Jabatan<br/>(Assignment Selection PT SHS)"]
    D --> E["Karyawan Memilih Penugasan yang Ingin Dijalankan"]
    C -- "Assignment = 1" --> F["Gunakan Assignment Tunggal Otomatis"]

    E --> G["Inisialisasi Sesi Hak Akses (Session Auth)"]
    F --> G

    G --> H{"Evaluasi Level & Peran Pengguna"}
    H --> H1["Super Admin: Hak Penuh Pemeliharaan Sistem"]
    H --> H2["PIC Backdate: Pengelola Kuota & Audit Seluruh Arsip PT SHS"]
    H --> H3["Sekretaris: Mewarisi Hak Akses Direksi / Atasan yang Didampingi"]
    H --> H4["Pejabat Struktural (Direksi/VP/AVP): Hak Review & TTE QR Code"]
    H --> H5["Staf / Pelaksana: Hak Drafting & Penerima Disposisi"]
```

---

## 3. Modul Rekam Naskah Dinas (Sesuai Tata Naskah Dinas PT Sang Hyang Seri)

Penyusunan naskah dinas mengacu pada format baku surat menyurat kedinasan di lingkungan **PT Sang Hyang Seri**:
1. **Memorandum**: Naskah dinas intern untuk komunikasi horizontal maupun vertikal antar-unit kerja di lingkungan PT SHS.
2. **Surat Keluar**: Surat dinas resmi kepada pihak eksternal (Holding ID FOOD, Kementerian, Mitra B2B) maupun surat dinas antar-unit kerja internal.
3. **Surat Tugas**: Surat perintah dinas bagi karyawan untuk melaksanakan tugas khusus, inspeksi lapangan, atau operasional aset perkebunan/pertanian.
4. **Surat Masuk**: Penerimaan dan pencatatan surat dinas dari pihak eksternal yang dialamatkan ke PT Sang Hyang Seri.

```mermaid
flowchart TD
    A["Masuk Menu Rekam Naskah"] --> B{"Pilih Jenis Naskah Dinas"}

    B -- "Memorandum" --> C1["Form Rekam Memorandum"]
    B -- "Surat Keluar" --> C2["Form Rekam Surat Keluar"]
    B -- "Surat Tugas" --> C3["Form Rekam Surat Tugas"]
    B -- "Surat Masuk" --> C4["Form Rekam Surat Masuk (Eksternal)"]

    C1 & C2 & C3 --> D1["1. Isi Metadata (Perihal, Sifat, Klasifikasi Arsip PT SHS)"]
    D1 --> D2["2. Tentukan Penerima Utama & Tembusan (CC)"]
    D2 --> D3["3. Susun Urutan Pemeriksa (Bottom-Up: Supervisor -> AVP -> VP)"]
    D3 --> D4["4. Tentukan Pejabat Penandatangan Akhir (Direksi / VP)"]
    D4 --> D5["5. Tulis Isi Naskah (Rich Editor / Gambar Sanitized)"]
    D5 --> D6{"Pilih Tindakan Simpan"}

    D6 -- "Simpan Draft" --> E1["Status: DRAFT<br/>(Bisa Diedit Kembali Kapan Saja)"]
    D6 -- "Kirim Naskah" --> E2["Status: MENUNGGU_PERSETUJUAN<br/>(Masuk ke Kotak Proses Pemeriksa Pertama)"]
```

> [!NOTE]
> Pada Surat Keluar dan Memorandum, jika pembuat memilih mode **Backdate** (tanggal lampau), sistem akan memvalidasi sisa kuota penomoran backdate pada unit kerja/divisi terkait sebelum naskah dapat dikirim.

---

## 4. Modul Kotak Proses (Approval Bertingkat & Penandatanganan TTE)

Sesuai jenjang delegasi wewenang di **PT Sang Hyang Seri**, naskah diperiksa secara sekuensial (*hierarchical approval*) sebelum disahkan oleh penandatangan akhir.

```mermaid
flowchart TD
    StartDoc["Naskah Dikirim Pembuat"] --> Step1["Kotak Proses Pemeriksa 1 (Misal: Supervisor/AVP)"]

    Step1 --> Act1{"Pemeriksa 1 Meninjau"}
    Act1 -- "Kembalikan / Revisi" --> Rev1["Kembali ke Pembuat + Catatan Koreksi"]
    Act1 -- "Tolak" --> Reject1["Status: DITOLAK (Naskah Batal/Gugur)"]
    Act1 -- "Setujui" --> CheckNext1{"Apakah Ada Pemeriksa Lanjutan?"}

    CheckNext1 -- "Ada" --> Step2["Kotak Proses Pemeriksa 2 (Misal: VP Unit)"]
    Step2 --> Act2{"Pemeriksa 2 Meninjau"}
    Act2 -- "Revisi" --> Rev1
    Act2 -- "Setujui" --> CheckNext2{"Pemeriksa Berikutnya?"}

    CheckNext1 -- "Tidak Ada" --> SignerStep["Kotak Proses Penandatangan (Direksi / VP Terkait)"]
    CheckNext2 -- "Tidak Ada" --> SignerStep

    SignerStep --> ActSign{"Persetujuan Akhir Penandatangan"}
    ActSign -- "Revisi" --> Rev1
    ActSign -- "Tolak" --> Reject1
    ActSign -- "Tandatangani" --> ProcessTTE["1. Validasi Keamanan (Password/Passphrase)<br/>2. Generate Nomor Surat Otomatis sesuai Format Kode PT SHS<br/>3. Generate QR Code Resmi & Jejak Audit TTE<br/>4. Render PDF Final Bersertifikat (Locked)"]

    ProcessTTE --> FinalState(["Status: FINAL / SELESAI"])
```

---

## 5. Distribusi Otomatis & Rantai Disposisi PT Sang Hyang Seri

Setelah naskah dinas ditandatangani dan berstatus **FINAL / SELESAI**, dokumen secara otomatis didistribusikan ke tujuan dan diarsipkan secara permanen:

```mermaid
flowchart TD
    DocFinal["Naskah Sah Berstatus FINAL / SELESAI"] --> DistEngine["Mesin Distribusi Otomatis SIPADI"]

    DistEngine --> D1["1. Buat Arsip Permanen di tb_arsip_sipadi<br/>(Snapshot Nomenklatur Jabatan PT SHS, Tanggal, & File PDF)"]
    DistEngine --> D2["2. Pasang Hak Akses di tb_arsip_sipadi_akses<br/>(Pembuat, Signer, Penerima = Full; Tembusan = View Only)"]
    DistEngine --> D3["3. Kirim ke Kotak Masuk Penerima Utama PT SHS<br/>(Status: Belum Dibaca)"]
    DistEngine --> D4["4. Kirim ke Kotak Masuk Tembusan (CC)<br/>(Status: Belum Dibaca, Informasi Sah)"]

    D3 --> OpenDoc["Penerima Utama Membuka Dokumen"]
    OpenDoc --> MarkRead["Status Berubah: Sudah Dibaca"]
    MarkRead --> ActionChoice{"Tindak Lanjut Dokumen?"}

    ActionChoice -- "Arsipkan Saja" --> DoneInbox["Selesai (Tersimpan di Kotak Masuk)"]
    ActionChoice -- "Disposisikan ke Bawahan" --> FormDisposisi["Buat Lembar Disposisi PT SHS"]

    FormDisposisi --> DispProcess["1. Pilih Pejabat / Staf Bawahan<br/>2. Tentukan Sifat Disposisi & Instruksi Tindakan<br/>3. Tentukan Batas Waktu Penyelesaian (Tenggat)<br/>4. Unggah Lampiran Pendukung Tambahan"]
    DispProcess --> SendDisp["Kirim Disposisi"]
    SendDisp --> SubInbox["Masuk ke Kotak Masuk Disposisi Bawahan"]
    SubInbox --> TrackingTree["Riwayat Pelacakan Terupdate (Tracking Tree / Timeline)"]
```

---

## 6. Modul Pembatalan Dokumen Resmi (Batal)

Dalam kondisi naskah dinas resmi yang telah beredar di lingkungan PT Sang Hyang Seri memerlukan pembatalan resmi:

```mermaid
flowchart TD
    A["Permohonan Pembatalan Dokumen Sah"] --> B{"Verifikasi Wewenang Pemohon"}
    B -- "Tidak Berwenang" --> Block["Akses Ditolak (403 Forbidden)"]
    B -- "Berwenang (Signer Dokumen / Super Admin)" --> C["Form Pembatalan Naskah Resmi PT SHS"]

    C --> D["Input Alasan Pembatalan Kedinasan & Password"]
    D --> E["Sistem Memproses Pembatalan Resmi:"]
    
    E --> E1["1. Status Dokumen Berubah: BATAL"]
    E --> E2["2. Berkas PDF Diberi Tanda/Watermark 'DIBATALKAN'"]
    E --> E3["3. Notifikasi Otomatis Terkirim ke Seluruh Penerima & Tembusan"]
    E --> E4["4. Riwayat Arsip Dikunci dengan Status Pembatalan"]
    E --> E5["5. Nomor Surat Tidak Dapat Dipakai Ulang (Integritas Arsip Terjaga)"]
```

---

## 7. Modul Kuota Backdate (Tata Kelola Tanggal Lampau)

Dikelola secara terpusat oleh **PIC Backdate PT Sang Hyang Seri** untuk memastikan penomoran tanggal mundur tetap terkendali dan tidak disalahgunakan:

```mermaid
flowchart TD
    A["PIC Backdate Mengakses Modul Kuota"] --> B{"Pilih Modul Naskah Target"}
    B -- "Memorandum" --> C1["Alokasi Kuota Memo per Divisi/Unit PT SHS"]
    B -- "Surat Keluar" --> C2["Alokasi Kuota Surat Keluar per Divisi/Unit PT SHS"]
    B -- "Surat Masuk" --> C3["Alokasi Kuota Surat Masuk per Divisi/Unit PT SHS"]

    C1 & C2 & C3 --> D["Tetapkan Parameter: Divisi, Jumlah Kuota Nomor, Batas Tanggal"]
    D --> E["Karyawan Divisi Terkait Membuat Naskah Backdate"]
    E --> F{"Validasi Kuota saat Pengiriman Naskah"}
    F -- "Kuota Masih Ada" --> G["Naskah Diterbitkan & Sisa Kuota Terpotong Otomatis"]
    F -- "Kuota Kosong / Habis" --> H["Pengiriman Ditolak Sistem: Kuota Backdate Tidak Tersedia"]
```

---

## 8. Modul Arsip Digital PT Sang Hyang Seri (`/arsip/sipadi`)

Arsip SIPADI dikelompokkan berdasarkan **Direktorat di lingkungan PT Sang Hyang Seri** (Direktorat Utama, Direktorat Keuangan & Manajemen Risiko / SDM, Direktorat Operasi & Komersial, dll.) dengan kontrol keamanan berlapis:

```mermaid
flowchart TD
    A["Pengguna Membuka Menu Arsip SIPADI (/arsip/sipadi)"] --> B{"Pemeriksaan Identitas & Peran"}

    B -- "Super Admin ATAU PIC Backdate PT SHS" --> C["Bypass Akses: Tampilkan Seluruh Folder & Arsip Semua Direktorat"]
    B -- "Sekretaris Direksi / Pejabat" --> D["Tampilkan Folder & Arsip Pribadi + Pejabat yang Didampingi"]
    B -- "Karyawan Biasa" --> E["Filter Ketat: Hanya Dokumen yang Terdaftar di tb_arsip_sipadi_akses"]

    C & D & E --> F["Pengguna Memilih Dokumen & Klik Tombol 'Lihat'"]
    F --> G["Muncul Modal Verifikasi Password Akun"]

    G --> H{"Evaluasi Izin Unduh (can_download)"}
    H -- "Super Admin / PIC Backdate / Pembuat / Penerima Utama" --> I1["Tampilkan Tombol: Preview Dokumen & Download Dokumen / ZIP"]
    H -- "Tembusan (CC)" --> I2["Tampilkan Tombol: Preview Dokumen SAJA<br/>(Tombol Download Disembunyikan Otomatis)"]

    I1 & I2 --> J["Pengguna Memasukkan Password Akun"]
    J --> K{"Validasi Password"}
    K -- "Salah" --> L["Gagal: Password Tidak Valid & Dicatat pada Audit Log"]
    K -- "Benar" --> M["Buka Tampilan File / Jalankan Unduhan & Catat Audit Log Berhasil"]
```

---

## 9. Matriks Hak Akses Pengguna PT Sang Hyang Seri (RBAC Matrix)

| Modul / Menu | Staf / Pelaksana | Sekretaris | Pejabat Penandatangan | PIC Backdate PT SHS | Super Admin |
| :--- | :---: | :---: | :---: | :---: | :---: |
| **Rekam Memo / Surat Keluar** | Ya | Ya | Ya | Ya | Ya |
| **Rekam Surat Masuk (Eksternal)** | Tidak | **Ya** | Tidak | **Ya** | Ya |
| **Kotak Proses: Pemeriksaan** | Jika Ditunjuk | Jika Ditunjuk | Jika Ditunjuk | Jika Ditunjuk | Audit/Monitor |
| **Kotak Proses: TTE / Finalisasi** | Tidak | Tidak | **Ya (Sesuai SK)** | Tidak | Bypass/Audit |
| **Kotak Masuk & Disposisi** | Ya (Pribadi) | Ya (+ Atasan) | Ya (Pribadi) | Ya (Pribadi) | Seluruh Disposisi |
| **Kelola Kuota Backdate** | Tidak | Tidak | Tidak | **Ya (Penuh)** | Ya (Penuh) |
| **Arsip: Dokumen Pribadi** | Preview & Download | Preview & Download | Preview & Download | Preview & Download | Preview & Download |
| **Arsip: Status Tembusan (CC)** | **Preview Saja** | **Preview Saja** | **Preview Saja** | Preview & Download | Preview & Download |
| **Arsip: Lintas Seluruh Direktorat** | Tidak | Tidak | Tidak | **Ya (Read All)** | **Ya (Read All)** |
| **Master Data (User/Jabatan)** | Tidak | Tidak | Tidak | Tidak | **Ya (Penuh)** |

---

## 10. Prinsip Integritas Dokumen & Snapshot Arsip
Sesuai kepatuhan hukum kearsipan BUMN di **PT Sang Hyang Seri**:
1. **Historical Snapshot**: Ketika terjadi mutasi, promosi, atau perubahan nomenklatur jabatan (SK penataan organisasi), naskah dinas masa lampau **tidak mengalami perubahan surut (*retroactive change*)**. Nama jabatan pada naskah masa lampau tetap tercatat otentik sesuai jabatannya saat naskah diterbitkan.
2. **Kerahasiaan Dokumen Tembusan**: Pihak tembusan hanya diberikan hak *preview* di layar guna mencegah penyebaran atau pencetakan fisik file secara bebas tanpa wewenang penerima utama.
3. **Akuntabilitas & Audit Trail**: Setiap aktivitas pembacaan, pengunduhan dokumen, disposisi, hingga pembatalan tercatat secara permanen di dalam tabel log sistem (`tb_arsip_access_log`).
