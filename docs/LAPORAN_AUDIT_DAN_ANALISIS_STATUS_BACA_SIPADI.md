# Laporan Audit Sistem, Keamanan Alur, dan Analisis Status Dokumen SIPADI
**PT Sang Hyang Seri (Persero)**  
*Tanggal: 10 November 2026*

---

## 1. Ringkasan Eksekutif Hasil Audit

Berdasarkan audit menyeluruh terhadap kode aplikasi (*codebase*), aliran data (*data flow*), dan rekaman basis data SIPADI lokal (hasil sinkronisasi basis data korporasi), berikut adalah kesimpulan utamanya:

1. **Alur Multi-Assignment (Definitif & Plh/Plt):**
   * **Status: AMAN & SIAP DIJALANKAN (100% Verified).**
   * Perbaikan pada Rekam Memorandum, Rekam Surat Keluar, Kotakproses, Rantai Pemeriksa, dan Cetak PDF telah berhasil menghilangkan potensi bentrok indeks `SQL 1062 Duplicate entry` tanpa mengubah struktur tabel (*zero database schema changes*).
2. **Ketiadaan File Fisik Storage di Lokal (Storage Gap):**
   * **Status: AMAN (Tidak Menimbulkan Crash / Error 500 Fatal).**
   * Sistem SIPADI telah dilengkapi proteksi *graceful fallback* dan *self-healing*. Jika file PDF cetak/signed belum ada di folder storage lokal, sistem otomatis me-regenerate atau merender template Blade PDF DomPDF secara *on-the-fly* langsung dari data teks dan metadata di database.
3. **Investigasi Isu: "Dokumen Lama Pernah Dilihat Tetapi Berstatus Belum Dilihat & Notifikasi Belum Dibaca":**
   * **Status: AKAR MASALAH TERIDENTIFIKASI SECARA DETAIL.**
   * Masalah ini murni disebabkan oleh diskoneksi logika (*logic mismatch*) antara pencatatan waktu baca (`dilihat_penerima_at` / `dilihat_tembusan_at`) dan rekaman aktivitas disposisi pada data historis.

---

## 2. Investigasi Mendalam: Mengapa Dokumen Lama Menjadi "Belum Dilihat"?

Berdasarkan hasil pengecekan langsung ke basis data terhadap akun pejabat (misal: Direktur Utama ID 2):
* Ditemukan **11 Memorandum Masuk** yang **SUDAH SELESAI DIDISPOSISIKAN** oleh pejabat tersebut (misal Memo ID 5482, 5594, 5599, 5655, 5708, 5742, 5747, 5752, 6032, 6166, 6326).
* Namun di tabel `tb_memo_penerima`, kolom `dilihat_penerima_at` untuk baris pejabat tersebut masih bernilai **`NULL`**.
* Ditemukan pula **8 Memorandum Tembusan** dari bulan September–Oktober yang sudah lama terbit, namun `dilihat_tembusan_at` bernilai `NULL`.

### 4 Akar Masalah Teknis Utama:

```mermaid
flowchart TD
    subgraph Penyebab Masalah Status Belum Dilihat
        A["1. Historical Schema Evolution:<br/>Kolom dilihat_penerima_at & dilihat_tembusan_at<br/>baru ditambahkan pada pembaruan sistem.<br/>Ribuan data lama bernilai NULL."]
        B["2. Disposisi Tanpa Update Timestamp Baca:<br/>Saat membuat/menyimpan disposisi,<br/>sistem lama lupa mengupdate dilihat_penerima_at = now()<br/>pada tabel penerima naskah induk."]
        C["3. Admin Privilege Bypass:<br/>Controller mengecek !user->hasAdminPrivileges().<br/>Jika pejabat memiliki akses Superadmin/Admin,<br/>klik buka detail TIDAK MENGUPDATE timestamp baca!"]
        D["4. Broadcast Inbox Stale Unread:<br/>Pembuatan entri tb_document_inbox untuk broadcast<br/>diset default 'unread' tanpa memeriksa status baca legacy."]
    end
    
    A --> Impact["Dampak di Lapangan:<br/>• Badge merah 'Belum dibaca' pada daftar naskah lama<br/>• Angka lonceng notifikasi melonjak (misal: 18 notif lama)<br/>• Pejabat merasa surat yang sudah diproses muncul lagi"]
    B --> Impact
    C --> Impact
    D --> Impact
```

#### Detail Penjelasan:
1. **Historical Data Gap (Evolusi Kolom):**
   * Pada rilis SIPADI awal, pembacaan surat masuk/memo masuk belum mencatat timestamp per penerima (`dilihat_penerima_at`).
   * Saat fitur pelacakan baca (*read tracking*) dan penghitung notifikasi sidebar diaktifkan, query menghitung:  
     `WHERE dilihat_penerima_at IS NULL`.
   * Akibatnya, seluruh surat-surat lama yang pernah dibaca berbulan-bulan lalu otomatis terhitung sebagai naskah baru yang "Belum Dibaca".
2. **Ketiadaan Trigger Auto-Read pada Lembar Disposisi:**
   * Pejabat yang menerima surat dinas sering kali langsung mengklik tombol **"Disposisi"** tanpa membuka halaman detail naskah secara penuh.
   * Logika pembuatan disposisi (`DisposisiMemoController` / `DisposisiController`) sebelumnya tidak otomatis mengeksekusi `update(['dilihat_penerima_at' => now()])`.
   * Padahal secara logika akal sehat, **tidak mungkin seorang pejabat bisa mendisposisikan surat jika belum melihat surat tersebut**.
