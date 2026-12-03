# EF-021 — Legacy Consumer Compatibility Audit

## 1. Executive Summary

Audit dilakukan read-only terhadap source code dan staging database `sipadi-sync-mysql`/`sipadi`. Tidak ada perubahan source, database, workflow, dokumen, actor, snapshot, atau backfill.

Assignment History adalah sumber kebenaran historis. Consumer baru sudah menggunakan Assignment, tetapi beberapa consumer lama masih menyimpan atau membaca `karyawan_id` dan dapat menampilkan jabatan karyawan saat ini untuk data lama. Consumer legacy tersebut membutuhkan compatibility read melalui EF-020, bukan perubahan data.

Jumlah consumer utama yang diaudit: 12 consumer wajib, ditambah 8 consumer terkait disposisi, tembusan, arsip, notifikasi, dan producer Assignment Foundation.

## 2. Consumer Inventory

| Consumer | Actor/Recipient | Assignment ID | Event Time | Historical Need | Resolver | Current Workflow | Status |
|---|---|---|---|---|---|---|---|
| `tb_memo` | pembuat/pemeriksa/penandatangan | Assignment fields tersedia untuk sebagian actor | `created_at`; timestamp actor tidak eksplisit | Jabatan actor lama perlu direkonstruksi | Ya untuk historical read | Legacy actor fields | `LEGACY_RESOLVER_REQUIRED` |
| `tb_memo_approval` | approver | `assignment_id` + `karyawan_id` | `tanggal`, fallback `created_at` | Rendah bila Assignment ID valid; audit identity tetap diperlukan | Tidak untuk explicit Assignment ID | Assignment-aware approval | `ASSIGNMENT_NATIVE` |
| `tb_memo_penerima` | recipient | `assignment_id` + `karyawan_id` | `created_at` | Rendah bila Assignment ID valid | Tidak untuk explicit Assignment ID | Assignment-aware recipient | `ASSIGNMENT_NATIVE` |
| `tb_surat_keluar` | creator/reviewer/signer | Assignment fields tidak lengkap pada legacy actor utama | `created_at`; action timestamp tidak eksplisit | Ya untuk historical actor | Ya untuk read-only history | Mixed legacy/current | `LEGACY_RESOLVER_REQUIRED` |
| `tb_surat_keluar_pemeriksa` | reviewer | `assignment_id` + `karyawan_id` | `tanggal_keputusan`, fallback `created_at` | Rendah untuk rows dengan Assignment ID | Tidak untuk explicit Assignment ID | Assignment-aware | `ASSIGNMENT_NATIVE` |
| `tb_surat_tugas_pemeriksa` | reviewer | `assignment_id` + `karyawan_id` | `tanggal_keputusan`, fallback `created_at` | Rendah untuk rows dengan Assignment ID | Tidak untuk explicit Assignment ID | Assignment-aware | `ASSIGNMENT_NATIVE` |
| `tb_surat_tugas_personil` | personnel | `assignment_id` + `karyawan_id` | `created_at` | Rendah untuk rows dengan Assignment ID | Tidak untuk explicit Assignment ID | Assignment-aware | `ASSIGNMENT_NATIVE` |
| `tb_document_actors` | actor | `assignment_id`, snapshot | `acted_at`, fallback `created_at` | Snapshot comparison diperlukan | Tidak; explicit Assignment tetap authoritative | Current actor foundation | `CURRENT_WORKFLOW_NATIVE` |
| `tb_document_recipients` | recipient | `assignment_id`, snapshot | `created_at` | Snapshot comparison diperlukan | Tidak; explicit Assignment tetap authoritative | Current recipient foundation | `CURRENT_WORKFLOW_NATIVE` |
| `tb_document_inbox` | workflow recipient/open work | `recipient_assignment_id`, snapshot optional | `received_at` | Open-work audit memakai Assignment langsung | Tidak untuk remap otomatis | Assignment-based workspace | `CURRENT_WORKFLOW_NATIVE` |
| `tb_user_activity_logs` | audit actor | Hanya `karyawan_id` | `created_at` | Ya jika jabatan historical ditampilkan | Ya untuk read-only display | Audit log legacy | `LEGACY_READ_ONLY` |
| `tb_arsip_access_log` | archive accessor | Hanya `karyawan_id` | `created_at` | Ya jika identity historical perlu jabatan | Ya untuk read-only display | Audit log legacy | `LEGACY_READ_ONLY` |
| Disposisi tables | creator/target | Mixed `assignment_id`/employee ID | `created_at`, `tanggal`, `ditanggapi_pada` | Ya untuk legacy target/creator | Ya untuk historical read | Mixed | `LEGACY_RESOLVER_REQUIRED` |
| Tembusan tables | recipient | Umumnya Assignment ID; beberapa legacy employee ID | `created_at`, read timestamp | Snapshot/Assignment read diperlukan | Conditional | Assignment-aware where ID exists | `ASSIGNMENT_NATIVE` |
| `NotificationService` | workspace visibility | Assignment IDs plus legacy fallback | Depends on source record | Tidak boleh memakai resolver untuk current work | Tidak | Mixed current/legacy fallback | `CONFLICT` |
| `CurrentHolderResolver` | current holder | Assignment | requested `at` timestamp | Tidak historical actor | Tidak | Assignment Foundation | `CURRENT_WORKFLOW_NATIVE` |
| Work Reassignment adapters | open responsibility | Assignment source/target | transfer event | Tidak reconstruct actor | Tidak | Assignment lifecycle | `CURRENT_WORKFLOW_NATIVE` |
| New document producers | creator/recipient/actor | Explicit Assignment ID | creation/action flow | Tidak untuk data baru | Tidak | Assignment Foundation | `CURRENT_WORKFLOW_NATIVE` |

