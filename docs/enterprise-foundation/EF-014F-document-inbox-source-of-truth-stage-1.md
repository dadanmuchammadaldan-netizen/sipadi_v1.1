# EF-014F — Document Inbox Source of Truth Stage 1

Status: Implemented foundation, consumer switch pending

## Objective

Menyiapkan `tb_document_inbox` sebagai source operasional enterprise untuk:

- Surat Masuk
- Tembusan Surat Masuk
- Disposisi Masuk
- Tembusan Disposisi

Tahap ini belum memindahkan seluruh consumer list/badge/detail ke inbox. Tahap ini mengunci schema dan producer terlebih dahulu agar data inbox tidak ganda.

## Audit Result

Schema `tb_document_inbox` sudah memiliki identity utama:

- `inbox_type`
- `inbox_role`
- `origin_type`
- `origin_id`
- `recipient_assignment_id`
- `recipient_assignment_snapshot`
- `display_label`
- `is_actionable`
- `can_dispose`
- `status`
- `received_at`
- `read_at`

Gap yang ditemukan:

- belum ada unique identity untuk mencegah duplicate inbox row;
- beberapa producer masih menggunakan `create()` manual sehingga submit/distribusi ulang berpotensi membuat data ganda.

## Schema Change

Migration:

`database/migrations/2026_08_04_000008_add_unique_identity_to_document_inbox.php`

Unique identity:

- `inbox_type`
- `inbox_role`
- `origin_type`
- `origin_id`
- `recipient_assignment_id`

Migration juga menghapus duplicate existing berdasarkan identity tersebut sebelum unique index dibuat.

## Producer Change

Producer inbox dibuat idempotent menggunakan canonical identity yang sama dengan unique index.

File producer:

- `app/Http/Controllers/Kotakproses/SuratKeluarController.php`
- `app/Http/Controllers/Rekam/RekamSuratMasukController.php`
- `app/Http/Controllers/Surat/DisposisiController.php`

## Consumer Status

Consumer belum dipindahkan pada stage ini.

Alasan:

Jika badge/list langsung membaca `tb_document_inbox`, maka semua aksi read/open detail juga harus ikut mengubah `tb_document_inbox.status/read_at`. Jika tidak, badge dapat tetap unread walaupun dokumen sudah dibuka.

Tahap berikutnya harus memindahkan:

1. read status producer/consumer;
2. badge;
3. list;
4. detail access.

Urutan tersebut menghindari fallback runtime dan menjaga `COUNT = LIST = DETAIL`.

## Guardrail

Tidak ditambahkan:

- fallback runtime
- compatibility path
- legacy path baru
- dual read
- dual write

Perubahan ini hanya mengunci schema dan producer agar siap menjadi Source of Truth.
