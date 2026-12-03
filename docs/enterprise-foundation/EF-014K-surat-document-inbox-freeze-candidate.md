# EF-014K — Surat Document Inbox Freeze Candidate

Status: Freeze candidate, pending UI UAT

## Executive Summary

Pondasi operasional domain Surat sudah diarahkan ke `tb_document_inbox`.

Target arsitektur yang dicapai:

```text
Producer
↓
Document Inbox
↓
Badge
↓
List
↓
Detail Access
```

Dengan ini, domain Surat memiliki source operasional yang sama untuk `COUNT = LIST = DETAIL`.

## Scope

Scope freeze candidate:

- Surat Masuk
- Tembusan Surat Masuk
- Disposisi Masuk
- Tembusan Disposisi

Di luar scope:

- Memorandum
- Arsip
- Surat Tugas
- PDF/template
- workflow approval Surat Keluar

## Producer Coverage

Producer yang sudah menulis `tb_document_inbox`:

| Producer | Inbox Type |
| --- | --- |
| Surat Keluar → Surat Masuk | `surat_masuk` |
| Surat Keluar → Tembusan Surat Masuk | `tembusan_surat_masuk` |
| Rekam Surat Masuk external → Surat Masuk | `surat_masuk` |
| Rekam Surat Masuk external → Tembusan Surat Masuk | `tembusan_surat_masuk` |
| Disposisi Surat Masuk → Disposisi Masuk | `disposisi_masuk` |
| Disposisi Surat Masuk → Tembusan Disposisi | `tembusan_disposisi` |

Producer dibuat idempotent berdasarkan identity:

- `inbox_type`
- `inbox_role`
- `origin_type`
- `origin_id`
- `recipient_assignment_id`

## Consumer Coverage

Consumer yang sudah membaca `tb_document_inbox`:

| Consumer | Status |
| --- | --- |
| Badge | Done |
| List | Done |
| Detail access | Done |
| Read status | Done |

## Migration Coverage

Migration terkait:

- `2026_08_04_000008_add_unique_identity_to_document_inbox.php`
- `2026_08_04_000009_backfill_document_inbox_from_sources.php`

Backfill memindahkan data existing dari:

- `tb_surat_masuk`
- `tb_tembusan_suratmasuk`
- `tb_disposisi_suratmasuk_detail`
- `tb_tembusan_disposisi_suratmasuk`

Backfill dilakukan ke `tb_document_inbox`, bukan fallback runtime.

## Internal vs External Rule

Pembeda internal/external berada pada recipient:

| Kasus | Identity | Inbox |
| --- | --- | --- |
| Internal recipient | Assignment | Masuk `tb_document_inbox` |
| External recipient | Manual label | Tidak masuk `tb_document_inbox` |
| Surat Masuk dari external | Pengirim manual, tujuan Assignment | Masuk `tb_document_inbox` untuk tujuan internal |

Prinsip:

- External sebagai penerima Surat Keluar berhenti di Surat Keluar.
- External sebagai pengirim Surat Masuk tetap masuk workflow internal karena tujuannya Assignment.

## Guardrail

Tidak ada jalur baru berupa:

- fallback runtime
- compatibility path
- legacy path baru
- dual read
- dual write
- parsing identity dari snapshot

Identity workflow tetap:

- Assignment aktif
- `recipient_assignment_id`
- snapshot assignment dari producer

Bukan:

- `auth()->id()`
- `user_id`
- `id_karyawan`
- nama pegawai

## Freeze Candidate Result

Pondasi Surat + Document Inbox siap masuk UAT UI terbatas.

UAT yang disarankan:

1. Surat Masuk internal dari Surat Keluar.
2. Surat Masuk external dari Rekam Surat Masuk.
3. Tembusan Surat Masuk.
4. Disposisi Masuk.
5. Tembusan Disposisi.
6. Validasi `badge = list = detail`.
7. Validasi read/unread setelah detail dibuka.
8. Validasi penerima manual/external tidak menghasilkan inbox internal.

Jika UAT gagal, perbaikan harus diarahkan ke:

- producer,
- schema,
- migration/backfill,
- atau canonical inbox row.

Bukan fallback consumer.
