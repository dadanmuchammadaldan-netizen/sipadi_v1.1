# EF-014H — Badge from Document Inbox

Status: Implemented foundation, pending UI UAT

## Objective

Memindahkan badge/bell untuk domain Surat ke `tb_document_inbox` setelah read-status disiapkan pada EF-014G.

## Badge Source

Badge berikut sekarang membaca unread row dari `tb_document_inbox`:

| Badge | Inbox Type | Inbox Role |
| --- | --- | --- |
| Surat Masuk | `surat_masuk` | `surat_masuk_recipient` |
| Tembusan Surat Masuk | `tembusan_surat_masuk` | `surat_masuk_cc` |
| Disposisi Masuk | `disposisi_masuk` | `disposition_recipient` |
| Tembusan Disposisi | `tembusan_disposisi` | `disposition_cc` |

Filter assignment:

- `recipient_assignment_id` berada dalam assignment access aktif user.
- Sekretaris tetap mengikuti assignment access yang sudah disepakati.

Filter unread:

- `status = unread`

## File Changed

- `app/Services/NotificationService.php`

## Guardrail

Tidak mengubah:

- workflow
- business rule
- producer dokumen sumber
- list
- detail
- authorization

Tidak menambahkan:

- fallback runtime
- compatibility path
- legacy path baru
- dual read
- dual write
- parsing identity dari snapshot

## Next Stage

Tahap berikutnya:

`EF-014I — List from Document Inbox`

List harus dipindahkan setelah badge agar `COUNT = LIST` mulai dikunci dari source yang sama.
