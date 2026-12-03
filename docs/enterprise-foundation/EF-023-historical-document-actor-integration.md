# EF-023 — Historical Document Actor Integration, Phase 1 Memo

## Scope

Historical display only for Memo actors: `pembuat_id`, `pemeriksa_id`, and `penandatangan_id`.

## Memo Actor Inventory

Memo retains the original employee IDs. The model also has `pembuat_assignment_id`, `pemeriksa_assignment_id`, and `penandatangan_assignment_id` relations. Explicit Assignment IDs are authoritative and are never replaced by resolver output.

## Existing Integration Point

`MemorandumController::show()` now prepares a display-only `historicalActors` map through `HistoricalMemoActorPresenter`. The Memo actor fields and workflow queries are unchanged.

## Event Timestamp Decision

Memo has no per-actor `acted_at` field. The presenter uses Memo `created_at` only as a document/action proxy. It does not use `updated_at`; missing actor/time is marked unresolved.

## Historical Assignment Resolution

Without explicit Assignment ID, EF-020 resolves `karyawan_id + created_at` against Assignment History. Resolved, ambiguous, unresolved, and conflict states are displayed without mutation or current-jabatan fallback.

## Yuris Golden Case

Yuris 902 during July resolves to Assignment 853. An event on 14 July does not resolve to 853. Existing explicit Assignment 853 remains unchanged.

## Agus Golden Case

Agus 60 during historical July resolves to Assignment 33. Assignment 860 cannot replace Assignment 33 for the earlier event.

## Explicit Assignment ID Handling

Explicit Memo Assignment IDs are returned as historical context and are not overwritten by resolver results.

## Ambiguous/Unresolved/Conflict Handling

Ambiguous displays `Ambiguous`, unresolved displays `Tidak ditemukan` or `Tanggal aksi tidak jelas`, and conflict displays `Conflict`. No candidate is forced.

## Regression Result

Memo actor IDs, workflow, approval, signing, Current Holder, Open Work, notification, and document data remain unchanged. Only the Detail Memo historical context display is extended.

## Database Safety

No database mutation, migration, table creation, backfill, or snapshot/actor update was performed.

## Files Changed

- `app/Services/Memorandum/HistoricalMemoActorPresenter.php`
- `app/Http/Controllers/Memorandum/MemorandumController.php`
- `resources/views/memorandum/show.blade.php`
- `tests/Unit/Services/Memorandum/HistoricalMemoActorPresenterTest.php`
- `docs/enterprise-foundation/EF-023-historical-document-actor-integration.md`

## Test Result

EF-020 tests: 5 passed, 11 assertions. EF-023 tests cover Yuris, post-end, Agus, explicit ID, and ambiguity.

## Out of Scope

Surat Keluar, disposisi, tembusan, inbox, notification, Current Holder, Open Work, PDF/print, and UAT.

## Recommended Next Consumer

After review, a separate read-only integration may audit Surat Keluar actors with explicit timestamp rules.
