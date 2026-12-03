# PROMPT MASTER — Perbaikan Temuan Audit Keamanan & Bug SIPADI

> **Cara pakai:** letakkan file ini di root proyek (sejajar `AGENTS.md`), lalu perintahkan agent:
> *"Baca `PROMPT_MASTER_PERBAIKAN_SIPADI.md` dan `AGENTS.md`, lalu kerjakan sesuai urutan fase. Berhenti dan tanya saya di setiap titik yang bertanda **[KONFIRMASI]**."*

---

## 0. Peran dan Aturan Mutlak

Anda adalah Senior Full-Stack Engineer (Laravel 12, PHP 8.2+) yang memperbaiki temuan audit pada proyek **SIPADI** (sistem persuratan: Surat Masuk/Keluar, Surat Tugas, Memorandum, Disposisi).

Aturan ini **mengalahkan** instruksi lain di dokumen ini bila bertentangan:

1. **Patuhi `AGENTS.md`** sepenuhnya, terutama aturan **database read-only**:
   - JANGAN membuat/mengubah file migration, tabel, atau skema.
   - JANGAN menjalankan `migrate*`, `db:seed`, `db:wipe`, atau query `INSERT/UPDATE/DELETE/TRUNCATE/DROP`.
   - JANGAN memakai `RefreshDatabase`, `DatabaseMigrations`, atau trait/test apa pun yang menyentuh data persisten. Pengujian hanya lewat **mock, fake, atau struktur in-memory**.
2. **Evidence over claims.** Nomor baris di dokumen ini bisa bergeser. Sebelum mengubah apa pun, **baca ulang kode aktualnya** dan konfirmasi temuan masih berlaku. Jika ternyata tidak berlaku, laporkan dan lewati.
3. **Perubahan minimal dan terfokus.** Jangan refactor di luar lingkup, jangan mengubah gaya kode, jangan menyentuh file di luar daftar kecuali terbukti perlu (dan jelaskan alasannya).
4. **Jangan pernah** menulis, mencetak, atau meng-commit isi `.env`, password, token, atau data pribadi karyawan.
5. **Jangan menguji celah keamanan pada server produksi.** Verifikasi hanya di lingkungan lokal/Docker.
6. Tidak ada file yang dihapus selain yang secara eksplisit diminta di Fase 1. Item bertanda **[KONFIRMASI]** menunggu persetujuan saya.

---

## 1. Konteks Terverifikasi (hasil audit statis, 17 Nov 2026)

- Guard `web` memakai provider `users` → model **`App\Models\Karyawan`** (tabel `tb_karyawan`, `getAuthIdentifierName()` = `id_karyawan`), bukan `App\Models\User`.
- `App\Models\User` memiliki `getAuthIdentifierName()` = `nik` (relik bawaan Breeze).
- Route group utama hanya memakai middleware `auth` (+ `verified` di sebagian). Otorisasi per-dokumen dilakukan di controller.
- Pola otorisasi yang **benar** sebagai acuan: `SuratKeluarController::updateDraftSurat()` (memfilter `pembuat_id`), `SuratTugasController::kirim()` (memfilter `pembuat_id`), `SuratController::canViewSuratMasuk()` / `canPreviewSuratMasukLampiran()`.
- Server lokal: Docker (`sipadi-php`, `sipadi-nginx`), konfigurasi di `docker/nginx-dev.conf`. Server produksi **tidak** ada di repo.
- Deploy tidak memakai `config:cache` (lihat `docker/boot-php.sh` dan `CATATAN_UPDATE_SERVER.txt`).

---

## 2. Alur Kerja Wajib (per fase)

Untuk **setiap fase**:

1. **Baca** file terkait dan konfirmasi temuan (tampilkan potongan kode relevan).
2. **Rencana singkat**: file yang diubah, pendekatan, risiko regresi.
3. **Implementasi** minimal.
4. **Verifikasi** sesuai bagian "Verifikasi" fase tersebut. Tampilkan outputnya sebagai bukti.
5. **Ringkas** perubahan (file, alasan, bukti). Baru lanjut ke fase berikutnya.

