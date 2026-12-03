# PANDUAN RESMI ALUR PEMBATALAN DOKUMEN SIPADI
## (Surat Keluar & Memorandum: Pra-Final dan Pasca-Final)

**Dokumen Kontrol:**  
- **Sistem:** SIPADI (Sistem Informasi Pengelolaan Arsip & Dokumen Digital) - PT Sang Hyang Seri  
- **Klasifikasi:** Standard Operating Procedure (SOP) & Logic Architecture  
- **Versi:** 2.0.0 (Penyelarasan Hak Konseptor, Pembatasan Superadmin, & Eliminasi Deadlock Finalisasi)  
- **Tanggal Efektif:** 10 November 2026  

---

## 1. PRINSIP DASAR TATA KELOLA (GOVERNANCE PRINCIPLE)

Dalam tata naskah dinas kedinasan modern PT Sang Hyang Seri, pembatalan dokumen tunduk pada prinsip pemisahan wewenang (*Separation of Duties*) yang ketat:

1. **Wewenang Substantif Pejabat Struktural:**
   - Hak menyetujui (*Approve*) naskah adalah wewenang mutlak Pejabat Pemeriksa yang ditugaskan.
   - Hak menandatangani (*Sign/TTD*) naskah adalah wewenang hukum Pejabat Penandatangan (Direksi, Kepala Divisi, General Manager).
   - Hak mendisposisikan surat adalah wewenang pejabat penerima naskah dinas.
2. **Peran Pengawasan & Pembatasan Superadmin:**
   - **Superadmin BUKAN pejabat substantif.** Superadmin **DILARANG** melakukan tindakan persetujuan (*Approve*), penandatanganan (*Sign*), atau pembuatan disposisi atas nama pejabat lain (tampilan untuk Superadmin berstatus **READ-ONLY / Hanya Pantau**).
   - **Satu-satunya tindakan intervensi administratif aktif yang diizinkan bagi Superadmin adalah MEMBATALKAN DOKUMEN** apabila naskah dinas tersebut terbukti salah alur, salah tujuan, atau cacat administrasi demi melindungi integritas sistem.
3. **Kedaulatan Konseptor / Pembuat Naskah:**
   - Konseptor memiliki kedaulatan atas naskah yang dibuatnya. Jika terdapat kekeliruan isi, konseptor berhak membatalkan naskah miliknya baik di tahap **Pra-Final** (Draft, Persetujuan, Finalisasi) maupun **Pasca-Final** (setelah terbit).
4. **Proteksi Admin PIC Operasional (Level 3):**
   - Admin biasa dilarang keras melakukan aksi pembatalan untuk mencegah manipulasi atau *human error*.

---

## 2. MATRIKS HAK AKSES PEMBATALAN DOKUMEN

| Tahap Dokumen | Status Siklus Dokumen | Konseptor (Pembuat) | Superadmin (Role 1) | Pemeriksa Aktif | Penandatangan | Admin PIC (Role 3) / User Lain |
| :--- | :--- | :---: | :---: | :---: | :---: | :---: |
| **Pra-Final (Awal)** | `draft`, `revisi` | **BISA** | **BISA** | - | - | **DILARANG** |
| **Pra-Final (Pemeriksaan)** | `menunggu_persetujuan` | **BISA** | **BISA** | **BISA** *(via modal periksa)* | - | **DILARANG** |
| **Pra-Final (Penandatanganan)** | `menunggu_ttd` | **BISA** | **BISA** | - | **BISA** *(via modal TTD)* | **DILARANG** |
| **Pra-Final (Finalisasi)** | `menunggu_ttd_asli`, `finalisasi` | **BISA** | **BISA** | - | **BISA** | **DILARANG** |
| **Pasca-Final (Terbit/Selesai)** | `selesai` | **BISA** *(Wajib Alasan)* | **BISA** *(Wajib Alasan)* | - | **BISA** *(Wajib Alasan)* | **DILARANG** |
| **Dokumen Dibatalkan** | `batal`, `dibatalkan` | Terkunci | Terkunci | Terkunci | Terkunci | Terkunci |

