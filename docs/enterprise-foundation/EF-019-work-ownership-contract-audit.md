# EF-019 - Work Ownership Contract Audit

**Mode:** READ-ONLY DESIGN / AUDIT ONLY  
**Database:** local staging `sipadi-sync-mysql`, database `sipadi`, host mapping `3308`  
**Status:** No implementation performed

## 1. Executive Summary

Audit menunjukkan bahwa Assignment-first sudah tersedia pada beberapa producer dan workflow foundation, tetapi belum ada satu universal work-unit identity. Ownership masih role-specific dan sebagian legacy.

Temuan utama:

- Assignment ownership confirmed pada Document Inbox, Surat Masuk tujuan, Surat Keluar pemeriksa, Surat Tugas pemeriksa/penandatangan, Memorandum role fields, dan Disposisi Surat Masuk.
- Approval, signing, creator, disposisi memo, tembusan, dan kotak proses memiliki semantics berbeda atau bercampur dengan legacy.
- Open condition belum universal.
- Historical Actor dan snapshot sudah memiliki struktur immutable, tetapi bukan work owner.
- OpenWorkResolver dan WorkReassignmentEngine belum tersedia.

## 2. Existing Ownership Model

Canonical evidence adalah assignment field yang memang dipakai oleh producer/consumer existing. `karyawan_id`, `jabatan_id`, legacy recipient, dan current holder tidak boleh digunakan untuk menebak owner historical jika assignment/snapshot valid tersedia.

Existing foundation:

- `tb_jabatan_assignment`
- `current_assignment_id`
- `tb_document_actors`
- `tb_document_recipients`
- `tb_document_inbox`
- `tb_workflow_assignment_snapshots`
- assignment fields pada workflow tables

`current_assignment_id` adalah selected workflow/user context, bukan bukti bahwa semua pekerjaan karyawan dimiliki assignment tersebut.

## 3. Module Mapping

| Module | Work Unit | Canonical Owner | Role | Open Condition | Actionable | Historical Actor | Snapshot | Transfer Candidate | Status |
|---|---|---|---|---|---|---|---|---|---|
| Surat Masuk | Recipient responsibility/inbox item | `tb_surat_masuk.tujuan_assignment_id`; inbox `recipient_assignment_id` | recipient/inbox recipient | Inbox `is_actionable=1`, status read/unread; document completion tidak universal | Confirmed untuk actionable inbox | sender/recipient actor bila tersedia | tujuan assignment snapshot, inbox snapshot | Recipient responsibility/inbox item; bukan document history | PARTIAL |
| Surat Keluar | Pemeriksa work unit | `tb_surat_keluar_pemeriksa.assignment_id` | pemeriksa | row `status_pemeriksa=pending`; document states menunggu persetujuan/revisi | Ya untuk pending review | actor/acted records immutable | document actor/snapshot bila tersedia | Pemeriksa pending | CONFIRMED |
| Surat Keluar | Approval/signing responsibility | Role fields dan workflow consumer; assignment canonical tidak seragam pada root document | approver/signer | `menunggu_persetujuan`/`menunggu_ttd` | Candidate, tetapi role transfer belum terbukti universal | signer/actor immutable | actor/snapshot | Role-specific only | PARTIAL |
| Surat Tugas | Pemeriksa row | `tb_surat_tugas_pemeriksa.assignment_id` | pemeriksa | `status_pemeriksa=pending` | Ya untuk pending | pemeriksa history immutable | assignment context/snapshot bila tersedia | Pending pemeriksa | CONFIRMED |
| Surat Tugas | Signer/workflow role | `penandatangan_assignment_id` | signer | document `menunggu_ttd` | Candidate dengan rule khusus | signer immutable | assignment context | Pending signer only if workflow allows | PARTIAL |
| Memorandum | Approval row | `tb_memo_approval.assignment_id` | approver/pemeriksa | `pending` atau `menunggu_giliran` | Candidate untuk approval pending | approval actor immutable | document actor/snapshot | Approval row, bukan memo history | CONFIRMED |
| Memorandum | Signer | `penandatangan_assignment_id` | signer | `menunggu_ttd` | Candidate belum terbukti | signer immutable | actor/snapshot | Role-specific | PARTIAL |
| Memorandum | Creator | `pembuat_assignment_id` bila tersedia | creator/producer | Memo in-process; owner responsibility belum sama dengan creator history | UNRESOLVED sebagai transfer candidate | creator immutable | actor/snapshot | Tidak otomatis | UNRESOLVED |
| Disposisi Surat Masuk | Disposition detail | `kepada_assignment_id`; parent `assignment_id` adalah sender/context | disposition recipient | parent `status=aktif`, detail `status_detail` | Candidate bila detail belum selesai | sender/disposition actor immutable | assignment snapshots | Detail recipient responsibility | PARTIAL |
| Disposisi Memorandum | Disposition record | Main table memakai creator/legacy fields dan assignment snapshot; canonical target tidak konsisten | disposition creator/recipient | `status=aktif` | UNRESOLVED | history/snapshot immutable | `assignment_snapshot` | No transfer without canonical owner | UNRESOLVED |
| Document Inbox | One inbox responsibility | `recipient_assignment_id` | inbox recipient | `is_actionable=1`; read/unread existing | Confirmed actionable flag; read completion unresolved | source actor immutable | recipient snapshot | Inbox responsibility | CONFIRMED |
| Tembusan | Copy/monitoring or actionable recipient | assignment pada sebagian tables; legacy employee pada lainnya | cc/informational recipient | Existing semantics differ; read/visibility may be informational | Usually no unless explicitly actionable | recipient/actor history immutable | recipient snapshot | Only actionable role if proven | PARTIAL |
| Kotak Proses | Aggregated source work unit | Depends on source module query; no single owner table | mixed workflow role | Source module status/query | Delegated to source module | source history immutable | source snapshot | Must operate per source work unit | UNRESOLVED |

