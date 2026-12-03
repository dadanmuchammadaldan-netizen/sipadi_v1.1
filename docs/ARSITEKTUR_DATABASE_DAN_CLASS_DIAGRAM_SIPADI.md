# Arsitektur Database & Class Diagram Sistem SIPADI
### PT Sang Hyang Seri (Member of ID FOOD)
*(Sistem Informasi Pengarsipan Digital)*

Dokumen ini mendokumentasikan spesifikasi rancang bangun basis data, hubungan antar-entitas (*Entity-Relationship Diagram*), diagram kelas objek (*Class Diagram*), kamus data (*data dictionary*), dan pola arsitektur perangkat lunak pada sistem **SIPADI** di lingkungan **PT Sang Hyang Seri**.

> [!IMPORTANT]
> **Kebijakan Integritas Database**: Seluruh uraian dalam dokumen ini bersifat dokumentasi arsitektur resmi (*read-only reference*). Tidak ada modifikasi struktur maupun data tabel yang dilakukan.

---

## 1. Entity-Relationship Diagram (ERD) Utama SIPADI

Diagram di bawah menggambarkan relasi struktural antar-tabel di dalam database MySQL SIPADI:

```mermaid
erDiagram
    tb_karyawan ||--o{ tb_jabatan_assignment : "memiliki riwayat"
    tb_jabatan ||--o{ tb_jabatan_assignment : "ditugaskan pada"
    tb_lvjabatan ||--o{ tb_jabatan : "level struktural"
    tb_direktorat ||--o{ tb_karyawan : "menaungi"
    tb_level ||--o{ tb_karyawan : "role sistem"

    tb_karyawan ||--o{ tb_memo : "membuat"
    tb_jabatan ||--o{ tb_memo : "penandatangan"
    tb_memo ||--o{ tb_memo_penerima : "ditujukan kepada"
    tb_memo ||--o{ tb_memo_approval : "alur verifikasi"
    tb_memo ||--o{ tb_tembusan_memo : "tembusan"
    tb_memo ||--o{ tb_file_memo : "lampiran berkas"

    tb_karyawan ||--o{ tb_surat_keluar : "membuat"
    tb_jabatan ||--o{ tb_surat_keluar : "penandatangan"
    tb_surat_keluar ||--o{ tb_pemeriksa_suratkeluar : "alur pemeriksa"
    tb_surat_keluar ||--o{ tb_penerima_surat_keluar : "penerima"
    tb_surat_keluar ||--o{ tb_tembusan_suratkeluar : "tembusan"
    tb_surat_keluar ||--o{ tb_file_surat : "berkas fisik"

    tb_surat_masuk ||--o{ tb_disposisi_surat_masuk : "menghasilkan"
    tb_disposisi_surat_masuk ||--o{ tb_disposisi_surat_masuk_detail : "rantai instruksi"
    tb_surat_masuk ||--o{ tb_tembusan_suratmasuk : "tembusan masuk"

    tb_karyawan ||--o{ tb_surat_tugas : "pemberi tugas"
    tb_surat_tugas ||--o{ tb_surat_tugas_personil : "pelaksana tugas"
    tb_surat_tugas ||--o{ tb_surat_tugas_pemeriksa : "pemeriksa"

    tb_arsip_sipadi ||--o{ tb_arsip_sipadi_file : "menyimpan file"
    tb_arsip_sipadi ||--o{ tb_arsip_sipadi_akses : "kontrol hak akses"
    tb_arsip_sipadi ||--o{ tb_arsip_access_log : "jejak audit"
    tb_karyawan ||--o{ tb_arsip_sipadi_akses : "diberikan hak"
```

---

## 2. Class Diagram Arsitektur Model & Service (OOP)

Diagram kelas berikut memetakan relasi antar *Eloquent Model* di Laravel beserta *Service Layer* pendukung logika bisnis di SIPADI:

