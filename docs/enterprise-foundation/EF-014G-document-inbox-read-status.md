# EF-014G — Document Inbox Read Status

Status: Implemented foundation, pending UI UAT

## Objective

Menyiapkan `tb_document_inbox.status` dan `tb_document_inbox.read_at` agar siap menjadi source untuk badge/list pada tahap berikutnya.

Tahap ini belum memindahkan badge/list ke `tb_document_inbox`.

## Business Rule

Read status hanya berubah ketika assignment penerima yang sah membuka dokumen dari jalur operasionalnya.

Mapping read status:

| Jalur | Inbox Type | Inbox Role | Origin ID |
| --- | --- | --- | --- |
| Surat Masuk utama | `surat_masuk` | `surat_masuk_recipient` | `tb_surat_masuk.id_surat_masuk` |
| Tembusan Surat Masuk | `tembusan_surat_masuk` | `surat_masuk_cc` | `tb_surat_masuk.id_surat_masuk` |
| Disposisi Masuk | `disposisi_masuk` | `disposition_recipient` | `tb_disposisi_suratmasuk_detail.id_disposisi_suratmasuk_detail` |
| Tembusan Disposisi | `tembusan_disposisi` | `disposition_cc` | `tb_disposisi_suratmasuk.id_disposisi_suratmasuk` |

## Implementation

Controller read/open detail sekarang ikut menandai inbox sebagai read:

- `app/Http/Controllers/Surat/SuratController.php`
- `app/Http/Controllers/Surat/DisposisiController.php`

Service producer dibuat idempotent:

- `app/Services/DocumentInboxService.php`

## Guardrail

Tidak mengubah:

- workflow
- business rule
- authorization
- producer dokumen sumber
- badge/list consumer

Tidak menambahkan:

- fallback runtime
- compatibility path
- legacy path baru
- dual read
- dual write
- parsing identity dari snapshot

## Next Stage

Tahap berikutnya yang disarankan:

`EF-014H — Badge from Document Inbox`

Baru setelah itu:

`EF-014I — List from Document Inbox`