## 4. Role Mapping

| Role | Existing evidence | Reassignment audit result |
|---|---|---|
| Creator/producer | `pembuat_id`, `pembuat_assignment_id`, document actor creator | Historical creator immutable; current work responsibility unresolved |
| Pemeriksa | Assignment fields and pending rows in Surat Keluar/Surat Tugas | Strongest transfer candidate when pending |
| Approver | `tb_memo_approval.assignment_id`, pending/menunggu giliran | Candidate per approval row |
| Signer | Assignment fields plus `menunggu_ttd` workflow states | Candidate only with workflow-specific rule |
| Recipient | Document recipient assignment fields | May be responsibility or informational; module-specific |
| Disposition recipient | Surat Masuk detail assignment; Memo less complete | Surat Masuk partial; Memo unresolved |
| Inbox recipient | `tb_document_inbox.recipient_assignment_id`, `is_actionable` | Confirmed candidate for actionable inbox |
| Tembusan | Assignment or legacy employee depending table | Usually informational; do not transfer without evidence |

## 5. Open Work Mapping

Observed staging status evidence:

- Document Inbox: all observed rows have `is_actionable=1`; Surat Masuk recipient and CC rows are read/unread.
- Memo approval: `pending=63`, `menunggu_giliran=20`; other rows are completed/rejected/cancelled outcomes.
- Surat Keluar pemeriksa: `pending=124`; approved/rejected are not open review work.
- Surat Tugas pemeriksa: `pending=28`.
- Disposisi Surat Masuk: parent `status=aktif`; detail status remains role-specific.
- Disposisi Memo: `status=aktif`, but canonical recipient ownership is not established.

Therefore:

- Open Work is a concrete actionable work unit, not every active document.
- Completed/cancelled/approved/rejected/historical records are excluded where existing status proves completion.
- Ambiguous status or owner is **UNRESOLVED**, not a fallback.

## 6. Historical Actor Mapping

Immutable records:

- `tb_document_actors.assignment_id`
- `tb_document_actors.assignment_snapshot_id`
- `tb_document_actors.assignment_snapshot`
- `display_label`
- `acted_at`
- workflow approval actor and timestamp
- source document creator/signer/reviewer history

Reassignment may change current responsibility only. It must never change actor, signer, creator, reviewer, approval actor, role, timestamp, or snapshot.

## 7. Snapshot Mapping

Snapshots found:

- assignment snapshot on Surat Masuk sender/recipient/input fields;
- assignment snapshot on Disposisi Surat Masuk;
- assignment snapshot on Disposisi Memo;
- document actor/recipient snapshots;
- workflow assignment snapshots;
- Document Inbox recipient snapshot.

Snapshots are historical display/context and are not current owner pointers. They must remain immutable.

## 8. Transfer Candidate Mapping

Candidate scope:

- pending pemeriksa rows;
- pending/menunggu giliran approval rows;
- pending actionable disposition detail where canonical assignment exists;
- actionable Document Inbox recipient responsibility;
- pending signer only after workflow-specific validation.

Non-transferable:

- completed documents;
- approved/rejected/cancelled rows;
- historical actors;
- creator/signature history;
- snapshots;
- informational tembusan;
- legacy records without a valid canonical assignment.

## 9. Unresolved Areas

1. No universal work-unit key across modules.
2. Root document owner versus role-level work owner is not uniform.
3. Signer transfer rules are not established.
4. Creator is historical actor but not necessarily current work owner.
5. Disposisi Memo lacks consistent canonical target assignment.
6. Tembusan actionability varies by workflow.
7. Inbox read status does not prove completed responsibility.
8. Kotak Proses is an aggregation, not an independent owner source.
9. Multiple work units may exist under one document.
10. Legacy employee-only records cannot safely be assigned to current holder.
11. Assignment 853/Yuris 902 remains legacy reference only and is not PLH evidence.