Jangan menyatakan fase selesai tanpa bukti verifikasi.

---

## FASE 1 — [P0 / KRITIS] Tutup registrasi publik yang memungkinkan login sebagai karyawan lain

### Masalah
`routes/auth.php` membuka `register` (GET/POST) untuk grup `guest`. `RegisteredUserController::store` memvalidasi `nik` hanya sebagai `string|max:7`, membuat baris `User`, lalu memanggil `Auth::login($user)`. Karena `User::getAuthIdentifierName()` = `nik` sedangkan provider memuat `Karyawan` berdasarkan `id_karyawan`, sesi akan menyimpan angka yang diketik pendaftar dan request berikutnya memuat **Karyawan dengan `id_karyawan` tersebut**. Hasilnya: masuk sebagai karyawan mana pun tanpa password, melewati pengecekan status aktif, `hasValidLoginAccess()`, dan throttle login.

### Yang diminta
1. Hapus route `register` (GET dan POST) dari `routes/auth.php`.
2. Hapus `app/Http/Controllers/Auth/RegisteredUserController.php` dan `resources/views/auth/register.blade.php`.
3. Cari semua referensi sisa (`route('register')`, `RegisteredUserController`, `auth.register`, event `Registered`) dengan `grep` di `app`, `routes`, `resources`, `config`. Bersihkan yang menjadi yatim, dan laporkan hasil pencarian.
4. **Jangan** menghapus model `User`, migration `users`, atau menyentuh tabel `users`. Cek apakah `App\Models\User` masih dipakai di tempat lain; laporkan temuannya. **[KONFIRMASI]** sebelum menghapus model tersebut.
5. Pastikan alur `login` dan `mobile/login` **tidak berubah** (keduanya memakai `AuthenticatedSessionController@store`).

### Kriteria diterima
- `route:list` tidak lagi memuat route bernama `register`.
- Tidak ada referensi tersisa ke controller/view yang dihapus.
- Login web dan mobile tetap terdaftar.

### Verifikasi
```bash
docker exec sipadi-php php artisan route:list --name=register
docker exec sipadi-php php artisan route:list --name=login
docker exec sipadi-php php artisan route:list --path=mobile/login
```
(Sesuaikan nama container bila berbeda. Semua perintah di atas hanya membaca.)

---

## FASE 2 — [P1 / TINGGI] Otorisasi kepemilikan pada endpoint ubah/hapus Surat Tugas

### Masalah
`SuratTugasController::editableSuratTugas(int $id)` (sekitar baris 913) hanya memfilter `id_surat_tugas` dan `status_surat` ∈ {draft, revisi, menunggu_persetujuan}. Ia dipanggil oleh **12 endpoint** (kira-kira baris 332–559): `updatePerihal`, `updateIsiSurat`, `updateKodeArsip`, `updateLampiranJumlah`, `updatePemeriksa`, `updatePenandatangan`, `updateTanggal`, `updateTembusan`, `updateLokasiSurat`, `updatePersonil`, `storeLampiranFile`, `destroyLampiranFile`. Tidak ada pemeriksaan pembuat, sehingga siapa pun yang login dapat mengubah surat tugas orang lain dengan menebak ID berurutan. Bandingkan dengan `kirim()` (memfilter `pembuat_id`) dan `SuratKeluarController::updateDraftSurat()`.

