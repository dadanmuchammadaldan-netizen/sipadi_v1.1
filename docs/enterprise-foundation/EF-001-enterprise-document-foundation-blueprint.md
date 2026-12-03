# EF-001 — Enterprise Document Foundation Blueprint

Status: DRAFT ARCHITECTURE

Tanggal: 2026-08-03

Scope awal:

- Surat Keluar
- Surat Masuk
- Disposisi
- Arsip
- Memorandum
- Surat Tugas
- Nota Dinas, future module

## 1. Tujuan

Enterprise Document Foundation adalah pondasi tunggal untuk seluruh dokumen SIPADI.

Targetnya bukan sekadar memperbaiki bug per modul, tetapi menyatukan konsep:

- identity workflow,
- pembuat dokumen,
- recipient,
- inbox,
- disposisi,
- artifact,
- arsip,
- migration dari data legacy.

Semua dokumen SIPADI ke depan wajib diwarisi oleh Assignment Jabatan, bukan oleh karyawan/user.

## 2. Prinsip utama

### 2.1 User bukan workflow identity

Karyawan/user hanya akun login.

Workflow identity adalah Assignment Jabatan aktif yang dipilih user saat bekerja.

Consumer dan producer dokumen tidak boleh memakai:

- `auth()->id()`,
- `user_id`,
- `karyawan_id`,
- nama pegawai,
- jabatan runtime,

sebagai identity workflow.

### 2.2 Assignment Jabatan adalah pewaris dokumen

Dokumen dibuat, diproses, diterima, didisposisikan, dan diarsipkan atas nama Assignment Jabatan.

Contoh:

Alvi memiliki:

- AVP IT Definitif, aktif, primary.
- PLH VP IT, aktif sementara, non-primary.

Jika Alvi memilih PLH VP IT saat membuat surat, maka surat tersebut diwarisi oleh assignment PLH VP IT.

Jika assignment PLH selesai atau Alvi resign, dokumen lama tetap terbaca sebagai dokumen PLH VP IT karena dokumen menyimpan assignment snapshot.

### 2.3 Snapshot wajib

Setiap producer wajib menyimpan:

- `assignment_id`,
- `assignment_snapshot`,
- `display_label`.

Snapshot tidak boleh kosong.

Jika snapshot kosong, itu bug producer/schema. Jangan ditambal di consumer.

### 2.4 Consumer read-only

Consumer hanya membaca data yang sudah dihasilkan producer.

Consumer dilarang:

- membuat identity,
- menentukan assignment,
- parsing snapshot sebagai solusi identity,
- lookup nama pegawai untuk display workflow,
- lookup jabatan runtime untuk display workflow,
- fallback ke kolom lama,
- compatibility path,
- helper repair/ensure/bridge/legacy.

## 3. Model assignment

Assignment Jabatan minimal memiliki:

- `id`,
- `karyawan_id`,
- `jabatan_id`,
- `assignment_type_id`,
- `status`,
- `is_primary`,
- `mulai_at`,
- `selesai_at`,
- `nomor_sk`,
- `tanggal_sk`,
- `jenis_sk`,
- `document_path`,
- audit columns.

Rule:

- Definitif utama: `is_primary = true`.
- PLH/PLT/PJ tambahan: `is_primary = false`.
- Beberapa assignment aktif boleh ada bersamaan.
- User wajib memilih assignment aktif jika memiliki lebih dari satu.
- Ganti assignment dilakukan dari navbar/profile tanpa logout.

## 4. Enterprise document model

Setiap modul dokumen harus dapat dipetakan ke konsep berikut.

### 4.1 Document

Representasi dokumen bisnis.

Wajib menyimpan:

- document type,
- nomor dokumen,
- tanggal dokumen,
- perihal,
- status workflow,
- creator assignment,
- creator snapshot,
- origin reference.

### 4.2 Recipient

Recipient hanya punya dua tipe:

1. Assignment Internal.
2. Manual / External.

Assignment Internal wajib menyimpan:

- `assignment_id`,
- `assignment_snapshot`,
- `display_label`.

Manual / External wajib menyimpan:

- `manual_label`,
- `display_label`.

Rule:

- Internal Assignment dapat menghasilkan inbox internal.
- Manual / External tidak menghasilkan inbox internal.
- Campuran internal + external boleh dalam satu dokumen.

### 4.3 Inbox

Inbox adalah tempat kerja assignment.

Surat Masuk menjadi inbox operasional untuk:

- distribusi internal dari Surat Keluar,
- rekam Surat Masuk external dari luar perusahaan.

Inbox wajib berbasis assignment:

- `inbox_assignment_id`,
- `inbox_assignment_snapshot`,
- `origin_type`,
- `origin_reference`.