```mermaid
classDiagram
    class Karyawan {
        +int id_karyawan
        +string nama_karyawan
        +string nip
        +int current_assignment_id
        +isSuperAdmin() bool
        +isPicBackdate() bool
        +isSekretaris() bool
        +getAtasanKaryawanIdsForSekretaris() array
        +currentAssignment() BelongsTo
        +jabatanAssignments() HasMany
    }

    class JabatanAssignment {
        +int id
        +int karyawan_id
        +int jabatan_id
        +string status
        +karyawan() BelongsTo
        +jabatan() BelongsTo
    }

    class Jabatan {
        +int id_jabatan
        +string nama_jabatan
        +int lvjabatan_id
        +lvjabatan() BelongsTo
        +assignments() HasMany
    }

    class SuratKeluar {
        +int id_surat_keluar
        +string nomor_surat
        +string perihal
        +date tanggal_surat
        +string status_surat
        +boolean is_backdate
        +pembuat() BelongsTo
        +penandatangan() BelongsTo
        +pemeriksa() HasMany
        +penerima() HasMany
        +tembusan() HasMany
        +fileSurat() HasMany
    }

    class Memo {
        +int id_memo
        +string nomor_memo
        +string perihal
        +date tanggal_memo
        +string status_memo
        +boolean is_backdate
        +pembuat() BelongsTo
        +penandatanganKaryawan() BelongsTo
        +approvals() HasMany
        +penerima() HasMany
        +tembusan() HasMany
    }

    class SuratMasuk {
        +int id_surat_masuk
        +string nomor_surat
        +string asal
        +date tanggal_diterima
        +disposisi() HasMany
        +ccSuratMasuk() HasMany
    }

    class ArsipSipadi {
        +int id_arsip_sipadi
        +string nomor_dokumen
        +string perihal
        +string sumber_modul
        +string direktorat_slug_snapshot
        +date tanggal_dokumen
        +string arsip_status
        +files() HasMany
        +akses() HasMany
    }

    class ArsipSipadiAkses {
        +int id_arsip_akses
        +int arsip_id
        +int karyawan_id
        +string role_akses
        +boolean can_view
        +boolean can_download
        +boolean is_active
        +arsip() BelongsTo
        +karyawan() BelongsTo
    }

    class ArsipSipadiFile {
        +int arsip_file_id
        +int arsip_id
        +string file_path
        +string file_role
        +boolean is_legal_file
        +arsip() BelongsTo
    }

    class ArsipAccessLogService {
        +logPreviewSuccess() void
        +logPreviewFailed() void
        +logDownloadSuccess() void
        +logDownloadFailed() void
    }

    class StoredSuratFileService {
        +resolveFinalPdf() array
        +resolveDisposisiFiles() array
    }

    Karyawan "1" --> "*" JabatanAssignment : hasMany
    Jabatan "1" --> "*" JabatanAssignment : hasMany
    Karyawan "1" --> "*" SuratKeluar : pembuat
    Karyawan "1" --> "*" Memo : pembuat
    SuratKeluar "1" --> "*" ArsipSipadi : diarsipkan
    Memo "1" --> "*" ArsipSipadi : diarsipkan
    ArsipSipadi "1" --> "*" ArsipSipadiFile : hasMany
    ArsipSipadi "1" --> "*" ArsipSipadiAkses : hasMany
    ArsipAccessLogService ..> ArsipSipadi : audits
    StoredSuratFileService ..> SuratKeluar : resolves
```

---

## 3. Kamus Data Skema Tabel Utama

### 3.1. Kelompok Data Organisasi & Pegawai PT SHS
1. **`tb_karyawan`**: Menyimpan identitas induk karyawan PT Sang Hyang Seri.
   - `id_karyawan` (PK, BigInt, Auto-Increment)
   - `nama_karyawan` (Varchar 150)
   - `nip` (Varchar 50, Unique)
   - `email` & `password` (Kredensial Login)
   - `direktorat_id` (FK ke `tb_direktorat`)
   - `jabatan_id` (Definitif)
   - `current_assignment_id` (Assignment aktif saat sesi login)
   - `level_id` (Role RBAC: Super Admin, Karyawan, dll.)
   - `status_id` (Status Pegawai: 1 = Aktif, 2 = Non-Aktif)
2. **`tb_jabatan`**: Master struktur nomenklatur jabatan PT Sang Hyang Seri.
   - `id_jabatan` (PK, BigInt)
   - `nama_jabatan` (Varchar 255)
   - `lvjabatan_id` (FK ke `tb_lvjabatan`: Direksi, VP, AVP, Supervisor, Staf, Sekretaris, PIC Backdate)
   - `direktorat_id` & `divisi_id`
