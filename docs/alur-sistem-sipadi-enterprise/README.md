# Dokumentasi Alur Sistem SIPADI (Edisi Enterprise)

Repositori ini memuat **Buku Panduan & Dokumentasi Komprehensif Alur Sistem SIPADI (Sistem Informasi Persuratan & Disposisi)** versi **Enterprise Architecture**, yang ditata khusus untuk kemudahan telaah bersama Tim IT Server, Pengembang, dan Manajemen Korporasi.

---

## Berkas Dokumentasi
1. **`DOKUMENTASI_ALUR_SIPADI_ENTERPRISE.pdf`**: Dokumen resmi siap cetak/baca berformat PDF dengan layout grafis berstandar Enterprise. Seluruh diagram memiliki rasio aspek proporsional dan teks tajam terbaca.
2. **`DOKUMENTASI_ALUR_SIPADI_ENTERPRISE.md`**: Master naskah dokumen dalam format GitHub Markdown lengkap dengan 8 Bab panduan operasional & teknis.
3. **`printable_enterprise.html`**: Source HTML dengan styling kartu eksekutif (*Enterprise Card UI*) untuk render PDF.
4. **`diagrams/`**: Koleksi 9 berkas diagram arsitektur format SVG beresolusi tinggi (*Vector Scalable Graphics*).

---

## Daftar 9 Diagram Arsitektur Enterprise
1. **01 Peta Global Arsitektur Alur SIPADI**: Alur Login multi-assignment hingga 5 pilar modul utama.
2. **02 Resolusi Data Era Dokumen**: Arsitektur Dual-Engine Read Adapter (SSOT Modern vs Fallback Historis).
3. **03 Modul Rekam Activity Diagram**: Alur tahap-per-tahap perekaman surat & memorandum dan penentuan tembusan jabatan.
4. **04 Kotak Proses Sequence Diagram**: Interaksi sekuensial Konseptor, Reviewer bertingkat, Signer, dan PDF Engine.
5. **05 Rantai Disposisi Flowchart**: Alur intake naskah masuk hingga lembar disposisi bertingkat (*tree hierarchy*).
6. **06 Modul Arsip Flowchart**: Hak akses, mesin pencarian metadata/full-text, dan pengambilan PDF arsip sah.
7. **07 Siklus Hidup Status Dokumen**: State machine transisi status naskah (Draft s.d. Terbit Sah & Batal).
8. **08 Pembatalan Dokumen Flowchart**: Alur pembatalan terstruktur 3-tahap (Validasi, Orkestrator Multi-Modul, Status Void).
9. **09 Class Diagram & Entity Relationship**: Arsitektur relasi model tabel master, transaksional, SSOT, dan disposisi.