## 3. Consumer Classification

- `ASSIGNMENT_NATIVE`: approval, recipient, pemeriksa, personil, tembusan, actor/recipient foundation.
- `LEGACY_RESOLVER_REQUIRED`: memo/surat actor lama dan disposisi yang hanya menyimpan employee identity atau timestamp dokumen.
- `LEGACY_READ_ONLY`: activity/access logs; resolver hanya boleh membantu tampilan histori.
- `CURRENT_WORKFLOW_NATIVE`: Current Holder Resolver, inbox/open-work adapters, document producers.
- `CONFLICT`: notification/workspace paths yang mencampur Assignment ID dengan fallback `karyawan_id` atau `current_assignment_id`.
- `UNRESOLVED`: actor lama tanpa timestamp tindakan spesifik.

## 4. Historical Timestamp Analysis

Prioritas event time:

1. `acted_at`.
2. `received_at`.
3. `tanggal_keputusan`, `tanggal` approval, atau timestamp aksi domain.
4. `created_at`.
5. Tanggal dokumen hanya sebagai konteks tambahan.

`updated_at` tidak digunakan sebagai event time. `tb_memo` dan `tb_surat_keluar` tidak menyediakan timestamp terpisah untuk setiap actor, sehingga historical actor mapping dapat berstatus `DATE_SOURCE_UNCLEAR`.

## 5. Yuris Golden Case

Assignment 853 milik Karyawan 902 berlaku sampai `2026-07-13 23:59:59`. Record Juli dalam periode tersebut dapat dipetakan ke Assignment 853.

Record setelah batas tersebut tidak boleh otomatis dipetakan ke 853:

- Inbox `5074`: received `2026-07-14 11:53:34`, actionable, masih recipient 853; existing open work/conflict.
- Inbox `5079`: received `2026-07-14 13:58:55`, actionable, masih recipient 853; post-end new work/conflict.
- Memo approval `3457`: action `2026-07-14 09:26:19`, assignment 853; workflow conflict.

Kesimpulan: 853 adalah historical actor/recipient yang valid sampai batas akhir, bukan current holder pada 14 Juli.

## 6. Agus Golden Case

Data legacy Juli menunjukkan Karyawan 60 menggunakan Assignment 33:

- Memo approval 14–15 Juli menggunakan `karyawan_id=60`, `assignment_id=33`.
- Memo penerima menggunakan Karyawan 60/Assignment 33.
- Surat keluar pemeriksa menggunakan Karyawan 60/Assignment 33.
- Inbox `5072` pada `2026-07-14 11:53:34` menunjuk Assignment 33.

Assignment 860 hanya modern representation dan tidak digunakan sebagai bukti histori sebelum pembentukannya. Historical mapping tetap: Karyawan 60 → Assignment 33.

## 7. Current Holder vs Historical Actor

- Historical actor: gunakan Assignment ID eksplisit atau EF-020 berdasarkan `karyawan_id + event_time`.
- Current holder: gunakan `CurrentHolderResolver`/Assignment Foundation.
- Legacy resolver tidak boleh menentukan routing baru atau current holder.
- Snapshot tidak boleh mengalahkan Assignment History.

## 8. Open Work vs Historical Data

Inbox dan approval dengan status aktif/pending adalah open work, bukan sekadar histori. Transfer open work harus melalui Work Reassignment Foundation. Historical actor dan dokumen lama tidak boleh diubah hanya untuk memperbaiki current responsibility.

Inbox 5074 adalah open work lama yang masih tertahan pada 853. Inbox 5079 adalah pekerjaan baru yang salah diarahkan ke 853. Keduanya adalah conflict audit, bukan alasan untuk mengubah histori.

## 9. Consumer yang Membutuhkan Resolver

1. Historical display `tb_memo` dan `tb_surat_keluar` yang hanya memiliki actor employee ID.
2. Disposisi/tembusan legacy yang tidak memiliki Assignment ID.
3. Activity/access log ketika tampilan jabatan pada waktu lampau diperlukan.
4. Arsip lama yang menyimpan snapshot/employee ID tanpa Assignment formal.

Resolver hanya dipakai saat membaca/merekonstruksi histori dengan timestamp yang memadai.

## 10. Consumer yang Tidak Boleh Memakai Resolver

1. Current Holder Resolver.
2. New document/workflow producers.
3. Document Inbox/open-work transfer.
4. Current workspace visibility.
5. Assignment lifecycle and replacement processing.

Consumer tersebut harus memakai Assignment Foundation dan status/periode current, bukan melakukan historical reconstruction.

## 11. Conflict / Unresolved Cases

- Inbox 5074 dan 5079 masih menunjuk Assignment 853 setelah end time.
- Memo approval 3457 masih menunjuk 853 setelah end time.
- Notification/workspace code memiliki fallback employee ID dan `current_assignment_id`; perlu keputusan arsitektur terpisah agar historical fallback tidak memengaruhi current workflow.
- Actor creator/reviewer/signer pada memo dan surat keluar tidak memiliki timestamp actor spesifik.
- Record tanpa Assignment ID dan tanpa event timestamp yang jelas berstatus `UNRESOLVED`/`DATE_SOURCE_UNCLEAR`.

## 12. Recommended Integration Order

1. Historical read-only presentation untuk memo/surat legacy.
2. Disposisi dan tembusan legacy read paths.
3. Arsip and access-history presentation.
4. Explicit classification of inbox/open-work conflicts.
5. Separate current workspace query audit.
6. Do not alter actor, snapshot, or legacy documents during integration.

## 13. Recommended EF-022 Scope

EF-022 sebaiknya membatasi diri pada read-only Historical Assignment Adapter:

- menerima `karyawan_id` dan event time;
- memanggil EF-020;
- mengembalikan historical Assignment display data;
- menolak ambiguity/conflict tanpa fallback ke `tb_karyawan.jabatan_id`;
- tidak dipakai oleh current workflow, current holder, atau open-work transfer.

## 14. Read-only Confirmation

Audit ini tidak mengubah database staging, source code consumer, `.env`, workflow, historical actor, snapshot, atau dokumen. Tidak ada migration, backfill, repair, atau koneksi production. EF-022 tidak diimplementasikan dan resolver tidak dihubungkan ke consumer apa pun.