> [!IMPORTANT]
> **Superadmin Security Lock:**  
> Ketika Superadmin membuka naskah dinas milik orang lain:
> - Tombol `Setujui`, `Kembali ke Pembuat`, `Tandatangani`, dan `Buat Disposisi` **TIDAK AKAN DITAMPILKAN** (100% Read-Only).
> - Hanya tombol **`Batalkan Dokumen`** yang aktif ditampilkan.

---

## 3. FLOWCHART SISTEM PEMBATALAN DOKUMEN

### Flowchart 1: Logika Pemilahan Hak Batal (Pra-Final & Pasca-Final)

```mermaid
flowchart TD
    Start(["User Membuka Detail Naskah (Memo / Surat Keluar)"]) --> CheckStatus{"Status Dokumen?"}

    CheckStatus -- "Pra-Final\n(draft, revisi, menunggu_persetujuan,\nmenunggu_ttd, finalisasi)" --> CheckPraFinalRole{"Siapa User Login?"}
    
    CheckPraFinalRole -- "Konseptor (pembuat_id == user_id)" --> ShowPraFinalBtn["Tampilkan Tombol: 'Batalkan Memo / Surat'"]
    CheckPraFinalRole -- "Superadmin (isSuperAdmin == true)" --> SuperAdminLock["Kunci Semua Tombol Persetujuan / TTD (Read-Only)"]
    SuperAdminLock --> ShowPraFinalBtn
    CheckPraFinalRole -- "Pemeriksa Aktif (sedang gilirannya)" --> ShowPemeriksaAction["Tampilkan: 'Setujui', 'Kembali', 'Batalkan'"]
    CheckPraFinalRole -- "Penandatangan Dokumen" --> ShowSignerAction["Tampilkan: 'Setujui TTD', 'Kembali', 'Batalkan'"]
    CheckPraFinalRole -- "Lainnya / Admin PIC" --> HideAllCancel["Sembunyikan Tombol Batal (Hanya Pantau)"]

    CheckStatus -- "Pasca-Final\n(selesai / terbit)" --> CheckFinalRole{"Siapa User Login?"}

    CheckFinalRole -- "Konseptor OR Superadmin OR Penandatangan" --> ShowFinalCancelBtn["Tampilkan Tombol: 'Batalkan Dokumen (Final)'"]
    CheckFinalRole -- "Lainnya / Penerima / Tembusan / PIC" --> HideFinalCancelBtn["Sembunyikan Tombol Batalkan Dokumen"]

    ShowPraFinalBtn --> ClickBatalPra["Klik Tombol Batal & Masukkan Alasan (Opsional)"]
    ClickBatalPra --> ExecutePraFinal["Eksekusi Pembatalan Pra-Final:
    1. Update status naskah -> 'batal'
    2. Batalkan seluruh pending approval
    3. Hapus notifikasi approval dari navbar pemeriksa
    4. Simpan riwayat alasan batal"]

    ShowFinalCancelBtn --> ClickBatalFinal["Klik Tombol Batal & Wajib Masukkan Alasan Kedinasan"]
    ClickBatalFinal --> ExecutePascaFinal["Eksekusi Pembatalan Pasca-Final:
    1. Update status naskah -> 'dibatalkan'
    2. Catat dibatalkan_oleh & dibatalkan_pada
    3. Freeze distribusi: tandai read di inbox & surutkan lonceng
    4. Matikan aksi penerima: tombol disposisi jadi tanda larangan (fa-ban)
    5. Kunci status arsip di tb_arsip_sipadi -> 'dibatalkan'
    6. Update portal verifikasi publik QR Code -> Dibatalkan Resmi"]
```

---

### Flowchart 2: Transisi State Dokumen Saat Dibatalkan

