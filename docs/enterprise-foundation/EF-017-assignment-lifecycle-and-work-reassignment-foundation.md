# EF-017 - Assignment Lifecycle & Work Reassignment Technical Foundation

**Status:** READ-ONLY / TECHNICAL DESIGN ONLY  
**Database evidence:** local staging only, container `sipadi-sync-mysql`, database `sipadi`, host port `3308`.

## 1. Purpose

Menyusun technical foundation untuk Assignment Lifecycle dan Pengalihan Tanggung Jawab Pekerjaan tanpa mengubah source code, schema, data, UI, route, permission, atau workflow existing.

## 2. Scope

Scope meliputi assignment engine, definitive/temporary assignment, replacement, current-holder resolution, assignment end, open-work resolution, automatic/manual reassignment, historical actor, historical visibility, authorization boundary, legacy compatibility, conflicts, idempotency, transaction boundary, audit event, failure handling, dan future test foundation.

## 3. Inputs: EF-015 and EF-016

EF-015 menjadi baseline audit existing. EF-016 menetapkan assignment sebagai canonical work owner, memisahkan Current Owner dari Historical Actor, menjadikan Automatic Work Reassignment sebagai normal flow, dan menjadikan Superadmin manual reassignment sebagai exception/override.

Kedua dokumen menetapkan bahwa snapshot dan historical actor immutable, assignment lama tidak boleh diaktifkan hanya karena jabatan sama, dan ambiguity harus menjadi unresolved/exception.

## 4. Existing Assignment Lifecycle

### 4.1 Existing engine

Komponen existing:

- `App\Models\JabatanAssignment`
- `tb_jabatan_assignment`
- `JabatanAssignmentService`
- `JabatanAssignmentController`
- `tb_karyawan.current_assignment_id`

Field existing:

- `karyawan_id`
- `jabatan_id`
- `assignment_type_id`
- `status`
- `is_primary`
- `mulai_at`
- `selesai_at`

Status existing:

- `aktif`
- `tidak_aktif`

### 4.2 Creation and activation

`changeJabatan()` memilih assignment type, menonaktifkan assignment aktif lama bila type tidak mengizinkan concurrent assignment, membuat assignment aktif baru, memperbarui jabatan karyawan, dan mengisi `current_assignment_id`.

Controller dapat membuat dan mengaktifkan assignment melalui workflow administrasi existing. Saat assignment diaktifkan, assignment lain milik karyawan yang sama dapat dinonaktifkan.

### 4.3 Deactivation and end

Assignment menjadi `tidak_aktif` dan `selesai_at` diisi. Jika assignment tersebut adalah `current_assignment_id`, field tersebut dikosongkan.

Existing system belum:

- membuat replacement relation;
- menentukan current holder lintas lifecycle;
- memindahkan open work;
- mencatat work reassignment event;
- membedakan transfer automatic/manual secara lifecycle;
- menangani conflict holder secara canonical.

### 4.4 Concurrent assignment

Assignment type `PLH`, `PLT`, dan `PJS` diizinkan berjalan bersamaan oleh `allowsConcurrentAssignments()`. Existing behavior ini hanya mengizinkan multiple active assignments; belum membuktikan siapa replacement target, precedence holder, atau scope work yang harus dialihkan.

**NEED TECHNICAL VALIDATION:** business meaning dan precedence setiap concurrent assignment.

## 5. Assignment Lifecycle Technical Model

Model konseptual:

```
ASSIGNMENT CREATED
        |
ASSIGNMENT ACTIVE
        |
REPLACEMENT / TEMPORARY OVERRIDE
        |
ASSIGNMENT ENDED
        |
CURRENT HOLDER RESOLUTION
        |
OPEN WORK RESOLUTION
        |
WORK REASSIGNMENT
        |
AUDIT EVENT
```

Ini bukan daftar status database baru.

| Layer | Existing | Future technical meaning |
|---|---|---|
| Database status | `aktif`, `tidak_aktif` | Tetap compatibility state |
| Effective dates | `mulai_at`, `selesai_at` | Input validity/effective-period checks |
| Lifecycle relation | Tidak ditemukan | New foundation required |
| Work owner history | Tidak ditemukan universal | New foundation required |
| Audit event | Activity/snapshot parsial | Extension/new foundation required |
| Conflict result | Tidak ditemukan | New foundation required |

