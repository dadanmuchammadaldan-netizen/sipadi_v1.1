# EF-014I — List from Document Inbox

Status: Implemented foundation, pending UI UAT

## Objective

Mulai memindahkan list operasional domain Surat ke `tb_document_inbox` agar badge dan list membaca source yang sama.

## Scope

List yang dipindahkan pada tahap ini:

- Surat Masuk
- Tembusan Surat Masuk
- Disposisi Masuk
- Tembusan Disposisi

Superadmin tetap diperlakukan sebagai admin viewer, bukan inbox personal assignment.

## Source Mapping

| List | Inbox Type | Inbox Role | Origin ID |
| --- | --- | --- | --- |
| Surat Masuk | `surat_masuk` | `surat_masuk_recipient` | `tb_surat_masuk.id_surat_masuk` |
| Tembusan Surat Masuk | `tembusan_surat_masuk` | `surat_masuk_cc` | `tb_surat_masuk.id_surat_masuk` |
| Disposisi Masuk | `disposisi_masuk` | `disposition_recipient` | `tb_disposisi_suratmasuk_detail.id_disposisi_suratmasuk_detail` |
| Tembusan Disposisi | `tembusan_disposisi` | `disposition_cc` | `tb_disposisi_suratmasuk.id_disposisi_suratmasuk` |

## Migration

Migration backfill:

`database/migrations/2026_08_04_000009_backfill_document_inbox_from_sources.php`

Backfill memindahkan data lama dari source table ke `tb_document_inbox`.

Sumber backfill:

- `tb_surat_masuk`
- `tb_tembusan_suratmasuk`
- `tb_disposisi_suratmasuk_detail`
- `tb_tembusan_disposisi_suratmasuk`

## Files Changed

- `app/Http/Controllers/Surat/SuratController.php`
- `app/Http/Controllers/Surat/DisposisiController.php`
- `database/migrations/2026_08_04_000009_backfill_document_inbox_from_sources.php`

## Guardrail

Tidak mengubah:

- workflow
- business rule
- producer dokumen
- detail rendering
- authorization policy

Tidak menambahkan:

- fallback runtime
- compatibility path
- legacy path baru
- dual read
- dual write
- parsing identity dari snapshot

## Next Stage

Tahap berikutnya:

`EF-014J — Detail Access from Document Inbox`

Target tahap berikutnya:

`COUNT = LIST = DETAIL`
