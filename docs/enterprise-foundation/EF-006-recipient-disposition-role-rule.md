# EF-006 - Recipient and Disposition Role Rule

Status: DRAFT ARCHITECTURE RULE

Tanggal: 2026-08-04

Mode: DOCUMENTATION ONLY

Dokumen ini tidak mengubah kode aplikasi, database, migration, producer, consumer, workflow, authorization, policy, atau UI.

## 1. Tujuan

EF-006 mengunci perbedaan role penerima dokumen dan penerima disposisi agar desain Enterprise Foundation tidak salah arah.

Khususnya:

- `Tembusan Surat Masuk` tidak boleh dianggap terminal.
- `Tembusan Disposisi` wajib dianggap terminal/informational.

Keduanya sama-sama memakai kata "Tembusan", tetapi business meaning dan hak workflow-nya berbeda.

## 2. Prinsip umum

Seluruh hak akses dan kemampuan aksi tetap berbasis Assignment First.

Identity workflow:

User Login

↓

Active Assignment

↓

Role penerima dokumen/disposisi

↓

Hak akses dan aksi

Tidak boleh memakai:

- `auth()->id()`,
- `user_id`,
- `karyawan_id`,
- nama pegawai,
- jabatan runtime,

sebagai identity workflow.

## 3. Empat role yang wajib dibedakan

| Role | Sumber | Makna | Bisa disposisi lanjut? |
| --- | --- | --- | --- |
| `surat_masuk_recipient` | Kepada Surat Masuk | Penerima utama dokumen surat | Ya, jika active assignment punya bawahan sah |
| `surat_masuk_cc` | Tembusan Surat Masuk | Penerima salinan dokumen surat | Ya, jika active assignment punya bawahan sah |
| `disposition_recipient` | Tujuan utama Disposisi | Penerima transaksi disposisi aktif | Ya, jika active assignment punya bawahan sah |
| `disposition_cc` | Tembusan Disposisi | Penerima salinan transaksi disposisi | Tidak |

## 4. Rule Tembusan Surat Masuk

`Tembusan Surat Masuk` adalah salinan dokumen surat, bukan salinan transaksi disposisi.

Business rule:

- masuk ke menu `Tembusan Surat Masuk`;
- boleh membuka detail dokumen;
- boleh melihat riwayat yang relevan;
- boleh membuat disposisi lanjut jika active assignment memiliki bawahan sah;
- tetap menghasilkan arsip/access sesuai Assignment First;
- tidak boleh dianggap terminal hanya karena namanya tembusan.

Contoh:

Surat Masuk memiliki:

- Kepada: Direktur
- Tembusan: VP IT

Jika VP IT membuka `Tembusan Surat Masuk` dan assignment VP IT memiliki bawahan, VP IT boleh membuat disposisi ke bawahannya.

## 5. Rule Penerima Disposisi

`Disposisi Masuk` adalah transaksi disposisi aktif kepada assignment tertentu.

Business rule:

- masuk ke menu `Disposisi Masuk`;
- penerima menjadi pemegang transaksi disposisi aktif;
- boleh membuat disposisi lanjut jika active assignment memiliki bawahan sah;
- detail hanya membaca transaksi disposisi aktif;
- riwayat disposisi adalah satu-satunya tempat membaca rantai penuh.

Contoh:

A disposisi ke B.

B boleh disposisi ke C jika C berada dalam struktur bawahan assignment B.

## 6. Rule Tembusan Disposisi

`Tembusan Disposisi` adalah salinan informasi atas transaksi disposisi.

Business rule:

- masuk ke menu `Tembusan Disposisi`;
- boleh membuka detail salinan disposisi;
- boleh melihat riwayat disposisi;
- tidak boleh membuat disposisi lanjut;
- terminal pada halaman `Tembusan Disposisi`;
- harus diberi keterangan bahwa sifatnya salinan informasi/arsip.

Contoh:

A disposisi ke B, dengan tembusan ke C.

- B menerima `Disposisi Masuk` dan boleh lanjut disposisi jika punya bawahan.
- C menerima `Tembusan Disposisi` dan tidak boleh lanjut disposisi.

## 7. Rule kemampuan disposisi lanjut

Kemampuan disposisi lanjut hanya boleh diberikan jika:

1. role penerima mengizinkan disposisi lanjut; dan
2. active assignment memiliki bawahan assignment/jabatan yang sah.

Role yang mengizinkan:

- `surat_masuk_recipient`
- `surat_masuk_cc`
- `disposition_recipient`

Role yang tidak mengizinkan:

- `disposition_cc`

Jika tidak ada bawahan sah, action disposisi lanjut tidak ditampilkan atau tidak tersedia sesuai UI policy.

Tidak boleh membuat fallback ke user/karyawan untuk menentukan bawahan.

## 8. Dampak ke desain schema

Schema recipient/disposition nanti harus mampu menyimpan role secara eksplisit.

Minimal harus ada konsep:

- source module,
- source document,
- recipient role,
- recipient assignment id,
- recipient assignment snapshot,
- display label,
- can dispose flag atau derived business rule yang eksplisit dari role.

Naming yang disarankan:

- `surat_masuk_recipient`
- `surat_masuk_cc`
- `disposition_recipient`
- `disposition_cc`

Catatan:

`can_dispose` boleh disimpan oleh producer jika dibutuhkan sebagai snapshot behavior. Namun rule utamanya tetap berasal dari role dan struktur assignment, bukan dari consumer yang menebak.

## 9. Dampak ke UI

UI wajib membedakan menu dan keterangan:

- `Surat Masuk`
- `Tembusan Surat Masuk`
- `Disposisi Masuk`
- `Tembusan Disposisi`

Keterangan khusus hanya wajib untuk `Tembusan Disposisi`.

Contoh label UI:

`Tembusan Disposisi - Salinan informasi, tidak untuk disposisi lanjutan.`

Jangan menaruh label terminal pada `Tembusan Surat Masuk`.

## 10. Guardrail

EF-006 melarang:

- menyamakan semua tembusan sebagai terminal;
- membuat `Tembusan Surat Masuk` tidak bisa disposisi hanya karena role-nya tembusan;
- membuat `Tembusan Disposisi` bisa disposisi lanjut;
- menentukan hak disposisi dengan `user_id`;
- menentukan hak disposisi dengan `karyawan_id`;
- fallback ke struktur lama;
- compatibility path;
- helper repair;
- parsing identity di consumer.

## 11. Rekomendasi task berikutnya

Task berikutnya:

`TASK-EF-007 - Document Actors Foundation`

Scope:

- schema `tb_document_actors`,
- model/service producer actor canonical,
- role actor workflow,
- belum switch consumer.

Setelah itu:

`TASK-EF-008 - Unified Recipient Foundation`

Scope:

- schema recipient unified,
- role penerima/tembusan dokumen,
- role penerima/tembusan disposisi,
- producer recipient canonical.
