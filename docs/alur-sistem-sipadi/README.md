# Dokumentasi Alur Sistem SIPADI
### PT Sang Hyang Seri (Member of ID FOOD)
*(Sistem Informasi Pengarsipan Digital)*

Direktori ini berisi dokumentasi resmi, panduan arsitektur sistem, berkas cetak **PDF**, dan visualisasi diagram (*flowchart*, *activity diagram*, *sequence diagram*, *state transition diagram*, dan *class diagram*) untuk sistem persuratan dinas digital **SIPADI** di lingkungan PT Sang Hyang Seri.

---

## Berkas Dokumentasi Siap Pakai

| Berkas | Format | Keterangan |
| :--- | :--- | :--- |
| 📕 **[DOKUMENTASI_LENGKAP_ALUR_SISTEM_SIPADI.pdf](file:///E:/Local/SIPADI/docs/alur-sistem-sipadi/DOKUMENTASI_LENGKAP_ALUR_SISTEM_SIPADI.pdf)** | **PDF (588 KB)** | **File PDF resmi lengkap dengan seluruh gambar diagram, tabel, dan tata letak korporat siap baca bersama tim IT server.** |
| 📘 **[DOKUMENTASI_LENGKAP_ALUR_SISTEM_SIPADI.md](file:///E:/Local/SIPADI/docs/alur-sistem-sipadi/DOKUMENTASI_LENGKAP_ALUR_SISTEM_SIPADI.md)** | Markdown (.md) | Dokumen master Markdown sebagai acuan kerja pengembang (*developer source*). |
| 🌐 **[printable.html](file:///E:/Local/SIPADI/docs/alur-sistem-sipadi/printable.html)** | Web HTML | Halaman pratinjau web interaktif dengan diagram vektor tersemat. |
| 📁 **[diagrams/](file:///E:/Local/SIPADI/docs/alur-sistem-sipadi/diagrams/)** | Vektor SVG (9 File) | Folder gambar diagram visual beresolusi tinggi (dapat dibuka langsung di browser atau viewer gambar). |

---

## Daftar Gambar Diagram Alur & Arsitektur (`diagrams/`)

1. **[01_peta_global_alur_sipadi.svg](file:///E:/Local/SIPADI/docs/alur-sistem-sipadi/diagrams/01_peta_global_alur_sipadi.svg)**: Flowchart Siklus Hidup Dokumen End-to-End dari Login hingga Arsip.
2. **[02_resolusi_data_era_dokumen.svg](file:///E:/Local/SIPADI/docs/alur-sistem-sipadi/diagrams/02_resolusi_data_era_dokumen.svg)**: Flowchart Resolusi Data Transisi Era (Strict Write Path vs Graceful Fallback Read Path).
3. **[03_modul_rekam_activity.svg](file:///E:/Local/SIPADI/docs/alur-sistem-sipadi/diagrams/03_modul_rekam_activity.svg)**: Activity Diagram Konseptor saat Merekam Naskah Dinas & Input Penerima.
4. **[04_kotak_proses_sequence.svg](file:///E:/Local/SIPADI/docs/alur-sistem-sipadi/diagrams/04_kotak_proses_sequence.svg)**: Sequence Diagram Interaksi Konseptor, Reviewer, dan Signer (TTE QR Code).
5. **[05_rantai_disposisi_flowchart.svg](file:///E:/Local/SIPADI/docs/alur-sistem-sipadi/diagrams/05_rantai_disposisi_flowchart.svg)**: Flowchart Distribusi Kotak Masuk & Rantai Disposisi Berjenjang (Direksi $\rightarrow$ VP $\rightarrow$ AVP $\rightarrow$ Staf).
6. **[06_modul_arsip_flowchart.svg](file:///E:/Local/SIPADI/docs/alur-sistem-sipadi/diagrams/06_modul_arsip_flowchart.svg)**: Flowchart Pencarian, Pemfilteran, dan Pengunduhan Berkas Arsip Digital Sah.
7. **[07_siklus_status_dokumen.svg](file:///E:/Local/SIPADI/docs/alur-sistem-sipadi/diagrams/07_siklus_status_dokumen.svg)**: State Transition Diagram Siklus Status Dokumen (`DRAFT` $\rightarrow$ `MENUNGGU_PERSETUJUAN` $\rightarrow$ `REVISI` $\rightarrow$ `MENUNGGU_TTD` $\rightarrow$ `SELESAI` $\rightarrow$ `BATAL`).
8. **[08_pembatalan_dokumen_flowchart.svg](file:///E:/Local/SIPADI/docs/alur-sistem-sipadi/diagrams/08_pembatalan_dokumen_flowchart.svg)**: Flowchart Kebijakan & Dampak Sistematis Pembatalan Dokumen Terbit.
9. **[09_class_diagram_model.svg](file:///E:/Local/SIPADI/docs/alur-sistem-sipadi/diagrams/09_class_diagram_model.svg)**: Comprehensive Class Diagram Struktur Model Transaksi, Canonical Modern, dan Master Organisasi.

---

## Ringkasan Bab Pokok Bahasan

1. **[BAB 1: Peta Global Sistem & Prinsip Multi-Assignment](file:///E:/Local/SIPADI/docs/alur-sistem-sipadi/DOKUMENTASI_LENGKAP_ALUR_SISTEM_SIPADI.md#bab-1-peta-global-sistem--prinsip-multi-assignment)**: Tata kelola naskah dinas, wewenang aktor, dan penugasan multi-assignment (Definitif, Plh, Plt, Tim Task Force).
2. **[BAB 2: Arsitektur Transisi Era: 100% Assignment Tanpa Merusak Data Historis](file:///E:/Local/SIPADI/docs/alur-sistem-sipadi/DOKUMENTASI_LENGKAP_ALUR_SISTEM_SIPADI.md#bab-2-arsitektur-transisi-era-100-assignment-tanpa-merusak-data-historis)**: Menjamin sistem tidak bingung dengan menerapkan Single Write Path untuk data baru dan Graceful Fallback untuk data lampau (*Zero Database Alteration*).
3. **[BAB 3: Alur Modul Rekam](file:///E:/Local/SIPADI/docs/alur-sistem-sipadi/DOKUMENTASI_LENGKAP_ALUR_SISTEM_SIPADI.md#bab-3-alur-modul-rekam-drafting-sd-kirim-naskah)**: Perekaman Surat Keluar, Memorandum, Surat Tugas, dan Surat Masuk.
4. **[BAB 4: Alur Modul Kotak Proses](file:///E:/Local/SIPADI/docs/alur-sistem-sipadi/DOKUMENTASI_LENGKAP_ALUR_SISTEM_SIPADI.md#bab-4-alur-modul-kotak-proses-review-sd-terbit-sah)**: Penataan urutan draf, verifikasi bertingkat pemeriksa, penandatanganan TTE QR Code, dan finalisasi otomatis.
5. **[BAB 5: Alur Surat Penerima s.d. Disposisi](file:///E:/Local/SIPADI/docs/alur-sistem-sipadi/DOKUMENTASI_LENGKAP_ALUR_SISTEM_SIPADI.md#bab-5-alur-surat-penerima-sd-disposisi)**: Kotak Masuk (*Kepada* vs *Tembusan*), pelacakan status baca, dan pendelegasian arahan disposisi berjenjang.
6. **[BAB 6: Alur Modul Arsip Digital](file:///E:/Local/SIPADI/docs/alur-sistem-sipadi/DOKUMENTASI_LENGKAP_ALUR_SISTEM_SIPADI.md#bab-6-alur-modul-arsip-digital)**: Pengelompokan naskah sah per kode klasifikasi arsip, hak baca per direktorat, dan unduh PDF resmi.
7. **[BAB 7: Alur Modul Pembatalan](file:///E:/Local/SIPADI/docs/alur-sistem-sipadi/DOKUMENTASI_LENGKAP_ALUR_SISTEM_SIPADI.md#bab-7-alur-modul-pembatalan-document-cancellation-lifecycle)**: Tata cara pembatalan dokumen draf vs terbit sah, penarikan inbox, pembekuan disposisi, watermark BATAL, dan pengembalian kuota nomor.
8. **[BAB 8: Class Diagram & Entity Relationships](file:///E:/Local/SIPADI/docs/alur-sistem-sipadi/DOKUMENTASI_LENGKAP_ALUR_SISTEM_SIPADI.md#bab-8-class-diagram--model-entity-relationship)**: Struktur objek data dan relasi tabel model Eloquent SIPADI.