## 6. Definitive vs Temporary Assignment

Assignment type existing mencakup setidaknya `DEFINITIF`, `PLH`, `PLT`, dan `PJS`. Type code/display name berasal dari `tb_assignment_type`; tidak ada type baru yang dirancang pada EF-017.

**Definitive Assignment**

- Dapat menjadi holder normal.
- Dapat sementara digantikan.
- Dapat kembali menjadi Current Holder jika replacement relation valid.
- Aturan universal `selesai_at = NULL` belum terbukti: **OPEN DECISION**.

**Temporary Assignment**

- Memerlukan effective period yang valid.
- Dapat berakhir.
- Dapat memiliki replacement target/relation.
- Dapat memicu work reassignment.
- Tidak otomatis menjadi holder hanya karena status aktif jika precedence belum tervalidasi.

## 7. Assignment Replacement

Existing schema/code belum menyediakan relation eksplisit antara assignment definitif dan temporary replacement. `jabatan_id`, `is_primary`, `current_assignment_id`, dan status tidak cukup untuk membuktikan relation tersebut secara aman.

Technical recommendation:

- Replacement relation menjadi **NEW FOUNDATION REQUIRED**.
- Relation harus menyatakan source assignment, replacement assignment, effective period, reason/reference, dan lifecycle occurrence secara konseptual.
- Resolver dilarang memilih assignment lama hanya karena `jabatan_id` sama.
- Jika relation tidak tersedia atau ambigu, result adalah unresolved/conflict.
- Schema final belum ditentukan.

## 8. Current Holder Resolution

Logical component: `CurrentHolderResolver`; bukan instruksi membuat class.

Input minimal:

- jabatan;
- active assignments;
- assignment type;
- effective start/end;
- replacement relation;
- assignment status;
- `current_assignment_id`;
- multiple-holder conflict.

Resolution contract:

1. Filter assignment yang secara temporal belum mulai atau sudah berakhir.
2. Exclude assignment inactive/expired.
3. Apply validated replacement relation.
4. Temporary replacement valid dapat menjadi Current Holder selama periode efektif.
5. Setelah temporary end, cari definitive/replacement target yang terhubung valid.
6. `current_assignment_id` menjadi context existing, bukan satu-satunya lifecycle resolver.
7. Multiple valid candidates menghasilkan conflict/unresolved; tidak boleh memakai first/last arbitrary.
8. Tidak ada candidate menghasilkan unresolved/none; tidak boleh fallback ke current holder sembarangan.

## 9. Assignment End Processing

Logical component: `AssignmentEndProcessor`; bukan class/service implementation.

Input: assignment, effective end, lifecycle relation, dan work references.

Urutan konseptual:

1. Validasi assignment dan effective end.
2. Tentukan apakah end valid atau administrative.
3. Terapkan existing inactive lifecycle.
4. Resolve replacement/current holder.
5. Resolve open work yang dimiliki source assignment.
6. Filter eligibility.
7. Reassign eligible work secara konseptual.
8. Catat success/failure event.
9. Simpan unresolved items untuk retry/administrative handling.

Assignment end tidak berarti pekerjaan hilang, completed, atau actor berubah.

## 10. Open Work Resolution

Logical component: `OpenWorkResolver`; bukan class/service implementation.

| Modul | Primary/assignment owner | Legacy owner | Existing open evidence | Candidate / exclusion |
|---|---|---|---|---|
| Surat Masuk | `tujuan_assignment_id`, inbox `recipient_assignment_id` | `tujuan_id`, `diinput_oleh` | Document Inbox `is_actionable=1`, read/unread; no universal document status | Reassign actionable recipient work; exclude informational/history; completion rule **NEED BUSINESS DECISION** |
| Surat Keluar | pemeriksa `assignment_id`; role fields on document | pemeriksa/pembuat/penandatangan employee fields | `draft`, `revisi`, `menunggu_persetujuan`, `menunggu_ttd`; pemeriksa `pending` | Role-specific candidate; completed/batal exclude; **NEED BUSINESS DECISION** |
| Surat Tugas | pemeriksa/penandatangan assignment fields and pemeriksa rows | employee fields | document status and pemeriksa `pending` | Candidate before completion; signer transfer rule **NEED BUSINESS DECISION** |
| Memorandum | pembuat/pemeriksa/penandatangan assignment; approval `assignment_id` | `pembuat_id`, `pemeriksa_id`, `penandatangan_id` | memo statuses; approval `pending`/`menunggu_giliran` | Approval/signing candidate; creator ownership unresolved |
| Disposisi Surat Masuk | `assignment_id`, detail `kepada_assignment_id` | `kepada_id`, jabatan fields | parent `status=aktif`, detail `status_detail` | Candidate only if detail still actionable; detail completion **NEED BUSINESS DECISION** |
| Disposisi Memo | assignment snapshot/tembusan assignment, main creator legacy | `dibuat_oleh`, jabatan fields | `status=aktif` | Canonical owner unresolved; **NEED TECHNICAL VALIDATION** |
| Document Inbox | `recipient_assignment_id` | none as canonical | `is_actionable`, `status=unread/read` | Candidate if actionable; whether read is open **NEED BUSINESS DECISION** |
| Actors/recipients/snapshots | assignment and snapshot | legacy source fields | historical/informational | Never reassigned as actor records |