3. **`tb_jabatan_assignment`**: Menampung multi-penugasan / mutasi / rangkap jabatan.
   - `id` (PK, BigInt)
   - `karyawan_id` (FK ke `tb_karyawan`)
   - `jabatan_id` (FK ke `tb_jabatan`)
   - `status` (`aktif` / `tidak_aktif`)
   - `tanggal_mulai` & `tanggal_selesai`

---

### 3.2. Kelompok Naskah Keluar & Persuratan
1. **`tb_surat_keluar`**: Master naskah dinas keluar PT SHS.
   - `id_surat_keluar` (PK, BigInt)
   - `nomor_surat` (Varchar 100, terbit setelah TTE)
   - `perihal` (Text)
   - `tanggal_surat` (Date)
   - `pembuat_id` (FK ke `tb_karyawan`)
   - `penandatangan_id` (FK ke `tb_karyawan`/`tb_jabatan`)
   - `format_surat` (`internal` / `external`)
   - `is_backdate` (Boolean)
   - `status_surat` (`draft`, `diajukan`, `disetujui`, `selesai`, `batal`)
2. **`tb_pemeriksa_suratkeluar`**: Rantai verifikator bertingkat.
   - `id` (PK)
   - `surat_keluar_id` (FK)
   - `karyawan_id` & `jabatan_id`
   - `urutan` (Integer: 1 = Pertama, 2 = Kedua, dst.)
   - `status` (`menunggu`, `disetujui`, `revisi`, `ditolak`)
3. **`tb_penerima_surat_keluar`**: Daftar penerima utama naskah keluar.
4. **`tb_tembusan_suratkeluar`**: Daftar pejabat/pihak tembusan (CC).
5. **`tb_file_surat`**: Rekaman berkas PDF, lampiran pendukung, dan file hasil TTE QR Code (`final_qr`, `final_upload`).

---

### 3.3. Kelompok Naskah Memorandum Internal
1. **`tb_memo`**: Master naskah memorandum intern PT SHS.
   - `id_memo` (PK, BigInt)
   - `nomor_memo` (Varchar 100)
   - `perihal` (Text)
   - `isi_memo` (LongText / Sanitized HTML)
   - `tanggal_memo` (Date)
   - `pembuat_id` & `penandatangan_id`
   - `status_memo` (`draft`, `menunggu_persetujuan`, `selesai`, `batal`)
   - `is_backdate` (Boolean)
2. **`tb_memo_approval`**: Alur pemeriksaan berjenjang memo.
3. **`tb_memo_penerima`**: Tujuan penerima utama memo.
4. **`tb_tembusan_memo`**: Pihak tembusan naskah memo.
5. **`tb_file_memo`**: Lampiran fisik dokumen memo.

---

### 3.4. Kelompok Surat Masuk & Rantai Disposisi
1. **`tb_surat_masuk`**: Registrasi surat dari luar lembaga ke PT SHS.
   - `id_surat_masuk` (PK, BigInt)
   - `nomor_agenda` & `nomor_surat`
   - `asal` (Nama instansi / pengirim luar)
   - `tujuan_id` (Pejabat penerima pertama)
   - `diinput_oleh` (Sekretaris / PIC)
   - `tanggal_diterima` (Date)
2. **`tb_disposisi_surat_masuk`**: Lembar disposisi pimpinan.
   - `id_disposisi` (PK)
   - `surat_masuk_id` (FK)
   - `pemberi_id` & `tujuan_id` (Bawahan yang ditugaskan)
   - `instruksi_disposisi` (Text)
   - `sifat` (Sangat Segera, Segera, Biasa, Rahasia)
   - `tenggat_waktu` (Date)
3. **`tb_disposisi_surat_masuk_detail`**: Jejak berjenjang disposisi lanjutan (Tracking Tree).

---

