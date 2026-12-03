# EF-016 - Canonical Work Ownership & Assignment Lifecycle

**Status:** READ-ONLY / DESIGN ONLY  
**Audit database:** local staging, container `sipadi-sync-mysql`, database `sipadi`, host port `3308`.

## 1. Purpose

Menetapkan kontrak konseptual canonical work ownership dan assignment lifecycle SIPADI berdasarkan EF-015, tanpa implementasi.

## 2. Scope

Mencakup Surat Masuk, Surat Keluar, Surat Tugas, Memorandum, Disposisi Surat Masuk, Disposisi Memo, Document Inbox, workflow actor/recipient, snapshot, dan audit lifecycle.

## 3. Baseline EF-015

Assignment menggunakan `tb_jabatan_assignment`, dengan lifecycle `aktif`/`tidak_aktif`. `current_assignment_id` digunakan sebagai current assignment context. Actor dan workflow snapshot sudah tersedia, tetapi belum ada universal ownership contract, open-work definition lintas modul, replacement relation, reassignment standar, atau lifecycle audit event.

Read-only staging evidence: 854 assignment (204 aktif, 650 tidak aktif), 6.403 inbox, 2.295 pemeriksa Surat Keluar, 28 pemeriksa Surat Tugas, 3.941 disposisi Surat Masuk aktif, dan 9.546 disposisi Memo aktif.

## 4. Existing Architecture

Assignment memiliki `karyawan_id`, `jabatan_id`, `assignment_type_id`, `status`, `mulai_at`, dan `selesai_at`. Modul baru menyimpan assignment dan snapshot, sedangkan consumer legacy masih menyimpan `karyawan_id`, `jabatan_id`, atau field role lama.

## 5. Terminology

- **Current Assignment:** assignment aktif yang dipilih sebagai context karyawan; tidak boleh mengubah actor historis.
- **Current Holder:** pemegang aktif jabatan berdasarkan lifecycle/replacement valid; bukan sekadar karyawan terakhir atau assignment pertama.
- **Canonical Work Owner:** assignment yang bertanggung jawab atas pekerjaan sekarang.
- **Historical Actor:** assignment/person yang benar-benar melakukan tindakan; immutable.
- **Assignment Snapshot:** salinan context saat workflow/event terjadi; immutable.
- **Assignment History:** rekaman assignment yang pernah aktif/berakhir.
- **Historical Visibility:** akses melihat histori sesuai authorization; bukan ownership atau actor.
- **Assignment Replacement:** relation eksplisit assignment pengganti dan assignment yang digantikan.
- **Open Work:** pekerjaan existing yang masih actionable menurut status/indikator modul.
- **Work Reassignment:** Pengalihan Tanggung Jawab Pekerjaan dari owner lama ke owner baru.
- **Assignment Lifecycle Event:** event audit perubahan lifecycle dan ownership.

## 6. Canonical Ownership Contract

1. `assignment_id` adalah identity canonical owner pada arsitektur Assignment-first.
2. `karyawan_id` dan `jabatan_id` boleh dipertahankan sebagai context/compatibility, tetapi tidak menggantikan assignment identity.
3. Current Owner berbeda dari Historical Actor.
4. Snapshot, actor, signer, creator, reviewer, dan audit history tidak boleh ditimpa.
5. Work selesai/informational tidak menjadi kandidat reassignment.
6. Owner ambiguous ditandai exception/orphan, bukan ditebak.

## 7. Current Holder

Current Holder mengikuti assignment lifecycle dan replacement relation yang valid. Assignment lama tidak boleh diaktifkan hanya karena `jabatan_id` sama. Assignment definitif dapat kembali menjadi holder setelah PLH/PLT/PJS berakhir hanya jika relation lifecycle valid.

Aturan definitif `selesai_at = NULL` belum terbukti sebagai business rule universal: **OPEN DECISION**.

## 8. Assignment Replacement

Model konseptual: `Definitif -> PLH/PLT/PJS -> berakhir -> Definitif`. Relation wajib eksplisit, memiliki periode efektif, assignment yang digantikan, dan bukti hubungan lifecycle. Tidak boleh disimpulkan dari jabatan yang sama.

## 9. Assignment End

Flow konseptual:

1. Effective end tercapai.
2. Assignment menjadi inactive.
3. Resolver mencari replacement/current holder valid.
4. Open Work owner lama diidentifikasi.
5. Work yang perlu diteruskan dialihkan.
6. Event lifecycle dicatat.

Assignment end tidak menghapus assignment, mengubah snapshot/actor, atau memindahkan dokumen selesai.

## 10. Work Reassignment

