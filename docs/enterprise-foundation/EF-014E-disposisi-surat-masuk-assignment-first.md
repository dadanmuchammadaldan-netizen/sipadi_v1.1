# EF-014E — Disposisi Surat Masuk Assignment First

Status: Implemented foundation, pending UI UAT

## Ringkasan

Tahap ini memindahkan producer dan consumer aktif Disposisi Surat Masuk ke prinsip Assignment First.

Identity operasional Disposisi Surat Masuk sekarang berada pada:

- `tb_disposisi_suratmasuk.assignment_id`
- `tb_disposisi_suratmasuk.assignment_snapshot`
- `tb_disposisi_suratmasuk_detail.kepada_assignment_id`
- `tb_disposisi_suratmasuk_detail.kepada_assignment_snapshot`
- `tb_tembusan_disposisi_suratmasuk.assignment_id`
- `tb_tembusan_disposisi_suratmasuk.assignment_snapshot`

Kolom karyawan lama yang masih ada pada tabel hanya dipertahankan sebagai data teknis schema lama, bukan identity workflow.

## Producer

Producer submit Disposisi Surat Masuk:

1. membaca assignment aktif pembuat;
2. menyimpan snapshot pembuat;
3. menerima daftar tujuan berdasarkan `tb_jabatan_assignment.id`;
4. menyimpan snapshot penerima;
5. menyimpan Tembusan Disposisi berdasarkan assignment;
6. membuat `tb_document_inbox` untuk penerima disposisi dan tembusan disposisi.

Tidak ada dual-write ke tabel legacy `tb_disposisi_surat`.

## Consumer

Consumer yang dipindahkan:

- Disposisi Masuk list
- Disposisi Keluar list
- Detail Disposisi Masuk/Keluar authorization
- Tanggapan Disposisi
- Tembusan Disposisi list/detail/read flag
- Badge/notification Disposisi Surat Masuk

Semua jalur aktif membaca assignment ownership.

## Guardrail

Tidak ditambahkan:

- fallback
- compatibility
- legacy path baru
- dual read
- dual write
- parsing identity dari snapshot

## Catatan UAT

UAT perlu dilakukan lewat UI untuk:

1. A membuat disposisi ke B.
2. B melihat Disposisi Masuk.
3. B membuat disposisi lanjutan ke C.
4. Disposisi Keluar B hanya menampilkan penerima C.
5. Tembusan Disposisi muncul sebagai salinan/read-only dan tidak menjadi jalur disposisi lanjutan.
6. Badge Disposisi Masuk sama dengan List.
7. Badge Tembusan Disposisi sama dengan List.
