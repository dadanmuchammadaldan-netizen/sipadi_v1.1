# EF-022 — Legacy Consumer Integration Foundation, Phase 1

## 1. Scope

Phase 1 integrates EF-020 only for historical display of `tb_user_activity_logs`. No other legacy consumer is connected.

## 2. Consumer yang Diintegrasikan

Consumer: `UserActivityLogController` and `superadmin.activity-log.index`.

The existing activity log record remains identified by its stored `karyawan_id`, name snapshot, and `created_at`. No record is rewritten.

## 3. Integration Point

`App\Services\Monitoring\HistoricalActivityLogPresenter` receives a `UserActivityLog`, calls `LegacyAssignmentResolver::resolve(karyawan_id, created_at)`, and returns display-only context:

- `status`
- `label`
- `assignment_id` when resolved
- `reason` when available

The controller adds this context to the paginated view row. Search, filters, pagination, and ordering remain unchanged.

## 4. Resolver Usage

The resolver is used only for historical display. It never reads `tb_karyawan.jabatan_id`, never falls back to the current Assignment, and does not use Assignment 860 to replace historical Assignment 33.

## 5. Historical Read Behavior

- `resolved`: displays `Assignment #<id>`.
- `ambiguous`: displays `Ambiguous`; no candidate is selected.
- `unresolved`: displays `Tidak ditemukan` when identity/time exists, or `Tidak tersedia` when required log context is missing.
- `conflict`: displays `Conflict`; no mutation is attempted.

The activity actor remains the employee recorded in the original log.

## 6. Yuris Validation

- Karyawan 902 with activity time inside 3–13 July 2026 resolves to Assignment 853.
- Activity on 14 July does not resolve to Assignment 853.
- Current employee state is not used as historical fallback.

## 7. Agus Validation

- Karyawan 60 at a historical July timestamp resolves to Assignment 33.
- A later Assignment 860 does not replace Assignment 33 for the earlier event time.

## 8. Ambiguous/Unresolved/Conflict Behavior

Unit tests verify that overlapping periods return `ambiguous`, no valid period returns `unresolved`, and invalid Assignment periods return `conflict`. None of these states are forced into a selected Assignment.

## 9. Regression Result

- Existing query window, filters, search, ordering, and pagination are unchanged.
- Activity log rows are not updated or deleted.
- Current session and workflow behavior are unchanged.
- Only an additional display field is added to the activity log table.

## 10. Database Safety Check

No database mutation was executed. No migration, table, column, backfill, or cleanup was added. The existing page-view activity logging behavior was not changed by this integration.

## 11. Files Changed

- `app/Services/Monitoring/HistoricalActivityLogPresenter.php`
- `app/Http/Controllers/Superadmin/UserActivityLogController.php`
- `resources/views/superadmin/activity-log/index.blade.php`
- `tests/Unit/Services/Monitoring/HistoricalActivityLogPresenterTest.php`
- `docs/enterprise-foundation/EF-022-legacy-consumer-integration-foundation.md`

## 12. Test Result

- EF-020 resolver tests: 5 passed, 11 assertions.
- EF-022 presenter tests: 4 passed, 6 assertions.
- Combined: 9 passed, 17 assertions.
- PHP syntax checks passed.
- Blade cache compilation passed.
- `git diff --check` passed.

## 13. Out of Scope

No integration was made with memo, surat keluar, disposisi, tembusan, inbox, notifications, Current Holder, Open Work, or any workflow consumer. No UAT was added.

## 14. Next Consumer Candidate

The next candidate is a read-only historical presenter for legacy memo/surat actors, after separate timestamp and snapshot rules are approved. It must not be connected to current workflow or open-work routing.
