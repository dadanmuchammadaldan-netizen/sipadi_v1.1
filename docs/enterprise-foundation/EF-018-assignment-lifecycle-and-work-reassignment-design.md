# EF-018 - Assignment Lifecycle & Work Reassignment Design

**Mode:** DESIGN + IMPLEMENTATION PLAN ONLY  
**Status:** READ-ONLY / NO IMPLEMENTATION  
**Database reference:** local staging container `sipadi-sync-mysql`, database `sipadi`, host port `3308`.

## 1. Executive Summary

EF-018 menetapkan desain final dan implementation plan konseptual untuk Assignment Lifecycle, Current Holder, Open Work, Work Reassignment, Historical Actor, dan Legacy Compatibility.

Prinsip utama:

- `assignment_id` adalah canonical identity tanggung jawab pekerjaan.
- Current Holder ditentukan oleh lifecycle, periode efektif, assignment type, dan replacement relation yang valid.
- Assignment temporary dapat coexist dengan assignment definitif.
- Assignment end memicu evaluasi Open Work, bukan perubahan actor.
- Automatic Work Reassignment adalah normal flow.
- Manual reassignment Superadmin adalah exception/override.
- Historical Actor, signer, creator, reviewer, snapshot, dan dokumen selesai immutable.
- Yuris 902 diperlakukan sebagai legacy case, bukan bukti Assignment Foundation standard.
- AF -> FF adalah standard future flow.

## 2. Existing Foundation Reference

EF-015 menemukan:

- Assignment berada pada `tb_jabatan_assignment`.
- Status existing: `aktif` dan `tidak_aktif`.
- `current_assignment_id` adalah current/workflow context, bukan lifecycle engine.
- Ownership lintas modul masih campuran assignment dan legacy employee/jabatan fields.
- Belum ada replacement relation, universal Open Work resolver, reassignment history, atau lifecycle audit contract.

EF-016 menetapkan:

- Current Owner berbeda dari Historical Actor.
- Snapshot immutable.
- Assignment lama tidak boleh diaktifkan hanya karena `jabatan_id` sama.
- Historical Visibility tidak mengubah actor atau ownership historis.
- Automatic Work Reassignment adalah normal flow.

EF-017 menetapkan technical foundation:

- Logical components: Assignment End Detection, Replacement Resolver, Current Holder Resolver, Open Work Resolver, Work Reassignment Engine, Audit/Event Layer.
- Idempotency, conflict handling, retry, dan failure harus menjadi bagian desain.
- Assignment 853 tetap **NEED TECHNICAL VALIDATION**.

## 3. Business Rules

Rules yang dianggap pasti dari brief dan baseline:

1. Karyawan dan Assignment adalah entitas berbeda.
2. Satu karyawan dapat memiliki lebih dari satu assignment.
3. PLH/PLT/PJS menggunakan assignment tambahan, bukan karyawan dummy pada standard future flow.
4. Current Holder berasal dari assignment lifecycle, bukan `karyawan_id` atau `jabatan_id` saja.
5. Temporary assignment dapat menggantikan definitive assignment selama periode valid.
6. Assignment temporary end tidak mengubah historical actor.
7. Hanya Open/Actionable Work yang dapat menjadi reassignment candidate.
8. Completed/informational record tidak dipindahkan.
9. Assignment lama tidak diaktifkan kembali tanpa replacement relation valid.
10. Legacy data tidak boleh diperbaiki atau dipaksa mengikuti pola baru pada EF-018.

## 4. Assignment Lifecycle

Conceptual flow:

```
CREATED
  -> ACTIVE
  -> TEMPORARY REPLACEMENT / OVERRIDE
  -> ENDED
  -> CURRENT HOLDER RESOLUTION
  -> OPEN WORK EVALUATION
  -> WORK REASSIGNMENT
  -> AUDIT EVENT
```

Database status existing tetap compatibility state:

- `aktif`
- `tidak_aktif`

