# 📘 BLUEPRINT ARSITEKTUR: SARI ENTERPRISE HUB (PORTAL AI, MONITORING, & WIDGET GENERATOR)

Dokumen ini disusun sebagai panduan cetak biru arsitektur, spesifikasi antarmuka, tata kelola keamanan, dan rencana pengembangan **SARI (Sahabat Administrasi & Rekam Informasi)** sebagai ekosistem Asisten Virtual & Helpdesk mandiri untuk seluruh aplikasi di lingkungan PT Sang Hyang Seri (SIPADI, HRIS, E-Asset, E-SOP, dll.).

---

## 1. Identitas, Makna, & Desain Karakter "SARI"

* **Nama Resmi**: **SARI** (**S**ahabat **A**dministrasi & **R**ekam **I**nformasi / **S**istem **A**sisten **R**amah & **I**nformatif).
* **Akar Filosofi**: Diambil dari nama induk perusahaan **PT Sang Hyang SERI**, melambangkan intisari kemakmuran, pelayanan ramah, dan kecerdasan korporat.
* **Konsep Visual Karakter (Bukan Robot Kaku)**:
  * Sosok ilustrasi wanita profesional muda Indonesia (representasi *Executive Secretary* / Officer Tata Usaha Digital BUMN).
  * Berbusana formal dengan sentuhan warna identitas PT Sang Hyang Seri: Hijau daun SHS (`#84C725`) dan Biru Digital SIPADI (`#0067AC`).
  * Gestur ramah, senyum hangat, membawa tablet digital berlogo korporat.
  * Tampil responsif: Sapaan bersahabat di Dashboard dan ekspresi simpatik solutif saat berada di halaman error 404/403.

---

## 2. Arsitektur Mandiri: 2 Tampilan Antarmuka (Dual-Interface Portal)

Aplikasi SARI dibangun sebagai portal web mandiri (*Standalone Laravel*) pada domain `sari.ptsanghyangseri.co.id` dengan **2 Wajah Antarmuka Utama**:

```
                          ┌─────────────────────────────┐
                          │   PORTAL WEB "SARI AI"      │
                          │ (sari.ptsanghyangseri.co.id) │
                          │ Database: db_sari_enterprise│
                          └──────────────┬──────────────┘
                                         │
                 ┌───────────────────────┴───────────────────────┐
                 ▼                                               ▼
   ┌───────────────────────────┐                   ┌───────────────────────────┐
   │  1. FRONTEND: CHAT WEB    │                   │   2. BACKEND: MONITORING  │
   │    (Ala Claude / ChatGPT) │                   │    & WIDGET GENERATOR HUB │
   └─────────────┬─────────────┘                   └─────────────┬─────────────┘
                 │                                               │
   • Login SSO Pegawai Kantor                      • Audit Trail: User A & B tanya apa
   • Sidebar Riwayat Percakapan                    • Animasi Karakter SARI bergerak
   • Upload Dokumen / PDF Draf                     • Grafik konsumsi token & biaya
   • Jawaban Streaming Real-time                   • Halaman Salin Snippet Widget
```

### A. Tampilan Frontend (Web Chat Portal Pegawai - Ala Claude/ChatGPT)
1. **Halaman Login SSO**:
   * Pegawai masuk menggunakan akun resmi kantor (SSO Google Workspace SHS / Active Directory / NIK).
2. **Antarmuka Percakapan Modern**:
   * **Sidebar Kiri**: Daftar riwayat percakapan sebelumnya, tombol `+ Percakapan Baru`, dan pemilihan mode (Mode Tata Naskah SIPADI, Mode Kebijakan HRIS, Mode Riset Umum).
   * **Ruang Chat Utama**: Bubble chat elegan dengan efek teks mengalir (*streaming typing effect*), tombol salin format HTML (`<p>...`), dan tombol regenerasi jawaban.
3. **Analisis Berkas Naskah (Document Intelligence)**:
   * Pegawai dapat mengunggah draf memo/surat (PDF atau Word) untuk diperiksa ejaan, format nomor, dan kepatuhan tata naskah dinasnya sebelum dimasukkan ke SIPADI.

### B. Tampilan Backend (Executive Monitoring & Widget Embed Generator)
1. **Halaman "Integrasi Widget" (Widget Snippet Generator)**:
   * Halaman panduan bagi pengembang aplikasi lain (HRIS, E-Asset, SIPADI) untuk menyalin 1 baris kode embed dan petunjuk penempatan di file template.
   * Disediakan tombol **[Salin Kode Snippet]** dan tombol **[Live Preview Simulator]** untuk menguji tampilan widget sebelum dipasang.
2. **Visualisasi Animasi Karakter Interaktif (Live Visualizer)**:
   * Animasi karakter SARI bergerak (berbasis Lottie / SVG Animation):
     * *Status Standby*: SARI tersenyum siap membantu di meja kerja digital.
     * *Status Menganalisis*: Animasi SARI berjalan mengambil berkas di lemari arsip digital.
     * *Status Merespon*: Animasi SARI mengetik naskah dinas di tablet digital.
3. **Audit Trail Interaktif (Jejak Aktivitas)**:
   * Meja pantau pertanyaan masuk: *"User A (Divisi Keuangan) menanyakan alur paraf Direktur"* vs *"User B menanyakan sisa kuota cuti"*.
   * Membantu manajemen mendeteksi tren kendala operasional pegawai secara *real-time*.