Open Work tidak sama dengan seluruh record berstatus aktif.

## 11. Work Reassignment

Eligibility minimum:

1. Source assignment valid.
2. Work masih open/actionable.
3. Target assignment valid dan dapat menerima responsibility.
4. Replacement/current-holder relation valid.
5. Workflow tidak melarang transfer.
6. Historical actor/snapshot tetap immutable.
7. Belum ada reassignment yang sama untuk lifecycle occurrence.

Source owner adalah canonical assignment lama. Target owner adalah assignment hasil resolver yang valid. Work identifier harus merujuk modul/type dan record identity. Completed, cancelled, informational, atau historical record dikecualikan kecuali business rule khusus disepakati.

## 12. Automatic Work Reassignment

Automatic Work Reassignment adalah **NORMAL FLOW**:

```
Temporary Assignment End
        |
Current Holder = validated target
        |
Open Work owned by source
        |
Eligibility check
        |
Work owner -> target assignment
        |
Audit success/failure
```

Berubah:

- current work owner;
- responsibility yang harus dilanjutkan.

Tidak berubah:

- historical actor;
- signer;
- creator;
- reviewer;
- approval actor;
- snapshot;
- completed record;
- audit history.

Jika target tidak valid, source ambiguous, work selesai, atau workflow locked, jangan automatic transfer; hasilkan failure/unresolved outcome.

## 13. Manual Work Reassignment

Manual reassignment adalah **EXCEPTION / OVERRIDE** oleh Superadmin, bukan normal assignment-end operator.

Technical requirements:

- source assignment;
- target assignment;
- selected work;
- reason;
- executor;
- timestamp;
- event type;
- authorization result;
- audit reference;
- duplicate prevention.

Tidak boleh mengubah actor/snapshot, menghapus history, atau memindahkan completed work tanpa business rule eksplisit.

## 14. Historical Actor Preservation

Existing sources:

- `tb_document_actors`;
- `tb_workflow_assignment_snapshots`;
- `assignment_snapshot_id`;
- `assignment_snapshot`;
- `display_label`;
- `acted_at`.

Rule teknis: Historical Actor immutable. Reassignment tidak boleh mengganti actor assignment, actor employee, role, sequence, timestamp, display snapshot, atau workflow snapshot.

Yuris yang menandatangani sebagai PLH tetap historical signer Yuris setelah current work owner berpindah ke Nur Aini.

## 15. Historical Visibility

Sumber existing yang dapat dipakai:

- document actor dan actor snapshot;
- workflow assignment snapshot;
- document recipient/inbox snapshot;
- source document dan workflow scope;
- authorization/scope existing.

Historical visibility seharusnya dihitung sebagai read/access scope terhadap historical records, bukan dengan menulis ulang owner/actor. Definitive holder dapat melihat histori periode temporary replacement sesuai authorization, tetapi tidak menjadi actor atau owner historis.

Apakah semua modul sudah memiliki data scope yang cukup untuk ini belum dapat dipastikan: **NEED TECHNICAL VALIDATION**.

## 16. Authorization Boundaries

| Capability | Conceptual boundary |
|---|---|
| Current Work Access | Current owner/authorized workflow participant dapat mengakses open work sesuai permission existing |
| Historical Visibility | Definitive holder dan authorized scope dapat membaca histori, tanpa mengubah actor |
| Manual Reassignment | Superadmin only, dengan reason dan audit |
| Administrative Override | Superadmin/emergency path, harus menghasilkan event dan tidak menghapus history |