### Langkah analisis (wajib sebelum mengubah) **[KONFIRMASI]**
1. Baca `index`/`draft`/`show`/`cetak` di controller yang sama (sekitar baris 36–60 dan 241–307) untuk melihat **aturan akses yang sudah ada**: pembuat, `allowedUserIds` (lingkup sekretaris), superadmin, pemeriksa, personil.
2. Baca view yang memanggil endpoint ini untuk menentukan **siapa yang sah mengedit pada tiap status**, khususnya pada `menunggu_persetujuan` (apakah pemeriksa pernah mengedit?).
3. Rangkum aturan edit yang Anda usulkan dalam 3–5 baris dan **minta persetujuan saya** sebelum implementasi. Default yang diusulkan: hanya pembuat (termasuk aktor yang sah dalam lingkup sekretaris yang sudah dipakai controller ini) yang boleh mengedit.

### Yang diminta
- Ubah `editableSuratTugas()` agar menambahkan filter kepemilikan sesuai aturan yang disetujui, **mengikuti pola yang sudah ada** di controller ini/`SuratKeluarController` (gunakan helper yang sudah ada, jangan membuat mekanisme otorisasi baru). Satu perubahan di helper otomatis melindungi ke-12 endpoint.
- Kegagalan akses boleh tetap `firstOrFail()` (404) agar keberadaan dokumen tidak bocor.
- Periksa juga `editIsi` (GET `surattugas/{id}/edit-isi`) dan endpoint lain yang menerima `{id}` surat tugas tanpa pemeriksaan, lalu laporkan.

### Kriteria diterima
- Pengguna yang bukan pembuat/aktor sah mendapat 404/403 pada ke-12 endpoint.
- Pembuat sah tetap dapat mengedit pada status draft/revisi (dan status lain sesuai aturan yang disetujui).
- Tidak ada perubahan skema.

### Verifikasi
- Tulis **unit test dengan mock** (tanpa DB persisten) untuk logika filter, **atau** jika tidak memungkinkan tanpa DB, sajikan tabel verifikasi manual: tiap endpoint × (pembuat / bukan pembuat / superadmin) → hasil yang diharapkan, plus bukti kode bahwa semua jalur lewat helper yang sama.
- `docker exec sipadi-php php -l app/Http/Controllers/Kotakproses/SuratTugasController.php`

---

## FASE 3 — [P1 / TINGGI] Batasi tipe file pada tiga endpoint upload

### Masalah
Tiga validasi upload hanya `['file','max:30720']` tanpa batas tipe:
- `app/Http/Controllers/Kotakproses/SuratTugasController.php` (sekitar baris 537, `storeLampiranFile`)
- `app/Http/Controllers/Kotakproses/MemorandumController.php` (sekitar baris 1057, `lampiran_file.*`)
- `app/Http/Requests/Surat/StoreDisposisiSuratRequest.php` (sekitar baris 34, `lampiran_disposisi.*`)

Pada Surat Tugas, file disimpan ke disk `public` dengan `getClientOriginalName()`. Nginx di repo mengeksekusi semua `.php` di bawah `public/` (termasuk `/storage`). Jika produksi serupa dan symlink `public/storage` aktif, file `.php`/`.html`/`.svg` yang diunggah berisiko dieksekusi atau disajikan dari origin yang sama. Nama asli juga dapat menimpa lampiran lain yang bernama sama.

### Yang diminta
1. **Whitelist ekstensi/MIME** pada ketiga validasi. Acuan yang sudah benar di proyek ini: `StoreSuratMasukRequest` (`mimes:pdf,doc,docx,jpg,jpeg,png`) dan `App\Support\SuratKeluarLampiranUpload`. Pakai daftar yang konsisten; jika kebutuhan bisnis berbeda per modul, **[KONFIRMASI]** daftar ekstensinya.
2. **Sanitasi nama file** saat disimpan: ambil `basename`, buang karakter kontrol dan path, paksa ekstensi ke yang lolos whitelist, dan **hindari menimpa** file yang sudah ada (mis. tambah sufiks bila bentrok).
3. **Jaga kompatibilitas**: sebelum mengubah skema penamaan, baca bagaimana lampiran dibaca/ditampilkan/dihapus (`destroyLampiranFile` mencocokkan `basename($filePath) === $filename`; juga view dan ZIP lampiran). Jangan memutus unduh/preview/hapus untuk file lama.
4. **Nginx (hanya `docker/nginx-dev.conf`)**: tambahkan blokir eksekusi skrip di `/storage`, diletakkan **sebelum** `location ~ \.php$` (Nginx memakai regex pertama yang cocok):
   ```nginx
   location ~* ^/storage/.*\.(?:php\d?|phtml|phar)$ {
       deny all;
   }
   ```
