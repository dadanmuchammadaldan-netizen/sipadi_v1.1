# EF-005 - Assignment Snapshot Foundation

Status: IMPLEMENTED LOCALLY

Tanggal: 2026-08-03

Mode: ARCHITECTURE IMPLEMENTATION

## 1. Tujuan

Menyiapkan pondasi snapshot Assignment First agar producer dokumen SIPADI memiliki satu cara resmi untuk menyimpan identitas assignment.

Scope EF-005 hanya foundation:

- schema snapshot,
- model snapshot,
- producer snapshot canonical.

Belum melakukan switch consumer dokumen.

## 2. Root cause

Sebelum EF-005, repo sudah memiliki:

- model `WorkflowAssignmentSnapshot`,
- method `JabatanAssignmentService::snapshotWorkflow()`.

Namun foundation belum bersih karena:

1. File migration pembentuk `tb_workflow_assignment_snapshots` belum tersedia pada migration lokal terbaru.
2. Model masih memakai primary key lama `id_workflow_assignment_snapshot`.
3. Snapshot lama masih menyimpan identity utama di `assignment_snapshot` JSON.
4. Method `snapshotWorkflow()` menerima `Karyawan` dan memanggil `ensureCurrentAssignment()`, sehingga producer snapshot masih berpotensi membuat/menentukan assignment dari user/karyawan.

Hal ini belum sesuai Assignment First.

Producer snapshot harus bekerja dari Assignment Jabatan aktif yang sudah dipilih, bukan menebak dari user/karyawan.

## 3. Schema yang disiapkan

Migration baru:

`database/migrations/2026_08_03_000003_create_workflow_assignment_snapshots_foundation.php`

Tabel:

`tb_workflow_assignment_snapshots`

Kolom canonical:

- `id`
- `source_type`
- `source_id`
- `workflow_code`
- `workflow_role`
- `assignment_id`
- `karyawan_id_snapshot`
- `karyawan_nama_snapshot`
- `jabatan_id_snapshot`
- `jabatan_nama_snapshot`
- `assignment_type_id_snapshot`
- `assignment_type_code_snapshot`
- `assignment_type_name_snapshot`
- `display_label`
- `direktorat_id_snapshot`
- `direktorat_nama_snapshot`
- `direktorat_slug_snapshot`
- `payload_json`
- `created_at`
- `updated_at`

Index:

- `assignment_id`
- `display_label`
- `direktorat_slug_snapshot`
- `source_type, source_id`

Catatan migration:

- Jika tabel belum ada, migration membuat tabel canonical baru.
- Jika tabel sudah ada, migration hanya melengkapi kolom yang belum tersedia.
- Jika tabel lama memakai `id_workflow_assignment_snapshot`, migration mengubahnya menjadi `id`.
- Untuk tabel existing, kolom baru dibuat nullable agar aman terhadap data lama.
- Producer baru tetap mengisi data snapshot secara lengkap.

## 4. Producer canonical

Service baru:

`app/Services/AssignmentSnapshotService.php`

Tanggung jawab:

- menerima `JabatanAssignment`,
- membaca relasi assignment:
  - karyawan,
  - jabatan,
  - direktorat,
  - assignment type,
- membuat `display_label`,
- menyimpan snapshot ke `tb_workflow_assignment_snapshots`.

Display label:

- `DEFINITIF` tidak ditampilkan sebagai prefix.
- PLH/PLT/PJ atau assignment type lain yang `is_prefix = true` ditempel di depan nama jabatan.

Contoh:

- `AVP Information Technology`
- `PLH VP Information Technology`

## 5. Perubahan method lama

File:

`app/Services/JabatanAssignmentService.php`

Perubahan:

`snapshotWorkflow()` tidak lagi memanggil `ensureCurrentAssignment()`.

Sekarang alurnya:

User login

↓

Active assignment sudah dipilih

↓

`selectedAssignmentFor()`

↓

`AssignmentSnapshotService::createFromAssignment()`

Jika active assignment belum dipilih atau tidak valid, producer dihentikan.

Ini bukan fallback dan bukan compatibility path. Ini guardrail producer agar data snapshot tidak dibuat dari identity yang salah.

## 6. Consumer

Belum ada consumer dokumen yang dipindahkan pada EF-005.

Consumer Surat Keluar, Surat Masuk, Disposisi, Arsip, PDF, dan UI detail belum disentuh.

Switch consumer baru boleh dilakukan setelah:

- schema snapshot tersedia,
- producer actor/recipient/inbox sudah menghasilkan data canonical,
- backfill siap.

## 7. Guardrail

EF-005 tidak menambahkan:

- fallback,
- compatibility,
- legacy path,
- dual read,
- dual write,
- parsing identity di consumer,
- lookup nama pegawai sebagai workflow identity,
- lookup jabatan runtime sebagai workflow identity.

## 8. Dampak

Dampak langsung:

- foundation snapshot tersedia;
- model snapshot memakai primary key canonical `id`;
- producer snapshot punya service resmi berbasis `JabatanAssignment`.

Dampak yang sengaja belum dilakukan:

- workflow dokumen belum diubah;
- database belum dimigrasikan pada turn ini;
- consumer dokumen belum dipindahkan.

## 9. Rekomendasi task berikutnya

TASK-EF-006 - Document Actors Foundation

Scope:

- desain/migration `tb_document_actors`,
- producer actor Surat Keluar,
- producer actor Surat Masuk,
- producer actor Disposisi,
- tanpa switch consumer sampai data actor siap.
