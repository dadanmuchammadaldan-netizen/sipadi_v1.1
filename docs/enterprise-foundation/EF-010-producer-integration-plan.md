# EF-010 - Producer Integration Plan

Status: DRAFT ARCHITECTURE PLAN

Tanggal: 2026-08-04

Mode: DOCUMENTATION / AUDIT PLAN

Dokumen ini tidak mengubah kode aplikasi, database, migration, producer, consumer, workflow, authorization, policy, UI, PDF, atau notification.

## 1. Tujuan

EF-010 menentukan urutan integrasi producer ke foundation enterprise yang sudah disiapkan:

- `tb_workflow_assignment_snapshots`
- `tb_document_actors`
- `tb_document_recipients`
- `tb_document_inbox`

Tujuannya agar implementasi berikutnya tidak melompat ke consumer, Blade, Controller patch, atau fallback.

Urutan tetap:

Database Schema

↓

Producer

↓

Migration / Backfill

↓

Consumer Read Only

↓

UI

↓

UAT End-to-End

## 2. Checklist foundation sampai EF-010

| Tahap | Status | Output |
| --- | --- | --- |
| EF-001 | Selesai | Enterprise Document Foundation Blueprint |
| EF-002 | Selesai | Public SQL Backup Read-Only Audit |
| EF-003 | Selesai | Schema Readiness Design |
| EF-004 | Selesai | Implementation and Migration Roadmap |
| EF-005 | Selesai + migration lokal sudah dijalankan | Assignment Snapshot Foundation |
| EF-006 | Selesai | Recipient and Disposition Role Rule |
| EF-007 | Selesai + migration lokal sudah dijalankan | Document Actors Foundation |
| EF-008 | Selesai + migration lokal sudah dijalankan | Unified Recipient Foundation |
| EF-009 | Selesai + migration lokal sudah dijalankan | Document Inbox Foundation |
| EF-010 | Dokumen ini | Producer Integration Plan |

## 3. Foundation database aktif di lokal

Tabel foundation yang sudah tersedia lewat migration lokal/container:

- `tb_workflow_assignment_snapshots`
- `tb_document_actors`
- `tb_document_recipients`
- `tb_document_inbox`

Catatan:

Tabel sudah tersedia, tetapi workflow aplikasi belum memakai tabel ini sebagai source aktif.

## 4. Batas EF-010

EF-010 tidak melakukan:

- integrasi producer,
- backfill,
- consumer switch,
- perubahan UI,
- perubahan PDF,
- perubahan notification,
- perubahan authorization,
- drop legacy.

EF-010 hanya menetapkan urutan producer yang akan diintegrasikan.

## 5. Root cause producer legacy

Audit repo menunjukkan producer/consumer lama masih tersebar pada banyak area.

Contoh sumber lama:

- `tb_surat_keluar`
- `tb_surat_keluar_pemeriksa`
- `tb_penerima_surat_keluar`
- `tb_tembusan_suratkeluar`
- `tb_surat_masuk`
- `tb_tembusan_suratmasuk`
- `tb_disposisi_suratmasuk`
- `tb_disposisi_suratmasuk_detail`
- `tb_tembusan_disposisi_suratmasuk`
- jalur memorandum sebagai future alignment.

Beberapa pola legacy yang masih tampak:

- penerima berbasis `id_karyawan`;
- tembusan berbasis `id_karyawan`;
- list/badge/akses masih membaca relasi lama;
- disposisi masih punya detail/tembusan per tabel lama;
- arsip masih membutuhkan akses dari banyak sumber.

Ini belum boleh ditambal di consumer.

Yang harus dilakukan:

Producer menulis data canonical terlebih dahulu.

## 6. Producer integration order

Urutan integrasi wajib bertahap.

### 6.1 P0 - Surat Keluar Producer

Alasan:

Surat Keluar adalah asal banyak alur:

Surat Keluar

↓

Distribusi

↓

Surat Masuk

↓

Disposisi

↓

Arsip

Target producer Surat Keluar:

1. Saat surat direkam:
   - record actor `creator`.
2. Saat pemeriksa/persetujuan ditentukan:
   - record actor `reviewer` / `approver` sesuai workflow existing.
3. Saat penandatangan ditentukan:
   - record actor `signer`.
4. Saat recipient disimpan:
   - record `document_recipient` untuk Kepada assignment;
   - record `document_cc` untuk Tembusan assignment;
   - record manual recipient untuk external/custom.

Yang belum dilakukan pada tahap ini:

- generate inbox;
- switch PDF/detail/list;
- drop tabel lama.

### 6.2 P1 - Surat Keluar Distribution Producer

Alasan:

Distribusi adalah titik perubahan dari Surat Keluar ke Surat Masuk.

Target:

1. Recipient assignment `document_recipient` menghasilkan Surat Masuk.
2. Recipient assignment `document_cc` menghasilkan Tembusan Surat Masuk.
3. Recipient manual/external tidak menghasilkan Surat Masuk internal.
4. Hasil distribusi mencatat:
   - `surat_masuk_recipient`;
   - `surat_masuk_cc`;
   - inbox `surat_masuk`;
   - inbox `tembusan_surat_masuk`.

Guardrail:

Jangan ubah workflow approval/TTD.

### 6.3 P2 - Rekam Surat Masuk External Producer

Alasan:

Surat Masuk juga bisa berasal dari pihak luar.

Target:

1. Penginput menyimpan actor assignment sesuai active assignment.
2. Tujuan internal menyimpan recipient `surat_masuk_recipient`.
3. Tembusan internal menyimpan recipient `surat_masuk_cc`.
4. Pengirim external disimpan sebagai manual/source external label.
5. Inbox dibuat untuk assignment recipient/cc.