EF-017 tidak mengubah permission existing.

## 17. Legacy Compatibility

| Data role | Canonical | Legacy | Snapshot | Fallback |
|---|---|---|---|---|
| Work ownership | assignment | employee/jabatan fields | optional historical context | unresolved jika assignment invalid |
| Actor | assignment actor | employee actor fields | actor snapshot | jangan infer dari current holder |
| Recipient | recipient assignment | employee/jabatan recipient | recipient snapshot | unresolved jika canonical absent |
| Inbox | recipient assignment | none as canonical | recipient snapshot | no arbitrary current-holder fallback |
| Workflow context | selected assignment | legacy approval employee | workflow snapshot | exception jika mismatch |

Dilarang menggunakan “current holder sekarang” sebagai fallback historical ownership.

## 18. Conflict Resolution

Conflict harus deterministic, auditable, atau menghasilkan unresolved state.

| Conflict | Result |
|---|---|
| Dua active assignment satu jabatan | Conflict; perlu validated precedence/relation |
| Dua definitive candidates | Unresolved; **NEED BUSINESS DECISION** |
| PLH dan definitive sama-sama active | Apply explicit replacement relation; tanpa relation conflict |
| Replacement chain tidak jelas | Stop automatic flow; exception |
| Assignment expired belum diproses | Detect pending end, process idempotently, jangan treat as active forever |
| `current_assignment_id` berbeda resolver | Simpan discrepancy; resolver lifecycle tidak boleh dipaksa mengikuti field tanpa evidence |
| Legacy owner berbeda canonical | Canonical valid menjadi owner; legacy discrepancy diaudit |
| Multiple concurrent PLH/PLT/PJS | Conflict kecuali precedence relation terbukti |

Tidak boleh memilih berdasarkan order database, first, last, atau timestamp semata.

## 19. Idempotency

Assignment End harus memiliki logical idempotency key yang mengikat:

- lifecycle occurrence;
- source assignment;
- effective-end occurrence;
- work identifier;
- target assignment;
- event type.

Jika proses dijalankan ulang, engine harus mendeteksi event/work transfer yang sama dan menghasilkan no-op atau retry-safe result. Work A tidak boleh dialihkan dua kali ke target yang sama dan tidak boleh menghasilkan duplicate transfer history.

Manual reassignment setelah automatic reassignment harus menjadi event baru dengan reason berbeda, bukan duplikasi silent atau penghapusan event lama.

Schema/key final belum ditentukan: **NEED TECHNICAL VALIDATION**.

## 20. Transaction Boundary

Assignment end, holder resolution, open-work selection, reassignment, dan audit memiliki consistency dependency.

Technical recommendation:

- Validasi dan resolution dapat menjadi tahap read/decision yang retryable.
- Perubahan ownership work dan pencatatan event harus diperlakukan sebagai satu consistency unit per work/lifecycle occurrence.
- Batch lintas banyak work harus dapat dilanjutkan setelah partial failure.
- Retry wajib idempotent.
- Assignment inactive tidak boleh di-rollback hanya karena satu work exception jika business policy memilih partial processing; keputusan ini **NEED BUSINESS DECISION**.
- Tidak boleh menganggap batch sukses jika sebagian work gagal tanpa result per item.

Atomic boundary final, locking, retry queue, dan partial-failure policy belum dibuktikan: **NEED TECHNICAL VALIDATION**.

## 21. Audit/Event Semantics

Event minimum:

| Event | Trigger | Result |
|---|---|---|
| `ASSIGNMENT_STARTED` | Assignment efektif | Assignment started |
| `ASSIGNMENT_ENDED` | Effective/admin end | Source inactive |
| `ASSIGNMENT_REPLACED` | Relation replacement valid | Replacement recorded |
| `WORK_REASSIGNED` | Ownership moved | Work target changed |
| `AUTOMATIC_WORK_REASSIGNED` | System after valid end | Automatic transfer |
| `MANUAL_WORK_REASSIGNED` | Superadmin override | Manual transfer |
| `REASSIGNMENT_FAILED` | Eligibility/resolution failure | Audited failure/unresolved |