Pengalihan hanya memindahkan current responsibility dan canonical work owner. Tidak memindahkan historical actor, signer, creator, reviewer, approval actor, snapshot, atau audit history.

## 11. Automatic Work Reassignment

Automatic Work Reassignment adalah **normal flow** ketika assignment sementara berakhir valid. Prerequisite: end valid, target owner terbukti, source owner valid, work actionable, dan audit dapat dibuat. Jika replacement atau canonical owner tidak ditemukan, jangan menebak; tandai exception/orphan.

## 12. Manual Work Reassignment

Superadmin memiliki pengecualian **Pengalihan Tanggung Jawab Pekerjaan Secara Manual** / **Alihkan Pekerjaan** untuk emergency, perubahan cepat, replacement berbeda, atau koreksi administratif.

Minimal: source owner, target owner, alasan, executor, timestamp, event type. Automatic executor/trigger: `SYSTEM`/`ASSIGNMENT_EXPIRED`. Manual executor/trigger: `SUPERADMIN`/`MANUAL_WORK_REASSIGNMENT`. Superadmin bukan operator normal setiap assignment end.

## 13. Historical Actor

Actor menyatakan siapa yang benar-benar bertindak. Jika Yuris menandatangani saat PLH, Yuris tetap historical signer setelah ownership work dialihkan. Reassignment tidak mengubah role, sequence, timestamp, assignment, atau snapshot actor.

## 14. Historical Visibility

Pemegang definitif tetap dapat melihat histori aktivitas selama periode PLH sesuai authorization/scope. Visibility tidak berarti ia adalah actor atau owner pada periode tersebut. Dokumen tetap menampilkan Yuris sebagai actor/signer PLH.

## 15. Open Work Contract

| Modul | Canonical owner candidate / existing evidence | Open indicator | Reassign | Decision |
|---|---|---|---|---|
| Surat Masuk | `tujuan_assignment_id`; legacy `tujuan_id`; snapshot | Document Inbox `is_actionable`, status read/unread | Candidate bila actionable | **NEED BUSINESS DECISION** completion selain inbox |
| Surat Keluar | pemeriksa `assignment_id`; legacy `karyawan_id` | `draft`, `revisi`, `menunggu_persetujuan`, `menunggu_ttd`; pemeriksa pending | Candidate untuk review/approval | **NEED BUSINESS DECISION** per role |
| Surat Tugas | pemeriksa/penandatangan assignment; legacy employee | status dokumen dan pemeriksa pending | Candidate sebelum selesai | **NEED BUSINESS DECISION** |
| Memorandum | pembuat/pemeriksa/penandatangan/approval assignment | status memo; approval pending/menunggu giliran | Candidate untuk approval/signing | **NEED BUSINESS DECISION** |
| Disposisi Surat Masuk | `assignment_id`, `kepada_assignment_id`, snapshot | `status=aktif`, detail `status_detail` | Candidate sebelum selesai | **NEED BUSINESS DECISION** detail selesai |
| Disposisi Memo | legacy creator/jabatan, assignment snapshot/tembusan | `status=aktif` | Belum aman tanpa owner canonical | **NEED TECHNICAL VALIDATION** |
| Document Inbox | `recipient_assignment_id`, snapshot | `is_actionable=1`, read/unread | Candidate bila actionable | **NEED BUSINESS DECISION** read masih open? |
| Actor/recipient/snapshot | assignment + snapshot | Historical/informational | Tidak | Immutable |

## 16. Actionable vs Informational Work

Pemeriksaan, persetujuan, tanda tangan, disposisi, dan tindakan adalah kandidat actionable berdasarkan workflow existing. Dokumen selesai, actor, audit, snapshot, dan informational copy tidak dipindahkan. `is_actionable` adalah evidence inbox, bukan definisi universal semua modul.

## 17. Ownership vs Actor

Work Owner bertanggung jawab sekarang; Historical Actor benar-benar melakukan tindakan. Contoh: Yuris historical signer, Nur Aini current owner setelah reassignment. Keduanya valid dan tidak boleh disamakan.

## 18. Lifecycle Audit

Event konseptual:

- `ASSIGNMENT_STARTED`
- `ASSIGNMENT_ENDED`
- `ASSIGNMENT_REPLACED`
- `WORK_REASSIGNED`
- `MANUAL_WORK_REASSIGNED`
- `AUTOMATIC_WORK_REASSIGNED`

Audit harus menjawab assignment yang berakhir, waktu/alasan, replacement, work, source/target owner, mode automatic/manual, executor, waktu transfer, dan alasan manual.

## 19. Legacy Compatibility