Lifecycle relation, ownership history, conflict result, dan reassignment occurrence belum tersedia sebagai universal foundation.

## 5. Definitive vs Temporary Assignment

### Definitive

- Merepresentasikan jabatan definitif.
- Dapat menjadi Current Holder normal.
- Dapat sementara digantikan.
- Dapat kembali menjadi Current Holder jika relation valid.
- Aturan universal `selesai_at = NULL` masih **OPEN DECISION**.

### Temporary

- Menggunakan assignment type existing seperti PLH, PLT, atau PJS.
- Memiliki periode efektif.
- Dapat coexist dengan definitive assignment.
- Dapat berakhir dan memicu Open Work evaluation.
- Tidak otomatis menjadi holder hanya karena active; relation/precedence harus valid.

Tidak ada assignment type baru yang dirancang.

## 6. Current Holder Model

Logical component: `CurrentHolderResolver`.

Input:

- jabatan;
- assignment active;
- assignment type;
- effective start/end;
- replacement relation;
- status;
- `current_assignment_id`;
- conflict/multiple holder.

Resolution:

1. Exclude assignment inactive, belum mulai, atau sudah expired.
2. Validasi replacement relation.
3. Temporary replacement valid menjadi Current Holder selama effective period.
4. Setelah temporary end, resolve definitive target yang terhubung.
5. `current_assignment_id` tetap menjadi context existing, bukan satu-satunya resolver.
6. Multiple candidate menghasilkan conflict/unresolved.
7. Tidak ada candidate menghasilkan unresolved/none.
8. Tidak boleh fallback ke employee sekarang atau jabatan yang sama secara arbitrary.

## 7. Replacement Relation

Relation konseptual:

```
AF Definitive Government Market
  -> replaced temporarily by
FF PLH Government Market
  -> temporary assignment ended
AF Definitive Government Market returns
```

Relation harus dapat menjelaskan:

- source/definitive assignment;
- temporary replacement assignment;
- effective start/end;
- lifecycle occurrence;
- reason/reference;
- valid target setelah end.

Existing `jabatan_id`, `is_primary`, `current_assignment_id`, dan status tidak cukup untuk membuktikan relation. Replacement relation adalah **NEW FOUNDATION REQUIRED**. Schema final belum ditentukan.

## 8. Open Work Model

Open Work dievaluasi per work unit/responsibility, bukan sekadar `document_id`.

Eligibility minimum:

- source canonical owner valid;
- work masih open/actionable;
- target assignment valid;
- workflow mengizinkan transfer;
- target dapat menerima responsibility;
- work belum pernah dialihkan untuk lifecycle occurrence tersebut;
- historical data tetap immutable.

Record aktif tidak otomatis Open Work.

## 9. Work Reassignment Model

Yang berubah:

- current work owner;
- current responsibility;
- actionable target/inbox context bila role rule mengizinkan.

Yang tidak berubah:

- Historical Actor;
- signer;
- creator;
- reviewer;
- approval actor;
- assignment snapshot;
- document snapshot;
- audit history;
- completed document.

Source owner adalah assignment lama. Target owner adalah assignment hasil Current Holder/Replacement Resolver. Jika source atau target tidak valid, work unresolved dan tidak dipindahkan diam-diam.

## 10. Role-Aware Reassignment