Guardrail:

External sender bukan assignment internal.

### 6.4 P3 - Disposisi Surat Masuk Producer

Alasan:

Disposisi adalah transaksi assignment-to-assignment.

Target:

1. Pengirim disposisi:
   - actor `disposition_sender`.
2. Penerima utama disposisi:
   - recipient `disposition_recipient`;
   - inbox `disposisi_masuk`.
3. Tembusan disposisi:
   - recipient `disposition_cc`;
   - inbox `tembusan_disposisi`;
   - `can_dispose = false`;
   - terminal/informational.

Guardrail:

Detail disposisi aktif hanya membaca transaksi tersebut.

Riwayat disposisi adalah satu-satunya pembaca rantai penuh.

### 6.5 P4 - Arsip Producer Alignment

Alasan:

Arsip harus membaca hasil workflow, bukan membangun ulang identity.

Target:

1. Archive access dibuat dari:
   - document actors,
   - document recipients,
   - document inbox,
   - document artifacts.
2. Assignment ownership digunakan untuk:
   - COUNT,
   - LIST,
   - DETAIL,
   - PREVIEW,
   - DOWNLOAD.

Guardrail:

Arsip tidak boleh render ulang artifact.

### 6.6 P5 - Memorandum Future Alignment

Memorandum tidak menjadi target awal producer integration.

Namun desain EF-005 sampai EF-009 harus bisa dipakai ulang untuk:

- memorandum recipient,
- memorandum disposisi,
- memorandum tembusan,
- memorandum archive.

## 7. Producer responsibilities

Setiap producer wajib menghasilkan:

- `assignment_id`,
- `assignment_snapshot_id`,
- `assignment_snapshot`,
- `display_label`,
- `manual_label` jika manual/external,
- origin reference,
- role eksplisit.

Producer tidak boleh:

- menulis snapshot kosong;
- menulis display hasil lookup consumer;
- membiarkan data berada di kolom lama lalu berharap consumer memperbaiki;
- membuat dual write tanpa rencana migration yang disetujui.

Catatan:

Selama fase integrasi, producer lama dan producer canonical dapat berada dalam satu transaksi yang sama hanya jika memang bagian dari migration menuju canonical source. Namun runtime final tidak boleh dual write.

Jika kebutuhan dual write muncul sebagai desain permanen, implementasi harus STOP dan minta keputusan arsitektur.

## 8. Consumer responsibilities

Consumer belum dipindahkan pada EF-010.

Saat nanti dipindahkan, consumer hanya boleh membaca:

- actor canonical,
- recipient canonical,
- inbox canonical,
- archive access canonical,
- artifact canonical.

Consumer tidak boleh:

- fallback;
- compatibility;
- parsing identity;
- lookup karyawan;
- lookup jabatan runtime;
- membuat display label;
- memperbaiki data kosong.

## 9. Data migration / backfill order

Backfill baru boleh dilakukan setelah producer integration strategy disetujui.

Urutan backfill:

1. Assignment snapshot readiness.
2. Actor legacy ke `tb_document_actors`.
3. Recipient legacy ke `tb_document_recipients`.
4. Surat Masuk / Tembusan / Disposisi ke `tb_document_inbox`.
5. Arsip access ke canonical assignment access.
6. Validasi count antar tabel lama dan canonical.
7. Consumer switch.
8. Legacy freeze/drop setelah UAT PASS.

## 10. Risiko integrasi

| Risiko | Dampak | Mitigasi |
| --- | --- | --- |
| Producer Surat Keluar masih user/karyawan | Actor awal salah | Integrasi mulai dari active assignment |
| Recipient lama campur internal/manual | Inbox salah terbentuk | Unified recipient wajib sebelum distribusi |
| Tembusan Surat Masuk dianggap terminal | User tidak bisa disposisi dari tembusan masuk | Pakai role `surat_masuk_cc` |
| Tembusan Disposisi bisa disposisi lanjut | Alur disposisi salah | Pakai role `disposition_cc`, terminal |
| Consumer dipindahkan sebelum data lengkap | Muncul fallback | STOP, lengkapi producer/backfill |
| Backfill gagal mapping assignment | Data tidak enterprise-ready | Masuk migration issue, bukan fallback runtime |

## 11. Rekomendasi task implementasi berikutnya

Task berikutnya:

`TASK-EF-011 - Surat Keluar Producer Integration Audit`

Mode:

READ ONLY AUDIT dulu.

Tujuan:

Audit seluruh producer Surat Keluar:

- Rekam Surat Keluar,
- Draft,
- Pemeriksa,
- Persetujuan,
- Penandatangan,
- Finalisasi/Distribusi,
- Recipient/Tembusan.

Output:

1. Producer mana yang harus menulis `tb_document_actors`.
2. Producer mana yang harus menulis `tb_document_recipients`.
3. Titik distribusi mana yang nanti menulis `tb_document_inbox`.
4. Kolom/tabel legacy yang menjadi sumber backfill.
5. Risiko arsitektur sebelum implementasi.

Setelah audit disetujui, baru masuk implementasi producer Surat Keluar.

## 12. Kesimpulan

EF-010 menetapkan bahwa integrasi producer tidak boleh dilakukan secara acak.

Urutan paling aman:

1. Surat Keluar producer.
2. Surat Keluar distribution producer.
3. Surat Masuk external producer.
4. Disposisi producer.
5. Arsip producer alignment.
6. Backfill.
7. Consumer switch.
8. UAT.

Dengan urutan ini, SIPADI bergerak ke Assignment First sebagai Source of Truth, bukan sekadar mengganti tampilan.