### 4.4 Workflow actor

Workflow actor adalah assignment yang memegang step.

Contoh actor:

- pembuat,
- pemeriksa,
- penandatangan,
- penerima,
- penerima disposisi.

Setiap actor wajib menyimpan assignment id + snapshot.

### 4.5 Artifact

Artifact adalah file resmi hasil workflow.

Contoh:

- PDF Surat Final,
- PDF Riwayat Disposisi,
- lampiran,
- ZIP distribusi sementara.

Rule:

- Artifact immutable.
- Arsip tidak render ulang.
- Arsip hanya membaca/merge artifact existing.

### 4.6 Archive access

Ownership arsip berdasarkan assignment.

Yang berhak melihat arsip:

- pembuat assignment,
- pemeriksa assignment,
- penandatangan assignment,
- penerima Surat Masuk assignment,
- penerima Disposisi assignment,
- tembusan assignment jika ada.

Arsip tidak boleh memakai `karyawan_id` sebagai ownership final.

## 5. Alur Surat Keluar

Surat Keluar dapat berupa:

1. Internal.
2. External.
3. Campuran.

### 5.1 Internal

Recipient internal adalah Assignment Jabatan.

Setelah workflow selesai:

- generate Surat Masuk,
- Surat Masuk menjadi inbox assignment penerima,
- origin reference tetap ke Surat Keluar.

### 5.2 External

Recipient external adalah manual/external label.

Setelah workflow selesai:

- tidak generate Surat Masuk internal,
- hanya tercatat sebagai distribusi external,
- tetap masuk artifact dan arsip.

### 5.3 Campuran

Assignment Internal:

- generate Surat Masuk.

Manual / External:

- tidak generate Surat Masuk.

Keduanya tetap bagian dari satu dokumen yang sama.

## 6. Alur Surat Masuk

Surat Masuk memiliki dua sumber resmi.

### 6.1 Inbox dari Surat Keluar internal

Surat Keluar selesai dan didistribusikan ke Assignment Internal.

Producer membuat Surat Masuk dengan:

- origin type: Surat Keluar,
- origin reference: surat keluar id,
- recipient assignment id,
- recipient snapshot.

### 6.2 Store external dari luar

Contoh:

PT Rajawali Nusindo mengirim surat ke Direktur.

Sekretaris merekam Surat Masuk:

- origin type: External,
- sender manual: PT Rajawali Nusindo,
- recipient assignment: Direktur,
- recipient snapshot: snapshot assignment Direktur,
- Surat Masuk masuk ke inbox assignment Direktur.

## 7. Alur Disposisi

Disposisi selalu assignment-to-assignment.

Contoh:

Direktur → SPV → Staff.

Setiap record disposisi hanya menyimpan transaksi aktif:

- pengirim assignment,
- penerima assignment,
- perintah,
- catatan,
- lampiran jika ada.

Detail Disposisi membaca transaksi aktif.

Riwayat Disposisi adalah satu-satunya tempat untuk membaca rantai penuh.

## 8. Migration rule

Untuk server public:

1. Audit schema public.
2. Tambah schema enterprise.
3. Backfill data legacy ke struktur enterprise.
4. Validasi jumlah dan relasi data.
5. Switch producer/consumer ke source enterprise.
6. Freeze legacy.
7. Drop legacy setelah UAT public PASS.

Runtime final tidak boleh dual read, dual write, fallback, atau compatibility.

Migration boleh membaca legacy untuk memindahkan data.

## 9. Anti fallback policy

Jika data tidak tersedia:

- STOP implementasi.
- Audit schema dan producer.
- Perbaiki tempat data yang benar.
- Migrasikan data ke struktur yang benar.

Jangan:

- membuat fallback,
- membuat compatibility,
- membuat helper repair,
- membuat legacy path,
- parsing identity di consumer,
- membiarkan data stay di tempat yang salah.

## 10. Superadmin migration control

Superadmin perlu kontrol transisi, bukan workflow baru.

Fungsi:

- melihat status migration,
- melihat data belum enterprise-ready,
- menjalankan validasi data,
- melihat error mapping,
- memastikan siap switch source,
- memastikan siap drop legacy.

## 11. Urutan implementasi wajib

Urutan tidak boleh dibalik:

1. Database schema.
2. Producer.
3. Migration/backfill.
4. Consumer read-only.
5. UI.
6. UAT End-to-End via UI.

Tidak boleh mulai dari Blade/Controller consumer sebelum schema siap.

## 12. UAT policy

Tidak menjalankan test otomatis untuk fase ini.

Validasi dilakukan lewat UAT End-to-End UI oleh user.

Jika UAT gagal, perbaikan diarahkan ke schema/producer/migration, bukan fallback consumer.