Assignment menjadi canonical ownership. Legacy fields tidak dihapus dan tidak dipakai menebak historical owner bila assignment/snapshot valid tersedia. Tidak ada mass migration pada EF-016. Consumer legacy dipetakan sebelum implementasi. Invalid ownership menjadi exception/orphan.

## 20. Module Ownership Matrix

Matrix pada bagian 15 adalah baseline. Prinsipnya: assignment field adalah candidate canonical owner, legacy field adalah compatibility context, snapshot immutable, dan hanya actionable work yang dapat dipertimbangkan untuk reassignment.

## 21. Golden Scenario - Yuris / Nur Aini

1. Nur Aini adalah pemegang definitif Corporate Secretary & Risk Management.
2. Yuris Satria Herlambang (`karyawan_id=902`, assignment rujukan bisnis `853`) ditunjuk PLH, 03-07-2026 s/d 13-07-2026.
3. Yuris menjadi Current Holder selama periode efektif dan melakukan workflow.
4. Semua tindakan Yuris tetap Historical Actor Yuris, role PLH.
5. Assignment Yuris berakhir dan menjadi inactive.
6. Nur Aini kembali menjadi Current Holder hanya jika replacement relation valid.
7. Open Work Yuris diproses melalui automatic reassignment ke assignment Nur Aini.
8. Historical actor/signer tetap Yuris; dokumen selesai tidak dipindahkan.
9. Nur Aini dapat melihat histori sesuai authorization.
10. Lifecycle dan reassignment diaudit.

**Evidence caveat:** staging saat audit mencatat assignment 853 sebagai DEFINITIF, tidak aktif, karyawan 902, jabatan Non aktif, dengan tanggal 23-09-2026. Ini tidak membuktikan periode bisnis PLH dan diperlakukan sebagai **NEED TECHNICAL VALIDATION**, bukan bukti UAT.

## 22. Edge Cases

- Replacement tidak ditemukan: exception/orphan; **NEED BUSINESS DECISION**.
- Candidate lebih dari satu: tidak memilih otomatis; **NEED BUSINESS DECISION**.
- Definitive holder/replacement inactive: jangan reaktifkan sembarang assignment.
- Legacy owner tanpa canonical valid: jangan guess.
- Work tanpa owner: orphan.
- Actor ada tanpa current owner: actor tetap immutable.
- Work selesai: tidak reassigned.
- Approval/signing: candidate, tetapi perlu rule role-specific.
- Manual setelah automatic: simpan kedua event berurutan.
- Early end: gunakan effective end aktual dan audit trigger.
- PLH -> PLH -> Definitif: wajib relation chain.
- PLH -> Definitif baru: bukan return otomatis; **NEED BUSINESS DECISION**.

## 23. Open Decisions

- Definisi open/completed per status dan role.
- Apakah definitif selalu `selesai_at=NULL`.
- Apakah inbox read masih open.
- Rule transfer approval, signing, disposisi, dan creator.
- Precedence bila replacement lebih dari satu.
- Return ke holder lama atau definitive baru.
- Canonical owner Disposisi Memo.
- Perlakuan inbox lama: dipindah, copy, atau tetap.
- Orphan handling dan historical visibility authorization.
- Precedence automatic/manual dan backdated/early end.
- Validasi evidence assignment 853 sebagai PLH serta relation Nur Aini.

## 24. Non-Goals

Tidak ada migration, schema change, code, data repair, automatic reassignment implementation, UI, route, controller, service, permission implementation, bulk migration, atau historical reconstruction.

## 25. Proposed Foundation Contract

Assignment adalah canonical identity. Current Holder berasal dari lifecycle relation valid. Current Owner terpisah dari Historical Actor. Snapshot immutable. Assignment end memicu automatic reassignment untuk actionable work. Manual reassignment hanya exception Superadmin. Completed/informational record tidak dipindahkan. Legacy menjadi compatibility context. Ambiguity menjadi exception/orphan. Historical Visibility tidak mengubah ownership/actor.

## 26. Implementation Preconditions for EF-017

Selesaikan Open Decisions, konfirmasi mapping setiap modul/role, tetapkan replacement precedence, definisi actionable/completed, legacy fallback, evidence Yuris/Nur Aini, authorization historical visibility, audit payload, orphan handling, dan UAT tanpa hardcode karyawan.

## 27. Conclusion

EF-016 menetapkan assignment sebagai canonical identity tanggung jawab pekerjaan, memisahkan current owner dari historical actor, dan menetapkan Automatic Work Reassignment sebagai normal flow setelah assignment end yang valid. Snapshot, actor, signer, dan dokumen selesai tetap immutable. Manual Superadmin hanya override/emergency.