```mermaid
stateDiagram-v2
    [*] --> Draft: Konseptor Membuat Naskah
    Draft --> MenungguPersetujuan: Dikirim ke Pemeriksa
    MenungguPersetujuan --> MenungguTTD: Disetujui Seluruh Pemeriksa
    MenungguTTD --> Finalisasi: Disetujui TTD
    Finalisasi --> Selesai: Nomor Resmi Terbit & Terdistribusi

    Draft --> Batal: Dibatalkan Konseptor / Superadmin
    MenungguPersetujuan --> Batal: Dibatalkan Konseptor / Superadmin / Pemeriksa
    MenungguTTD --> Batal: Dibatalkan Konseptor / Superadmin / Penandatangan
    Finalisasi --> Batal: Dibatalkan Konseptor / Superadmin

    Selesai --> Dibatalkan: Dibatalkan Pasca-Final oleh Konseptor / Superadmin / Penandatangan (Wajib Alasan)
    
    Batal --> [*]: Selesai Siklus (Arsip Tidak Terbit)
    Dibatalkan --> [*]: Selesai Siklus (Arsip Dikunci Batal, QR Merah)
```

---

## 4. RENCANA SUSUNAN IMPLEMENTASI KODE

Untuk mengimplementasikan alur di atas secara bersih dan tanpa migrasi database:

### Langkah 1: Penyelarasan Policy & Service Backend
1. **[`app/Services/SuratKeluar/SuratKeluarCancellationPolicy.php`](file:///e:/Local/SIPADI/app/Services/SuratKeluar/SuratKeluarCancellationPolicy.php):**
   - Menambahkan pengecekan `$user->isSuperAdmin()` pada semua status pra-final.
   - Mengizinkan pembatalan pada status `menunggu_ttd_asli` dan `finalisasi` untuk Konseptor dan Superadmin.
2. **[`app/Http/Controllers/Kotakproses/MemorandumController.php`](file:///e:/Local/SIPADI/app/Http/Controllers/Kotakproses/MemorandumController.php):**
   - Pada metode `batalkan()`, menambahkan pengecekan `$user->isSuperAdmin()`.
   - Menambahkan status `finalisasi` (jika ada) ke dalam whitelist status pra-final yang dapat dibatalkan.
3. **[`app/Services/FinalDocumentCancellationService.php`](file:///e:/Local/SIPADI/app/Services/FinalDocumentCancellationService.php):**
   - Memastikan hak Superadmin, Penandatangan, dan Pembuat (Konseptor) tetap presisi dan konsisten untuk Memorandum & Surat Keluar.

### Langkah 2: Penyelarasan Antarmuka Pengguna (Blade UI)
1. **[`resources/views/components/aksi-surat.blade.php`](file:///e:/Local/SIPADI/resources/views/components/aksi-surat.blade.php):**
   - Memastikan jika user adalah Superadmin (dan bukan pemeriksa/penandatangan yang sah), tombol persetujuan `Setuju` dan `Setujui TTD` **tidak dirender**, hanya tombol `Batalkan` yang dirender.
2. **[`resources/views/kotakproses/memorandum/show.blade.php`](file:///e:/Local/SIPADI/resources/views/kotakproses/memorandum/show.blade.php):**
   - Menambahkan tombol `#modalBatalkanMemo` khusus Superadmin pada status pra-final tanpa memunculkan tombol `Setujui`.
   - Mengeluarkan tombol `#modalBatalkanFinalMemo` dari ketergantungan `$hideMainActionsForReadonlyContext` sehingga jika Superadmin membuka dokumen selesai, tombol pembatalan final tetap terlihat jelas.
3. **[`resources/views/kotakproses/suratkeluar/show.blade.php`](file:///e:/Local/SIPADI/resources/views/kotakproses/suratkeluar/show.blade.php):**
   - Menyelaraskan tombol pembatalan final agar selalu muncul bagi Superadmin dan Konseptor pada naskah yang sudah selesai.

---

## 5. KESIMPULAN & GARANSI KEAMANAN
1. **100% Zero Migration:** Seluruh aturan berada di lapisan PHP/Policy & Blade template.
2. **Kepatuhan Audit:** Superadmin tidak bisa memalsukan persetujuan/tanda tangan pejabat struktural, namun tetap memegang kendali pembatalan darurat.
3. **User Experience Bersih:** Konseptor tidak lagi terkunci saat ingin membatalkan naskah buatannya di semua tahapan.