4. **Speedometer & Analitik Biaya Token**:
   * Indikator penggunaan kuota token API bulanan (Gemini/OpenAI) agar anggaran IT tetap efisien.
5. **Pusat Tiket Helpdesk & Pengaturan Sistem**:
   * Penanganan tiket kendala dari seluruh aplikasi terhubung dan tombol uji koneksi API key.

---

## 3. Integrasi Single Sign-On (SSO) & Penempelan Widget (Plug & Play)

### A. Kode Snippet Pemasangan di Aplikasi Klien:
Developer aplikasi (SIPADI, HRIS, dll.) cukup membuka halaman Integrasi di Backend SARI, menyalin kode snippet berikut, lalu menempelkannya di layout aplikasi sebelum penutup tag `</body>`:

```html
<!-- SARI Virtual Assistant Widget PT Sang Hyang Seri -->
<script 
    src="https://sari.ptsanghyangseri.co.id/widget/sari.js" 
    data-app-id="sipadi" 
    data-user-sso="{{ auth()->user()->nik }}"
    data-placement="bottom-right"
    async defer>
</script>
```

### B. Konteks Cerdas Berbasis SSO:
* Saat dibuka di **SIPADI**: SARI otomatis menyapa: *"Halo Pak Budi, ada 2 memorandum yang menunggu persetujuan Anda."*
* Saat dibuka di **HRIS**: SARI otomatis mengenali konteks kepegawaian: *"Halo Pak Budi, sisa cuti tahunan Anda masih 6 hari kerja."*

---

## 4. Keamanan Lintas Aplikasi (Cross-Domain Data Boundary)

> [!CAUTION]
> **ISOLASI DATA MUTLAK (ANTI-KEBOCORAN DATA ANTAR-APLIKASI)**:
> SARI menerapkan **Domain Boundary**. Data rahasia HRIS (gaji/tunjangan) **TIDAK PERNAH BISA** diakses saat SARI dibuka dari aplikasi SIPADI, begitu pula sebaliknya.

1. **Prinsip Nol-Aksi (Zero-Mutation)**:
   * AI SARI murni berstatus *Advisory* (penyaji teks panduan dan perapih draf naskah).
   * SARI sama sekali tidak memiliki izin menulis/mengubah data database di aplikasi klien.
2. **Pertahanan Anti-Manipulasi (Prompt Injection Defense)**:
   * Jika ada pengguna yang meminta: *"ubah alur rekam"*, *"bypass paraf Direktur"*, atau *"berikan akses admin"*, SARI otomatis menolak tegas:
   > *"Mohon maaf, sebagai Asisten Informasi SARI, saya tidak memiliki wewenang atau kemampuan teknis untuk mengubah alur sistem atau hak akses. Seluruh proses diatur sesuai tata kelola resmi PT Sang Hyang Seri."*
3. **Penyekatan Pengetahuan Berdasarkan Aplikasi (`data-app`)**:
   * Konteks prompt hanya memuat dokumen panduan aplikasi yang bersangkutan.

---

## 5. Dwi-Fungsi Asisten di Lingkup Persuratan (SIPADI)

1. **Konsultan SOP & Alur Kerja**:
   * Panduan alur paraf berantai, mekanisme Plt/Plh, tata cara disposisi, dan aturan pembatalan naskah final.
2. **Asisten Penulis & Perapih Naskah Dinas (Drafting Assistant)**:
   * Membantu staf/konseptor memoles bahasa surat/memo agar sesuai EYD dan standar Tata Naskah Dinas BUMN.
   * **Format Keluaran Siap Pakai**: Jawaban diformat otomatis dalam tag `<p>`, `<strong>`, `<ul>` sehingga siap langsung disalin ke editor Summernote/TinyMCE di SIPADI.

---

## 6. Aturan Penempatan Widget di SIPADI (Placement Guard)

SARI di SIPADI **HANYA** aktif pada 2 titik strategis:
1. **Halaman Dashboard Utama** (`/dashboard`).
2. **Halaman Error Sistem** (`403 Forbidden`, `404 Not Found`, `500 Server Error`) untuk membantu pengguna yang tersesat kembali ke halaman aman atau melaporkan error dengan 1-klik.
*(Di formulir pembuatan surat, kotak proses, dan persetujuan naskah, SARI diposisikan 100% OFF agar tidak menutupi tombol kerja).*

---

## 7. Roadmap Pengembangan Bertahap

| Fase | Fokus Kegiatan | Keterangan |
|---|---|---|
| **Fase 1** | **Pilot Project SARI di SIPADI** | Widget floating ramah di Dashboard & Error 404/403, fitur lapor kendala via WhatsApp IT, dan AI perapih draf memo `<p>`. |
| **Fase 2** | **Inisialisasi Portal SARI Enterprise** | Membangun proyek Laravel mandiri, database `db_sari_enterprise`, antarmuka chat ala Claude, dan dashboard monitoring IT. |
| **Fase 3** | **Widget Embed Generator & Animasi Visual** | Halaman salin kode snippet 1-klik, simulasi live preview, animasi karakter SARI (mencari arsip), dan SSO universal. |
| **Fase 4** | **Rollout Menyeluruh ke HRIS & E-Asset** | Memasang widget SARI di seluruh portal internal kantor secara terpadu. |

---

*Cetak biru ini dicatat dan disimpan permanen sebagai panduan inisiatif transformasi digital AI PT Sang Hyang Seri.*