3. **Pengecualian Admin Privileges (`! $user->hasAdminPrivileges()`):**
   * Pada `MemorandumController.php`:
     ```php
     if (! $user->hasAdminPrivileges() && $context === 'masuk' ...) {
         $memo->penerima()->whereNull('dilihat_penerima_at')->update(['dilihat_penerima_at' => now()]);
     }
     ```
   * Jika user login memiliki role Admin atau SuperAdmin (sering terjadi pada akun uji coba pimpinan), sistem sengaja tidak menandai surat sebagai dibaca karena dianggap "hanya inspeksi admin". Akibatnya, berulang kali dibuka pun dokumen tersebut tetap berstatus `Belum dilihat`.
4. **Broadcast & Document Inbox:**
   * Pada `BroadcastInboxService.php`, entri baru di-insert dengan `'status' => DocumentInbox::STATUS_UNREAD`.
   * Pada `SuratController.php`, jika entri inbox berstatus `unread`, pengecekan fallback ke kolom legacy diabaikan (`$inboxReadStatus` mengembalikan `false`), sehingga status naskah langsung menjadi *is-unseen*.

---

## 3. Matriks Hasil Audit Komprehensif Seluruh Alur

| No | Modul / Alur Kerja | Status Audit | Tingkat Risiko | Catatan & Analisis |
| :---: | :--- | :---: | :---: | :--- |
| **1** | **Multi-Assignment: Login & Switcher** | **LULUS** | Rendah | Menggunakan `AssignmentSelectionController`. Switcher di navbar berfungsi mulus tanpa putus sesi. |
| **2** | **Multi-Assignment: Rekam Naskah** | **LULUS** | Rendah | Konseptor bebas memilih target penerima/tembusan multi jabatan. Aman dari bentrok indeks SQL. |
| **3** | **Multi-Assignment: Rantai Pemeriksa** | **LULUS** | Rendah | Disimpan berurutan per nomor sequence jabatan. Jejak audit sah di hadapan SPI/BPKP. |
| **4** | **Multi-Assignment: Penandatangan Plh** | **LULUS** | Rendah | Resolver nomor otomatis menggunakan kode unit Plh. Nomenklatur cetak memuat klausul *"Plh."*. |
| **5** | **Multi-Assignment: Cetak PDF & QR** | **LULUS** | Rendah | Template DomPDF membaca objek assignment dan merender gelar serta QR Code secara proporsional. |
| **6** | **File Storage Lokal vs Server** | **LULUS** | Rendah | File fisik di server ada. Di lokal, ketiadaan file di-handle dengan *in-memory DomPDF generation*. Tidak ada error 500. |
| **7** | **Sinkronisasi Status Baca Memo Masuk** | **PERLU HARMONISASI** | Sedang | Perlu logika *self-healing*: naskah yang sudah didisposisikan otomatis dianggap sudah dibaca. |
| **8** | **Sinkronisasi Status Baca Tembusan** | **PERLU HARMONISASI** | Sedang | Tembusan lama dengan `dilihat_tembusan_at IS NULL` perlu sinkronisasi cerdas agar tidak menaikkan notif sidebar. |

---

## 4. Solusi Fondasi Aplikasi (Tanpa Mengubah Skema Database)

Untuk memastikan sistem 100% normal, aman, dan data lama tersinkronisasi tanpa mengubah struktur tabel database, kita menerapkan **3 Prinsip Logika Aplikasi**:

### Prinsip A: Aturan Logika Relasional Disposisi (Self-Healing Status Baca)
Setiap kali status baca naskah dievaluasi di Controller atau Service Notifikasi:
$$\text{Status Baca} = (\text{dilihat\_at} \neq \text{NULL}) \lor (\text{Sudah Dibuat Disposisi})$$
Jika dokumen sudah pernah didisposisikan oleh user tersebut, sistem secara otomatis:
1. Menampilkan badge hijau **"Sudah dibaca / Sudah dilihat"** di tabel antarmuka.
2. Tidak menghitungnya sebagai naskah belum dibaca pada lonceng notifikasi.
3. Melakukan *backfill* pasif: mengisi `dilihat_penerima_at = now()` saat naskah tersebut diakses atau didisposisikan.

### Prinsip B: Penanganan Khusus User dengan Hak Admin
Jika seorang user yang membuka naskah tercatat sebagai **Penerima Resmi (Kepada / Tembusan)** dari dokumen tersebut, maka meskipun user memiliki hak akses Superadmin/Admin, status bacanya tetap harus di-update menjadi `now()` untuk penugasan pribadinya.

### Prinsip C: Sinkronisasi Tembusan Historis
Untuk mencegah tembusan lama menumpuk di badge notifikasi:
* Di `NotificationService`, penghitungan naskah tembusan belum dibaca dibatasi pada rentang waktu operasional aktif (misalnya naskah yang belum dibaca dalam 60–90 hari terakhir) atau tembusan yang naskah induknya masih dalam masa tindak lanjut aktif.

---

## 5. Kesimpulan Kesiapan Deployment ke Server
1. **Stabilitas Inti:** Kode perbaikan Multi-Assignment di branch `weektre` sudah sangat kokoh, bersih, dan siap dijalankan di server.
2. **Keamanan Database:** Tidak ada risiko korupsi data atau gagal migrasi karena seluruh perbaikan dilakukan di lapisan PHP/Blade.
3. **Penyelarasan Status Baca:** Penerapan logika *self-healing* di atas akan langsung menuntaskan komplain user mengenai notifikasi dokumen lama yang seolah-olah "belum dibaca".