Setiap event secara konseptual membawa event type, trigger, executor, source/target assignment, work/document identity, timestamp, reason, result, correlation/reference, dan lifecycle occurrence.

Belum ada table final yang dirancang pada EF-017.

## 22. Failure Handling

- Replacement tidak ditemukan: no automatic transfer; unresolved/orphan.
- Target inactive/expired: reject target; resolve next valid candidate or conflict.
- Source invalid: stop and audit failure.
- Open work tidak dapat ditentukan: no guess; exception.
- Work completed: exclude, audit no-op/exclusion.
- Workflow locked: retry or manual path berdasarkan business decision.
- Assignment conflict: stop affected scope; audit conflict.
- Duplicate reassignment: idempotent no-op.
- Partial reassignment: per-work result; retry failed items; final policy **NEED BUSINESS DECISION**.
- Historical actor missing: preserve available records, do not reconstruct from current holder.
- Legacy record tanpa canonical assignment: unresolved; no current-holder fallback.

## 23. Yuris / Nur Aini Technical Scenario

Business facts: Nur Aini definitive holder; Yuris (`karyawan_id=902`) PLH pada 03-07-2026 s/d 13-07-2026; aktivitas masih diperbarui setelah periode.

Sequence:

1. Definitive assignment Nur Aini valid dan aktif.
2. Temporary PLH assignment Yuris valid berdasarkan evidence bisnis dan replacement relation.
3. Resolver memilih Yuris sebagai Current Holder selama periode efektif.
4. Workflow Yuris merekam Historical Actor Yuris dan snapshot immutable.
5. Effective end 13-07-2026 terdeteksi.
6. Assignment Yuris menjadi inactive melalui existing lifecycle.
7. Replacement/Current Holder resolver mencari definitive Nur Aini melalui relation valid.
8. Resolver memilih Nur Aini hanya jika relation, period, status, dan target valid.
9. Open Work source Yuris diidentifikasi per module resolver.
10. Eligible work dialihkan ke assignment Nur Aini.
11. Historical actor/signer tetap Yuris.
12. Snapshot tetap immutable.
13. Nur Aini memperoleh historical visibility sesuai authorization.
14. Completed work tidak dipindahkan.
15. Semua success, exclusion, conflict, dan failure diaudit.

Assignment staging 853 tidak boleh digunakan sebagai bukti teknis PLH. Audit read-only mencatat assignment 853 sebagai DEFINITIF, tidak aktif, karyawan 902, jabatan Non aktif, tanggal 23-09-2026. Evidence yang dibutuhkan untuk validasi: appointment/assignment source resmi, effective start/end, assignment type PLH, jabatan target yang benar, definitive assignment Nur Aini, dan explicit replacement relation. Status: **NEED TECHNICAL VALIDATION**. Tidak ada data yang diperbaiki.

## 24. Technical Component Map

```
Assignment Lifecycle
        |
Assignment End Detection
        |
Replacement Resolver
        |
Current Holder Resolver
        |
Open Work Resolver
        |
Work Reassignment Engine
        |
Audit/Event Layer
```

Boundaries:

- **Assignment Lifecycle:** membaca/mengikuti existing assignment state dan effective dates.
- **End Detection:** menemukan effective/admin end tanpa mengubah actor.
- **Replacement Resolver:** memvalidasi relation dan candidate target.
- **Current Holder Resolver:** menentukan holder secara temporal dan deterministic.
- **Open Work Resolver:** memetakan ownership/status/actionability per modul.
- **Work Reassignment Engine:** memindahkan responsibility eligible dengan idempotency.
- **Audit/Event Layer:** mencatat lifecycle, transfer, failure, conflict, dan executor.

Nama komponen di atas logical design names, bukan instruksi membuat source code.

## 25. Existing vs Extension vs New Foundation