### 3.5. Kelompok Repositori Arsip Digital (`tb_arsip_sipadi*`)
1. **`tb_arsip_sipadi`**: Tabel induk arsip digital lintas modul.
   - `id_arsip_sipadi` (PK, BigInt)
   - `arsip_uid` (UUID String)
   - `nomor_dokumen` (Varchar 150)
   - `perihal` (Text)
   - `sumber_modul` (`surat_masuk`, `surat_keluar`, `memorandum`)
   - `sumber_id` (ID dokumen di tabel modul asal)
   - `direktorat_slug_snapshot` (Folder Direktorat PT SHS saat terbit)
   - `penandatangan_nama_snapshot` (Nama pejabat saat dokumen terbit)
   - `jabatan_penandatangan_snapshot` (Nomenklatur jabatan saat dokumen terbit)
   - `tanggal_dokumen` & `tanggal_arsip`
   - `arsip_status` (`aktif`, `archived_locked`, `batal`)
2. **`tb_arsip_sipadi_file`**: Berkas fisik digital yang terikat ke arsip.
   - `arsip_file_id` (PK)
   - `arsip_id` (FK ke `tb_arsip_sipadi`)
   - `file_path` & `storage_disk`
   - `file_role` (`primary` untuk naskah utama, `attachment` untuk lampiran)
   - `is_legal_file` (Boolean penanda file sah TTE)
   - `can_preview_default` & `can_download_default`
3. **`tb_arsip_sipadi_akses`**: Kontrol akses terperinci per pengguna.
   - `id_arsip_akses` (PK)
   - `arsip_id` (FK)
   - `karyawan_id` (FK ke `tb_karyawan`)
   - `role_akses` (`pembuat`, `penandatangan`, `penerima`, `tembusan`)
   - `can_view` (Boolean: izin preview)
   - `can_download` (Boolean: izin unduh file fisik)
   - `is_active` (Boolean)
4. **`tb_arsip_access_log`**: Catatan jejak audit (*Audit Trail*).
   - `id` (PK)
   - `arsip_id` & `arsip_file_id`
   - `karyawan_id`
   - `action_type` (`preview_success`, `preview_failed`, `download_success`, `download_failed`)
   - `ip_address` & `user_agent`
   - `created_at` (Timestamp)

---

## 4. Mekanisme Kunci Arsitektur Basis Data SIPADI

### 4.1. Pola Integritas Snapshot (Historical Snapshot Immutability)
Ketika seorang pejabat di PT Sang Hyang Seri mendapat SK mutasi / perubahan nama jabatan:
1. Naskah dinas **masa lalu tidak diperbarui surut**.
2. Kolom snapshot (`penandatangan_nama_snapshot`, `jabatan_penandatangan_snapshot`, `direktorat_nama_snapshot`) di `tb_arsip_sipadi` mengunci fakta sejarah pada tanggal naskah tersebut disahkan.
3. Dokumen fisik PDF yang telah bertanda tangan elektronik (QR Code) tidak mengalami perubahan hash maupun isi.

### 4.2. Pola Keamanan Kunci Ganda (Dual-Key Access Scoping)
Untuk mencegah kebocoran antar-karyawan dan antar-unit kerja:
1. Dokumen di modul operasional harian (Kotak Masuk/Kotak Proses) dievaluasi dengan:
   $$\text{Akses} = (\text{id\_karyawan} = \text{Auth ID}) \lor (\text{assignment\_id} \in \text{Active Assignments})$$
2. Di Modul Arsip, hak baca dan hak unduh dievaluasi melalui tabel relasi `tb_arsip_sipadi_akses`:
   - Pihak Pembuat, Penandatangan, dan Penerima Utama: `can_view = 1`, `can_download = 1`.
   - Pihak Tembusan (CC): `can_view = 1`, `can_download = 0` (tombol unduh terblokir otomatis).
   - Super Admin & PIC Backdate: Diberikan wewenang bypass untuk audit kearsipan terpusat seluruh perusahaan tanpa membuka kotak masuk harian orang lain.

---

## 5. Ringkasan
Struktur basis data SIPADI PT Sang Hyang Seri memisahkan secara tegas antara **Tabel Operasional Naskah Aktif** (`tb_memo`, `tb_surat_keluar`, `tb_surat_masuk`) dengan **Tabel Repositori Arsip Statis** (`tb_arsip_sipadi*`), sehingga performa pencarian dokumen masa lalu tetap cepat tanpa membebani transaksi persuratan harian.
