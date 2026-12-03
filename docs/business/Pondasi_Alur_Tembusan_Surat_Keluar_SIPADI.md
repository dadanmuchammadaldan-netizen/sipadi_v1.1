# Pondasi Alur Tembusan Surat Keluar SIPADI

## Tujuan

Dokumen ini menjadi acuan permanen untuk alur Tembusan Surat Keluar. Tembusan Surat Keluar dilihat dari perspektif actor atau pelaku surat, sedangkan Tembusan Surat Masuk adalah sisi penerima.

## Peran

- **Actor/pelaku/penandatangan** adalah pemilik perspektif Tembusan Surat Keluar. Actor ditentukan dari pembuat, penandatangan, penandatangan lain, pemeriksa, dan actor assignment yang tersimpan pada surat.
- **Recipient tembusan** adalah pihak yang menerima tembusan. Recipient internal disimpan sebagai row pada `tb_tembusan_suratkeluar`; status bacanya bersumber dari pasangan recipient pada `tb_tembusan_suratmasuk.dilihat_tembusan_at`.
- **Recipient custom** adalah penerima tanpa `assignment_id` yang tersimpan pada sumber custom existing, seperti `tb_surat_keluar.tembusan_internal` atau `tb_surat_keluar.tembusan_eksternal`. Recipient custom tidak memiliki mekanisme baca Tembusan Surat Masuk dan selalu berstatus netral `Custom`.
- **Sekretaris** hanya memperoleh akses representasi terhadap surat actor/atasan sesuai `SecretaryAccessScope`. Sekretaris tidak otomatis menjadi actor. Jika sekretaris juga tercatat sebagai recipient, statusnya tetap terpisah.

`ACTOR != RECIPIENT != SECRETARY`.

## Alur Utama

Actor membuat atau menandatangani Surat X dan menembuskannya kepada recipient C. C menerima surat tersebut melalui Tembusan Surat Masuk. Saat C membaca, `tb_tembusan_suratmasuk.dilihat_tembusan_at` pada row C berubah dari `NULL` menjadi timestamp. Sisi actor membaca status tersebut sebagai merah jika NULL dan hijau jika terisi. `tb_tembusan_suratkeluar.dilihat_tembusan_at` tidak menjadi sumber status recipient.

## Multiple Recipient

Satu surat dapat memiliki recipient C, D, dan E. Status dibaca per row. Jika D sudah membaca sementara C dan E belum, maka C merah, D hijau, dan E merah. Status agregat index menjadi **hijau jika minimal satu recipient internal sudah membaca** dan merah jika tidak ada recipient internal yang sudah membaca. Recipient custom tetap netral dan tidak dihitung sebagai belum membaca.

## Aturan Index

Index Tembusan Surat Keluar dimulai dari actor scope, bukan dari assignment recipient user login. User biasa dapat melihat surat ketika menjadi actor/pelaku yang relevan. Sekretaris dapat melihat surat actor/atasan jika berada dalam secretary scope. Recipient hanya digunakan untuk menampilkan status baca.

Surat hanya boleh masuk menu jika memenuhi dua syarat: actor scope valid dan terdapat recipient tembusan aktual. Recipient aktual dapat berupa row pada `tb_tembusan_suratkeluar` atau custom recipient pada field custom existing. Actor tanpa recipient tidak boleh muncul sebagai Tembusan Surat Keluar.

Jangan memakai `$seenQuery->first()` sebagai aturan bisnis ketika terdapat beberapa recipient. Jangan memilih recipient pertama sebagai pengganti definisi actor atau status recipient.

## Aturan Detail

Route tetap `GET /surat/tembusan/keluar/{id}` dan menggunakan `id_surat_keluar`. Detail menampilkan surat, actor, recipient, serta status baca masing-masing recipient. Status internal dicocokkan melalui `tb_surat_masuk.surat_keluar_id` dan assignment recipient yang sama, lalu membaca `tb_tembusan_suratmasuk.dilihat_tembusan_at`. Custom ditampilkan sebagai `Custom` dengan ikon/badge abu-abu. Membuka Detail sebagai sekretaris atau actor tidak menandai recipient sebagai terbaca. Recipient hanya menjadi READ saat membaca melalui sisi penerima.

## Perbedaan Menu

Tembusan Surat Keluar adalah perspektif actor/pengirim untuk memantau recipient. Tembusan Surat Masuk adalah perspektif recipient/penerima untuk membaca surat. Sekretaris dapat merepresentasikan actor sesuai scope, tetapi tidak menjadi recipient atau owner secara otomatis.

## Aturan Audit Future Patch

Sebelum mengubah logic, baca dokumen ini, telusuri route, controller, model, relation, actor scope, recipient scope, sumber custom, dan update timestamp. Pastikan perubahan tidak mencampur actor, recipient, dan sekretaris serta tidak mengubah workflow. Uji minimal: actor tanpa recipient tidak tampil; internal recipient tampil dengan status dari Tembusan Surat Masuk; custom tampil netral; internal + custom menampilkan keduanya; pembukaan menu keluar tidak mengubah status baca.

## Batasan Database

Fondasi ini menggunakan schema existing. Tidak boleh menambah tabel, kolom, migration, atau mengubah data existing untuk memperbaiki alur ini.