| Role/work | Can reassign? | Condition | Historical invariant | Open decision |
|---|---|---|---|---|
| Pemeriksa | Candidate | Pemeriksaan belum selesai/pending dan target dapat menggantikan role | Pemeriksa lama tetap actor/record historis | Rule chain/sequence perlu validasi |
| Approver | Candidate | Approval pending/menunggu giliran dan workflow mengizinkan | Approval actor lama tidak diubah | Transfer approval in-progress **OPEN DECISION** |
| Penandatangan | Candidate terbatas | Hanya jika workflow/business rule mengizinkan sebelum tindakan | Signer yang sudah bertindak immutable | Apakah signer pending boleh dialihkan? |
| Disposisi | Candidate | Disposisi aktif dan target assignment valid | Pengirim/pelaku disposisi tetap historical | Detail completion rule **OPEN DECISION** |
| Document Inbox/recipient | Candidate | `is_actionable=1`, owner assignment valid | Recipient/snapshot lama tetap historis | Read item masih open? **OPEN DECISION** |
| Producer/creator | Umumnya tidak otomatis | Creator adalah historical actor; work responsibility harus dipisahkan | Creator tidak berubah | Canonical creator-owner distinction **OPEN DECISION** |
| Tembusan | Umumnya informational | Hanya dialihkan jika actionable dan role mengizinkan | Tembusan historis immutable | Informational copy tidak dipindahkan |
| Reviewer/finalizer | Candidate sesuai workflow | Status belum selesai dan target sah | Actor/acted_at/snapshot tetap | Role-specific rule perlu validasi |

Tidak boleh menerapkan aturan “assignment berakhir berarti semua dokumen dipindahkan”.

## 11. Historical Actor

Sumber existing:

- `tb_document_actors`;
- `tb_workflow_assignment_snapshots`;
- `assignment_snapshot_id`;
- `assignment_snapshot`;
- `display_label`;
- `acted_at`.

Historical Actor immutable. Jika FF PLH melakukan approval, record tetap menunjukkan FF dan assignment PLH setelah work owner dialihkan ke AF. Tidak boleh mengganti actor assignment, actor employee, role, timestamp, atau snapshot.

## 12. Legacy Yuris 902 Scenario

Yuris 902 adalah **LEGACY COMPATIBILITY CASE**:

- Kebutuhan PLH terjadi sebelum Assignment Foundation standard.
- Karyawan dummy/legacy context digunakan sebelum foundation.
- Assignment 853 muncul kemudian sebagai representasi/backfill.
- Periode bisnis PLH: 03-07-2026 sampai 13-07-2026.
- Ada pekerjaan yang masih aktif/in-process setelah periode tersebut.

Perlakuan teknis:

1. Baca legacy actor dan owner sesuai record existing.
2. Prioritaskan assignment/snapshot valid jika tersedia.
3. Jangan menyimpulkan seluruh lifecycle dibuat melalui Assignment Foundation.
4. Jangan mengubah actor historical menjadi assignment baru.
5. Open work legacy hanya dipertimbangkan jika canonical source/target dapat dibuktikan.
6. Record tanpa canonical assignment menjadi unresolved/orphan.
7. Tidak melakukan mass migration, repair, atau rekonstruksi sejarah.
8. Assignment 853 tidak boleh dipakai sebagai bukti PLH; staging mencatatnya sebagai DEFINITIF/tidak aktif dengan jabatan Non aktif. Status: **NEED TECHNICAL VALIDATION**.
9. Evidence yang diperlukan: appointment resmi, effective dates, assignment type PLH, target jabatan, definitive holder, replacement relation, dan work references.

Yuris menjadi test case compatibility dan exception handling, bukan template standard flow.

## 13. Future AF -> FF Scenario

Standard Assignment Foundation case:

- AF: Definitive Government Market, aktif.
- AF cuti: 01-10-2026 sampai 03-10-2026.
- FF: Definitive Marketing Ritel, aktif.
- FF: Temporary PLH Government Market, 02-10-2026 sampai 03-10-2026.

Selama PLH:

- Government Market Current Holder = FF PLH.
- Marketing Ritel Current Holder = FF Definitive.
- Dokumen yang dibuat/ditangani FF menyimpan Historical Actor FF dan snapshot FF PLH.

Setelah PLH end:

1. FF PLH menjadi tidak aktif.
2. Resolver memvalidasi relation kembali ke AF.
3. AF menjadi Current Holder Government Market jika valid.
4. Open Work FF dievaluasi per work unit.
5. Work eligible dialihkan ke AF.
6. Historical Actor tetap FF.
7. Completed document tidak dialihkan.
8. FF Definitive Marketing Ritel tetap aktif dan tidak terpengaruh.

Skenario ini adalah standard future flow dan tidak boleh dicampur dengan legacy Yuris.

## 14. Module Ownership Matrix

| Module | Work unit | Current owner | Open condition | Target | Legacy field | Reassign | Risk/decision |
|---|---|---|---|---|---|---|---|
| Surat Masuk | Recipient/inbox responsibility | `tujuan_assignment_id` / inbox recipient assignment | Actionable inbox; document completion belum universal | Valid current holder | `tujuan_id`, `diinput_oleh` | Candidate | Completion selain inbox **OPEN DECISION** |
| Surat Keluar | Pemeriksaan/approval/signing responsibility | pemeriksa assignment; role fields | pending/revisi/menunggu approval/TTD | Target role-compatible assignment | employee role fields | Role-specific | Signer/creator transfer **OPEN DECISION** |
| Surat Tugas | Pemeriksa/signing work unit | pemeriksa/penandatangan assignment | status in-process/pemeriksa pending | Target role-compatible | employee fields | Candidate sebelum selesai | Transfer rule **OPEN DECISION** |
| Memorandum | Approval/signing/disposition units | pembuat/pemeriksa/penandatangan/approval assignment | pending/menunggu giliran/in-process | Valid target assignment | pembuat/pemeriksa/penandatangan ID | Candidate role-specific | Creator owner distinction |
| Disposisi Surat Masuk | Disposition detail | `assignment_id`/ `kepada_assignment_id` | parent aktif/detail belum selesai | Current holder target | `kepada_id`, jabatan | Candidate | Detail completion **OPEN DECISION** |
| Disposisi Memo | Disposition unit | Canonical owner belum konsisten | status aktif | Unresolved until canonical mapping | `dibuat_oleh`, jabatan | Unknown | **NEED TECHNICAL VALIDATION** |
| Document Inbox | One inbox responsibility | `recipient_assignment_id` | `is_actionable=1` | Valid target | none canonical | Candidate | Read vs open **OPEN DECISION** |
| Tembusan | Informational/actionable copy | assignment bila tersedia | Actionable only | Target if role allows | employee/jabatan fields | Usually no | Do not move informational copy |
| Kotak Proses | Aggregated work units | Source module owner | Source module open condition | Source module target | legacy module fields | Delegated to source resolver | Must avoid duplicate source/inbox transfer |

## 15. Legacy Compatibility

Canonical precedence:

1. Valid assignment ownership.
2. Immutable assignment/workflow snapshot for historical context.
3. Legacy `karyawan_id`/`jabatan_id` as compatibility context.
4. Unresolved if canonical assignment is absent or contradictory.

Legacy fields must not become new source of truth when canonical assignment exists. No fallback may use “current holder sekarang” to reconstruct historical ownership. Legacy data remains readable and may be mapped only with evidence.

## 16. Audit/Event Model

Minimum conceptual events:

- Assignment started.
- Assignment ended.
- Temporary replacement created.
- Current holder changed.
- Work reassigned.
- Manual reassignment.
- Handover, if business process requires it.
- Reassignment failed.
- Reassignment skipped.

Event context:

- event type;
- trigger;
- executor/actor;
- source assignment;
- target assignment;
- work/document reference;
- timestamp;
- reason;
- result;
- lifecycle occurrence;
- correlation/reference.

Existing activity logs and snapshots are not sufficient as a universal reassignment event contract. Audit/event layer is **NEW FOUNDATION REQUIRED** or a validated extension of existing audit infrastructure. No table is created on EF-018.

## 17. Idempotency

Each reassignment must be associated conceptually with:

- source assignment;
- target assignment;
- work unit identity;
- lifecycle occurrence;
- event type;
- effective-end event.