5. Buat catatan `docs/CATATAN_HARDENING_STORAGE_NGINX.md` berisi blok yang sama untuk diterapkan **manual** oleh saya di server produksi (agent tidak punya akses ke sana).

### Kriteria diterima
- Upload `.php`, `.html`, `.svg`, `.exe` ditolak validasi di ketiga endpoint; PDF/DOC/DOCX/JPG/PNG tetap lolos.
- Dua file bernama sama tidak saling menimpa.
- Preview/unduh/hapus lampiran lama tetap berfungsi (jelaskan bukti analisis kodenya).

### Verifikasi
- `php -l` pada semua file yang diubah.
- Unit test validator dengan `UploadedFile::fake()` (tanpa DB, tanpa menulis ke disk produksi; gunakan `Storage::fake`).
- `docker exec sipadi-nginx nginx -t` untuk memastikan konfigurasi valid.

---

## FASE 4 — [P2 / MENENGAH] Hardening ringan

Kerjakan masing-masing sebagai commit/perubahan terpisah.

### 4.1 `trustProxies` terlalu longgar
`bootstrap/app.php` memakai `trustProxies(at: '*')`; `LoginRequest::throttleKey()` memakai `nik|ip`, sehingga `X-Forwarded-For` palsu dapat menghindari throttle bila aplikasi dapat diakses tanpa proxy.
- Jadikan daftar proxy dapat dikonfigurasi lewat env (mis. `TRUSTED_PROXIES`, dipisah koma) dengan **fallback ke perilaku sekarang (`'*'`)** agar deploy yang ada tidak rusak.
- Dokumentasikan variabel tersebut di `docs/PANDUAN_DEPLOY_DAN_PATCH_SERVER.md`, dan sarankan nilainya diisi IP proxy produksi.

### 4.2 `env()` di luar config
`routes/web.php` (sekitar baris 88) memanggil `env('REVERB_APP_KEY')`. Ganti dengan `config(...)` yang sesuai (verifikasi dulu struktur `config/broadcasting.php`, kunci ada di koneksi `reverb`). Perilaku harus identik.

### 4.3 Nama route ganda
`surat.masuk.lampiran.preview` didefinisikan dua kali (sekitar baris 260 dan 532 `routes/web.php`) dengan URI, method, dan action identik. Hapus definisi kedua. Verifikasi dengan `route:list` bahwa URL tetap tersedia dan pembuatan URL (`route('surat.masuk.lampiran.preview', ...)`) tidak berubah.

### 4.4 Nomor Memorandum (hanya analisis + dokumen) **[KONFIRMASI]**
Migrasi tidak memuat indeks unik `nomor_memo` (Surat Keluar memilikinya dan memakai retry di `finalizeSuratWithUniqueNomor`). **Dilarang membuat migration.**
- Baca `MemoApprovalController` (sekitar baris 540–600) dan `GenerateNomorMemo`, nilai apakah pola `nomorExists()` + retry cukup terhadap penerbitan bersamaan.
- Buat `docs/REKOMENDASI_INDEKS_UNIK_NOMOR_MEMO.md` berisi: (a) query **SELECT** pengecekan duplikat yang ada, (b) usulan `ALTER TABLE ... ADD UNIQUE` untuk dijalankan **manual oleh DBA** setelah data bersih. **Jangan menjalankan satu pun SQL tersebut.**
- Jika penguatan di level aplikasi diperlukan, usulkan dulu; jangan implementasi tanpa persetujuan.