| Area | Classification | Basis |
|---|---|---|
| Assignment record/status | EXISTING | `tb_jabatan_assignment`, status aktif/tidak aktif |
| Current assignment context | EXISTING | `current_assignment_id` |
| Assignment type | EXISTING | DEFINITIF/PLH/PLT/PJS evidence code |
| Effective dates | EXISTING | `mulai_at`, `selesai_at` |
| Replacement relation | NEW FOUNDATION REQUIRED | Tidak ditemukan relation eksplisit |
| Current Holder resolver | NEW FOUNDATION REQUIRED | Existing current context bukan lifecycle resolver |
| Assignment end detection | EXTENSION REQUIRED | Existing end/deactivation belum cascade work |
| Open Work resolver | NEW FOUNDATION REQUIRED | Status/owner tersebar per modul |
| Work reassignment | NEW FOUNDATION REQUIRED | Belum ada standard mechanism |
| Historical actor preservation | EXISTING + EXTENSION REQUIRED | Actor/snapshot tersedia; freeze/consumer contract perlu |
| Historical visibility | EXTENSION REQUIRED / UNKNOWN | Data snapshot ada, authorization scope perlu validasi |
| Audit lifecycle event | NEW FOUNDATION REQUIRED | Activity logs tidak cukup sebagai lifecycle event contract |
| Legacy compatibility | EXTENSION REQUIRED | Existing coexistence perlu canonical adapter/rules |
| Idempotency | NEW FOUNDATION REQUIRED | Belum ada reassignment occurrence contract |
| Conflict handling | NEW FOUNDATION REQUIRED | Belum ada deterministic unresolved model |
| Transaction/retry policy | UNKNOWN | Perlu technical validation dan business decision |

## 26. Future Test Foundation

Tanpa membuat test code, future implementation wajib menguji:

1. Definitive assignment aktif.
2. PLH aktif dan dipilih sebagai holder.
3. PLH end.
4. Definitive holder kembali melalui relation valid.
5. Open work eligible reassigned.
6. Completed work tidak reassigned.
7. Historical actor unchanged.
8. Snapshot unchanged.
9. Historical visibility tersedia tanpa actor mutation.
10. Replacement tidak ditemukan.
11. Multiple replacement candidates.
12. Duplicate end processing.
13. Manual Superadmin reassignment.
14. Automatic reassignment.
15. Legacy record dengan assignment valid.
16. Assignment conflict.
17. Partial failure.
18. Retry/idempotency.
19. Expired target.
20. Mismatch current_assignment_id versus lifecycle resolver.
21. PLH -> PLH -> Definitif chain.
22. PLH -> definitive baru.
23. Approval/signing in progress.
24. Disposisi aktif dan informational copy.

## 27. Open Technical Decisions

- Bentuk replacement relation dan source of truth-nya.
- Precedence definitive versus temporary assignment.
- Definisi effective end dan timezone/backdate behavior.
- Apakah assignment definitif tanpa end selalu valid.
- Open/completed/actionable mapping tiap modul dan role.
- Transfer rule untuk creator, reviewer, approver, signer, disposisi, dan inbox read.
- Atomic boundary versus per-work retry.
- Partial failure policy.
- Idempotency key dan duplicate event storage.
- Conflict/unresolved representation.
- Historical visibility query scope dan authorization.
- Legacy adapter/fallback handling.
- Audit event payload, correlation, dan retention.
- Evidence assignment 853, Yuris PLH, serta relation Nur Aini.

## 28. Implementation Preconditions

Sebelum coding:

- Business owner menyelesaikan open decisions.
- Technical validation assignment/replacement evidence selesai.
- Setiap modul memiliki owner/status/actionability mapping.
- Replacement precedence disepakati.
- Conflict dan unresolved handling disepakati.
- Idempotency occurrence ditetapkan.
- Transaction/retry/partial-failure policy disetujui.
- Historical visibility authorization disepakati.
- Audit payload dan retention ditetapkan.
- Legacy consumers dipetakan.
- Golden scenario dan edge-case tests disiapkan.
- Tidak ada hardcode Yuris, Nur Aini, assignment 853, atau jabatan tertentu.

## 29. Non-Goals

EF-017 tidak melakukan migration, schema implementation, source code, service/controller/model changes, UI, route, permission implementation, database writes, data repair, production access, atau mass migration.

## 30. Conclusion

EF-017 menetapkan technical boundary untuk mewujudkan lifecycle assignment dan work reassignment tanpa merusak historical actor, snapshot, legacy compatibility, atau workflow existing. Assignment end memicu holder/open-work evaluation; Automatic Work Reassignment adalah normal flow; Manual Superadmin adalah exception. Ambiguity, conflict, dan missing canonical ownership tidak boleh diselesaikan dengan tebakan. Assignment 853 tetap **NEED TECHNICAL VALIDATION**.

**Status akhir: READ-ONLY / TECHNICAL DESIGN ONLY.**