On retry, processor detects existing successful/failed occurrence and avoids duplicate transfer history. If source is no longer current owner and target/event match, operation is a no-op. A manual reassignment after automatic reassignment is a distinct audited event, not a duplicate overwrite.

Final idempotency key/storage design: **OPEN DECISION / NEED TECHNICAL VALIDATION**.

## 18. Transaction Boundary

Recommended consistency unit per assignment lifecycle occurrence and work unit:

1. Validate end and relation.
2. Resolve current holder.
3. Discover and freeze eligible work selection.
4. Apply one work responsibility transfer.
5. Record event/result.
6. Commit or retry atomically for that work unit.

Batch processing may have per-work outcomes, but must never report all-success if partial failure exists. Retry must be idempotent. Assignment deactivation and work transfer atomicity, locking, queue/retry mechanism, and partial-failure rollback policy are **OPEN DECISIONS**.

## 19. Failure Handling

- No replacement: unresolved/orphan; no silent fallback.
- Target inactive/expired: reject target and record failure.
- Source invalid: stop affected work.
- Work not actionable: reassignment skipped.
- Work completed: skipped, never moved.
- Workflow locked: retry or manual exception according to workflow rule.
- Conflict candidates: unresolved; no arbitrary first/last selection.
- Duplicate request: idempotent no-op.
- Partial transfer: preserve per-work result and retry failed units.
- Missing historical actor: do not reconstruct from current holder.
- Legacy record without canonical assignment: compatibility exception.
- Assignment 853 mismatch: validation only; no repair.

## 20. Authorization

- **Current Work Access:** current owner/authorized workflow participant per existing permission.
- **Historical Visibility:** definitive holder and authorized scope may read historical activity; no actor mutation.
- **Manual Reassignment:** Superadmin only, with reason and audit.
- **Administrative Override:** emergency/corrective path, not normal lifecycle.

EF-018 does not change existing permissions.

## 21. Edge Cases

- Multiple active temporary assignments: conflict unless explicit precedence.
- Temporary ends while definitive holder inactive: unresolved; do not reactivate blindly.
- Replacement chain PLH -> PLH -> Definitive: each relation must be explicit.
- Temporary replaced by a new definitive holder: not a return to old holder without relation.
- Current assignment context conflicts with lifecycle resolver: discrepancy event/exception.
- Legacy employee owner conflicts with canonical assignment: canonical valid owner wins for new ownership; history remains.
- Reassignment occurs after manual transfer: distinct event with duplicate prevention.
- Work is informational but inbox actionable flag is stale: module-specific validation required.
- One document has multiple independent work units: evaluate each role/unit separately.

## 22. Test Scenarios

Future tests, without test code:

1. Definitive assignment active.
2. FF has definitive and PLH assignments concurrently.
3. PLH becomes Current Holder only during valid period.
4. PLH end returns to AF through explicit relation.
5. Marketing Ritel definitive assignment remains unaffected.
6. Eligible open work transfers to AF.
7. Completed work does not transfer.
8. Historical actor and snapshot remain unchanged.
9. Historical visibility is available without actor mutation.
10. No replacement produces unresolved.
11. Multiple candidates produce conflict.
12. Assignment 853 legacy mismatch remains untouched.
13. Legacy Yuris work is not forced into standard AF flow.
14. Automatic retry is idempotent.
15. Manual Superadmin reassignment is audited.
16. Signer/approver role restrictions apply.
17. Disposisi and inbox work unit boundaries are respected.
18. Partial failure does not report false success.
19. Legacy fields remain readable.
20. Current assignment/lifecycle mismatch is visible and auditable.

## 23. Implementation Plan

Implementation must proceed only after Open Decisions and technical validation.

### Phase 1 - Contract and evidence

- Confirm replacement relation semantics.
- Confirm module/role Open Work rules.
- Validate Yuris/assignment 853 evidence.
- Define event payload, idempotency, conflict, and orphan semantics.