## 28. Locked Enterprise Business Rules (Aturan Baku SIPADI)

Bagian ini mengunci secara resmi business rule fundamental SIPADI mengenai kepemilikan pekerjaan (*work ownership*), siklus hidup assignment (*assignment lifecycle*), dan pemisahan tegas antara pekerjaan berjalan (*current work*) dengan rekaman historis (*historical record / archive*). Aturan ini menjadi acuan mutlak bagi seluruh pengembangan modul berikutnya.

### 28.1. Current Work
- Kotak Proses dan seluruh menu pekerjaan aktif (Draft, Persetujuan, Pemeriksa, Finalisasi, Status Berjalan, Disposisi Masuk Aktif) menggunakan **Assignment aktif / current scope** user yang sedang login.
- User hanya memproses pekerjaan yang menjadi wewenang dan tanggung jawab assignment-nya yang sedang berstatus aktif.

### 28.2. Historical Work
- Pekerjaan atau dokumen masa lalu (dokumen selesai, rekaman historis, naskah dinas periode lampau) **tetap mempertahankan Historical Assignment dan Historical Actor**.
- Identitas historis dokumen tidak boleh diubah atau disesuaikan dengan kondisi jabatan masa kini.

### 28.3. Assignment Lama (Mutasi Pegawai)
Jika seorang pegawai/user berpindah jabatan atau berganti penugasan:
- Assignment lama secara otomatis menjadi **tidak aktif** (`status = tidak_aktif`).
- Assignment lama **tidak boleh digunakan** untuk mengembalikan atau memunculkan kembali pekerjaan masa lalu ke dalam Kotak Proses / menu pekerjaan aktif.
- **Dilarang melakukan fallback global** dari assignment lama ke `karyawan_id` hanya agar pekerjaan lama tampil di menu pekerjaan aktif atau Kotak Proses.

### 28.4. Assignment Baru
- Assignment baru yang berstatus aktif **hanya digunakan untuk current work** yang memang berkaitan dengan penugasan pada assignment baru tersebut.
- Assignment baru tidak mewarisi daftar antrean pekerjaan dari assignment lama pegawai di unit/jabatan sebelumnya.

### 28.5. Arsip
- Seluruh dokumen historis **tetap harus dapat ditemukan di ARSIP**, meskipun assignment yang terkait dengan pembuatan, penandatanganan, pemeriksaan, atau penerimaan dokumen tersebut sudah tidak aktif.
- Penonaktifan assignment akibat mutasi tidak boleh menghilangkan akses terhadap dokumen historis pada modul Arsip.

### 28.6. Pencarian Arsip
Modul **ARSIP** wajib mendukung pencarian rekaman historis (*historical record*) minimal berdasarkan:
1. **Nomor Dokumen**
2. **Nama Karyawan / Pegawai**
3. **Tanggal / Periode Dokumen**
4. **Jenis Dokumen**

*Contoh Studi Kasus Mutasi:*
> Pegawai Agus Suharjono memiliki dokumen saat masih memegang **Assignment #33**.  
> Setelah dimutasi dan memegang **Assignment #859**:  
> - Dokumen lama saat Assignment #33 **tidak boleh muncul kembali** sebagai current work di Kotak Proses Agus.  
> - Dokumen lama tersebut **tetap dapat ditemukan di ARSIP** berdasarkan pencarian nama Agus Suharjono atau nomor dokumen terkait.

### 28.7. Historical Record (Prinsip Immutability)
Perubahan atau penonaktifan Assignment **TIDAK BOLEH**:
1. Mengubah actor historis (*historical actor*);
2. Memindahkan historical actor ke assignment baru;
3. Menghapus dokumen historis;
4. Mengaktifkan kembali assignment lama;
5. Membuat historical work kembali menjadi current work di antarmuka pekerjaan aktif.

### 28.8. Matriks Pemisahan Konsep

| Domain | Dasar Acuan / Mekanisme | Ruang Lingkup |
|---|---|---|
| **CURRENT WORK** | **Assignment Aktif** (`status = aktif`) | Pekerjaan berjalan yang memerlukan aksi/tindak lanjut |
| **HISTORICAL WORK** | **Historical Assignment / Historical Actor** | Catatan permanen tindakan dan keputusan masa lalu |
| **MENU AKTIF (Kotak Proses)** | **Current Scope** | Antrean kerja operasional saat ini |
| **ARSIP** | **Historical Search** | Penelusuran menyeluruh rekam jejak dokumen dinas |

**Status akhir: READ-ONLY / DESIGN ONLY.**