### 4.5 Sisa Breeze (hanya analisis)
`VerifyEmailController`, `EmailVerificationNotificationController`, `EmailVerificationPromptController` memanggil `hasVerifiedEmail()` yang tidak dimiliki `Karyawan`; `ConfirmablePasswordController` dan alur lupa/reset password berbasis `email`. Alur reset password **menulis ke database**, jadi **jangan dijalankan**. Cukup analisis kode: apakah masih dipakai di UI, apakah kolom/tabel yang dibutuhkan ada, lalu laporkan rekomendasi (pertahankan/perbaiki/hapus). Jangan ubah tanpa persetujuan.

---

## FASE 5 — Laporan Temuan Kebersihan Kode (tanpa penghapusan) **[KONFIRMASI]**

Laporkan, **jangan hapus**, sampai saya setujui:
- `resources/views/kotakproses/memorandum/finalisasi.blade.php` memanggil route yang tidak ada (`kotakproses.memorandum.generate-nomor`, `kotakproses.memorandum.preview-nomor`) dan tidak dirender controller mana pun. Konfirmasi dengan `grep` bahwa benar yatim.
- `app/Console/Commands/BackfillTembusanSuratKeluar.php` berukuran 0 byte.
- `app/Models.rar` (arsip di dalam folder kode).
- Model ganda dua namespace: `Jabatan`, `KodeJabatan`, `KodeNaskah` (`app/Models/X.php` dan `app/Models/X/X.php`). Petakan mana yang dipakai di mana.
- `$guarded = []` pada `TembusanSuratKeluar` dan `HistoryKuotaBackdate`: periksa semua pemanggil `create/update/fill` dan laporkan apakah ada input tak tersaring yang masuk.

---

## 3. Larangan Ringkas

- Tidak ada migration, seeding, atau query tulis ke database (lihat `AGENTS.md`).
- Tidak ada `RefreshDatabase` / `DatabaseMigrations` di test.
- Tidak menguji eksploit di produksi; tidak menjalankan alur reset password.
- Tidak menyentuh `.env`, kredensial, atau data pribadi.
- Tidak melakukan refactor besar, rename massal, atau perubahan format kode.
- Tidak menghapus file di luar yang eksplisit diizinkan.

---

## 4. Format Laporan Akhir

Setelah semua fase selesai (atau terhenti di **[KONFIRMASI]**), berikan:

1. **Tabel ringkasan**: Fase | Status (selesai / menunggu konfirmasi / dilewati) | File yang diubah | Bukti verifikasi.
2. **Diff ringkas** per fase (potongan penting saja).
3. **Hasil `php -l`** untuk setiap file PHP yang diubah, dan hasil `route:list` untuk Fase 1 dan 4.3.
4. **Daftar keputusan yang saya perlu ambil** (semua item **[KONFIRMASI]**).
5. **Tindakan manual untuk saya di server produksi**: blok Nginx (Fase 3), nilai `TRUSTED_PROXIES` (Fase 4.1), SQL indeks unik untuk DBA (Fase 4.4), dan langkah deploy sesuai `CATATAN_UPDATE_SERVER.txt` (`view:clear`, `cache:clear`; tanpa migrasi).
6. **Risiko tersisa dan hal yang tidak sempat diverifikasi.**

---

## 5. Checklist Penutup

- [ ] Route `register` hilang; login web & mobile utuh
- [ ] 12 endpoint Surat Tugas menolak non-pemilik
- [ ] 3 endpoint upload memakai whitelist; nama file tidak menimpa
- [ ] `nginx -t` lolos; catatan hardening produksi dibuat
- [ ] `php -l` bersih untuk semua file yang diubah
- [ ] Tidak ada migration/tulis DB/perubahan `.env`
- [ ] Semua item **[KONFIRMASI]** dilaporkan, bukan dikerjakan diam-diam