## 10. Proposed Work Ownership Contract

Proposed, not final until unresolved areas are decided:

- **Assignment** is canonical responsibility identity.
- **Work Unit** is one concrete role/responsibility record, not necessarily one document.
- **Historical Actor** is immutable.
- **Current Holder** comes from Assignment Lifecycle resolver.
- **Open Work** requires existing actionable/open evidence.
- **Reassignment** transfers current responsibility only.
- **No Guess** applies when owner, status, or target is ambiguous.
- A reassignment record must identify source assignment, target assignment, module, work type, work id, lifecycle occurrence, executor, reason, timestamp, and result.
- Each work unit is evaluated independently to avoid moving all roles on a document together.

This contract is **PARTIAL** until role and module decisions are finalized.

## 11. Impact terhadap Assignment Lifecycle Tahap 1

Tahap 1 remains valid for:

- replacement relation;
- Current Holder resolution;
- temporary end detection;
- lifecycle event/idempotency foundation.

Its end processor must not assume that holder resolution itself identifies all Open Work. A future OpenWorkResolver must consume role-specific work units and only then call reassignment.

No Historical Actor, snapshot, or legacy row should be rewritten by lifecycle processing.

## 12. Requirements untuk OpenWorkResolver

OpenWorkResolver harus:

1. Return normalized work-unit descriptors, not whole documents only.
2. Require source assignment ownership.
3. Apply module-specific open/actionable status.
4. Exclude completed, cancelled, informational, and historical records.
5. Preserve role and source document identity.
6. Distinguish inbox, approval, examination, signing, and disposition work.
7. Return unresolved when canonical ownership is absent.
8. Avoid N+1 queries and full-document loading.
9. Support idempotency/lifecycle occurrence filtering.
10. Never mutate actor or snapshot.

## 13. Requirements untuk WorkReassignmentEngine

WorkReassignmentEngine harus:

- accept one normalized work unit at a time or a bounded batch;
- require deterministic source and target assignments;
- validate target active/effective/replacement relation;
- reject completed/informational work;
- preserve actors/snapshots;
- write success, skipped, conflict, unresolved, and failure audit results;
- be idempotent;
- never use `jabatan_id`, `karyawan_id`, first, latest, or current assignment alone as fallback;
- delegate actual transition to existing workflow semantics.

## 14. Test Scenarios

Future tests:

1. Pending Surat Keluar pemeriksa transfers without changing actor.
2. Approved/rejected pemeriksa is excluded.
3. Pending Surat Tugas pemeriksa transfers.
4. Memo pending approval transfers by approval row.
5. Memo completed approval is excluded.
6. Signer pending requires explicit workflow rule.
7. Active Surat Masuk inbox with canonical recipient is candidate.
8. Read inbox behavior remains unresolved until decided.
9. Active Disposisi Surat Masuk detail with assignment candidate.
10. Disposisi Memo without canonical owner becomes unresolved.
11. Informational Tembusan is not transferred.
12. Multi-role document transfers only eligible work units.
13. Historical actor and assignment snapshot remain byte-equivalent.
14. Legacy Yuris work without assignment becomes unresolved.
15. Legacy work with valid canonical assignment can be considered.
16. Kotak Proses does not duplicate source module work.
17. Duplicate lifecycle processing is a no-op.
18. Target inactive/expired is rejected.
19. Multiple target candidates produce conflict.
20. AF -> FF work-unit reassignment preserves FF actor.

## 15. Risks

- Treating document as one work unit can transfer signer/creator/history incorrectly.
- Treating all active records as open can move completed/informational records.
- Legacy fallback can rewrite historical ownership.
- Inbox and tembusan semantics may cause duplicate responsibility.
- Root document status may not match individual role status.
- Disposisi Memo may be transferred without canonical evidence.
- Kotak Proses aggregation can duplicate work.
- A broad consumer integration can alter existing workflow transitions.

## 16. Decisions Needed

- Canonical work-unit identity format per module.
- Whether read inbox remains open/actionable.
- Signer transfer policy before signing.
- Creator/producer responsibility versus immutable creator history.
- Disposisi Memo canonical owner source.
- Tembusan actionable versus informational semantics.
- Whether recipient responsibility can be transferred independently from document status.
- Kotak Proses deduplication/source-of-truth rule.
- Approval chain transfer and sequence rules.
- Legacy employee-only work handling.
- Audit result vocabulary for unresolved/skipped/conflict.
- Work reassignment transaction boundary per role/work unit.

**Status:** READ-ONLY / DESIGN AUDIT ONLY. No implementation performed.

