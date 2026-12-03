# EF-014J — Detail Access from Document Inbox

Status: Implemented foundation, pending UI UAT

## Objective

Mengunci akses detail domain Surat agar konsisten dengan badge dan list yang sudah membaca `tb_document_inbox`.

Target arsitektur:

`COUNT = LIST = DETAIL`

## Detail Access Source

Detail access untuk inbox personal sekarang dibuktikan melalui `tb_document_inbox`:

| Detail | Inbox Type | Inbox Role | Origin ID |
| --- | --- | --- | --- |
| Surat Masuk | `surat_masuk` | `surat_masuk_recipient` | `tb_surat_masuk.id_surat_masuk` |
| Tembusan Surat Masuk | `tembusan_surat_masuk` | `surat_masuk_cc` | `tb_surat_masuk.id_surat_masuk` |
| Disposisi Masuk | `disposisi_masuk` | `disposition_recipient` | `tb_disposisi_suratmasuk_detail.id_disposisi_suratmasuk_detail` |
| Tembusan Disposisi | `tembusan_disposisi` | `disposition_cc` | `tb_disposisi_suratmasuk.id_disposisi_suratmasuk` |

## Notes

Outbox/creator checks tetap berdasarkan assignment pembuat karena outbox bukan inbox penerima.

Superadmin tetap admin viewer, bukan inbox personal assignment.

Kolom read lama masih diperbarui saat detail dibuka agar UI existing tetap stabil sampai seluruh consumer presentation dipindahkan.

## Files Changed

- `app/Http/Controllers/Surat/SuratController.php`
- `app/Http/Controllers/Surat/DisposisiController.php`

## Guardrail

Tidak mengubah:

- workflow
- business rule
- producer dokumen
- database schema
- template/detail rendering

Tidak menambahkan:

- fallback runtime
- compatibility path
- legacy path baru
- dual read
- dual write
- parsing identity dari snapshot

## Result

Domain Surat sekarang memiliki source operasional yang sama untuk:

- badge
- list
- detail access

Tahap berikutnya yang disarankan adalah audit freeze atau UAT terbatas untuk memastikan UI mengikuti source baru.