### Phase 2 - Foundation backend

Potential changes, documentation only:

- Assignment lifecycle/replacement model or extension.
- Current Holder/Replacement logical services.
- Assignment end processor.
- Open Work resolver per module.
- Work Reassignment engine.
- Audit event and result handling.
- Authorization policy extension.

### Phase 3 - Consumer integration

Potential consumers:

- Surat Masuk and Document Inbox.
- Surat Keluar pemeriksa/approval/signing.
- Surat Tugas pemeriksa/signing.
- Memorandum approval/signing/disposition.
- Disposisi Surat Masuk.
- Disposisi Memo after owner validation.
- Tembusan only where actionable.

Each consumer must preserve legacy reads and snapshots during transition.

### Phase 4 - Validation and rollout

- Unit/feature tests from section 22.
- Dry-run/read-only reconciliation.
- Staging UAT with AF -> FF scenario.
- Separate legacy Yuris compatibility UAT.
- Observability and failure review.
- Controlled rollout by module.

## 24. File/Class Candidates

Candidates only; no files changed:

- `app/Models/JabatanAssignment.php`
- `app/Services/JabatanAssignmentService.php`
- New logical Current Holder/Replacement resolver.
- New logical Assignment End Processor.
- New logical Open Work resolver per module.
- New logical Work Reassignment engine.
- New event/audit service or validated existing activity-log extension.
- Existing module services/controllers as consumers only after contract approval.
- Existing policies/scopes for current and historical visibility.
- Tests under `tests/Unit` and `tests/Feature`.

Exact file boundaries are **OPEN DECISION** until implementation spike.

## 25. Migration Candidates

No migration is created by EF-018.

Potential future migration concerns, subject to schema review:

- replacement relation;
- work ownership/reassignment occurrence;
- lifecycle event/audit payload;
- conflict/unresolved result;
- idempotency key;
- module-specific ownership normalization.

Final schema must not be inferred before evidence and business decisions are complete.

## 26. Risk Analysis

Highest risks:

1. Reassigning whole documents instead of role-specific work units.
2. Changing historical actor/signer while transferring responsibility.
3. Activating old assignment by matching `jabatan_id`.
4. Treating Yuris legacy data as standard Assignment Foundation data.
5. Using current holder as historical fallback.
6. Duplicate transfers during retry.
7. Partial batch success without per-work audit.
8. Moving informational tembusan or completed records.
9. Inconsistent legacy/canonical ownership between modules.
10. Introducing lifecycle behavior before approval/workflow rules are defined.

## 27. OPEN DECISIONS

- Exact replacement relation source and precedence.
- Definitive end-date rule.
- Open/completed/actionable mapping per module and role.
- Whether read inbox is still open.
- Approval/signing/creator/disposition transfer rules.
- Tembusan actionability.
- Disposisi Memo canonical owner.
- Historical visibility authorization scope.
- Event/audit storage and retention.
- Idempotency key and duplicate policy.
- Transaction atomicity, locking, retry, and partial-failure behavior.
- Conflict/unresolved representation.
- Legacy migration scope, if any, after compatibility validation.
- Official evidence mapping Yuris PLH, assignment 853, and Nur Aini replacement.

## Conclusion

EF-018 separates legacy compatibility from standard Assignment Foundation behavior.

Yuris 902 is a legacy case requiring preservation, reconciliation, and explicit validation. AF -> FF is the standard future model: one employee may hold a definitive assignment in one position and a temporary PLH assignment in another, with Current Holder resolved per jabatan and lifecycle.

Assignment end evaluates Open Work by role and work unit. Eligible responsibility may move to a valid target; Historical Actor and snapshots never change. Automatic reassignment is normal flow, Superadmin reassignment is exception, and all ambiguity must remain auditable and unresolved until decided.

**Status: DESIGN + IMPLEMENTATION PLAN ONLY. No implementation performed.**

