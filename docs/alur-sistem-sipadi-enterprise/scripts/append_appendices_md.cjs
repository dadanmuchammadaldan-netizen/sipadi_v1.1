const fs = require('fs');
const path = require('path');

const mdPath = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/DOKUMENTASI_ALUR_SIPADI_ENTERPRISE.md';

const appendixContent = `

---

# PENUTUP: Komitmen Tata Kelola Digital & Integritas Dokumen PT Sang Hyang Seri

Implementasi platform enterprise **SIPADI** (*Sistem Informasi Pengarsipan Digital*) di lingkungan **PT Sang Hyang Seri** menandai transformasi fundamental dalam manajemen tata kelola persuratan korporat dari sistem manual berbasis kertas menjadi ekosistem elektronik terpadu yang modern, cepat, akuntabel, dan berintegritas tinggi.

### Tiga Pilar Strategis Keunggulan SIPADI:
1. **Kepastian Hukum & Otorisasi Sah Tanpa Batas Ruang**:
   Penerapan Tanda Tangan Elektronik (TTE) berbasis QR Code Kriptografis SHA-256 menjamin bahwa setiap naskah resmi—baik Surat Keluar eksternal, Memorandum internal, maupun Surat Perintah Tugas—memiliki kekuatan hukum penuh, terhindar dari pemalsuan fisik, serta dapat diverifikasi seketika oleh auditor maupun mitra eksternal (Kementerian BUMN dan instansi pemerintah).
2. **Kedaulatan & Keamanan Arsip Korporasi (*Immutability*)**:
   Melalui prinsip *Single Source of Truth* (SSOT) dan arsitektur data *read-only* bagi dokumen yang telah terbit sah (*SELESAI*), seluruh riwayat korespondensi bisnis korporasi terkunci secara permanen. Modifikasi langsung terhadap data masa lalu dicegah secara sistemik, menjamin kesiapan audit (*audit readiness*) kapan pun diperlukan.
3. **Efisiensi Rantai Birokrasi & Kolaborasi Multi-Peran**:
   Sistem multi-assignment mengakomodasi dinamika struktur kepemimpinan secara luwes (pejabat definitif, Plh, dan Plt) tanpa menimbulkan hambatan administrasi saat pimpinan berdinas luar atau cuti. Notifikasi kotak proses dan integrasi disposisi hierarkis memastikan setiap instruksi pimpinan dapat dieksekusi oleh unit pelaksana secara tepat waktu.

Dokumentasi arsitektur ini disusun sebagai pedoman baku operasional, pengembangan berkesinambungan, dan acuan teknis bagi seluruh insan PT Sang Hyang Seri demi mewujudkan tata kelola perusahaan yang bersih, transparan, dan berdaya saing tinggi.

---

# LAMPIRAN A: Suplemen Diagram Rekayasa Sistem

Lampiran ini memuat 10 diagram rekayasa perangkat lunak tambahan yang melengkapi 12 diagram sebelumnya, mencakup analisis berorientasi aliran data (DFD), pemodelan use case, flowchart percabangan keputusan, integritas kriptografi TTE, relasi fisik database (DRD), arsitektur class Laravel, hingga topologi infrastruktur server.

### A.1 DFD Level 0 (Context Diagram Global)
Diagram ini menggambarkan batas sistem SIPADI dengan 5 entitas eksternal yang saling berinteraksi: Instansi Luar, Direksi, Staf Konseptor/Pemeriksa, Sekretaris Pendamping, dan Publik Verifikator.

<!-- DIAGRAM_13_PLACEHOLDER -->

---

### A.2 DFD Level 1 (Aliran Data 5 Proses Inti SIPADI)
Diagram ini memetakan bagaimana data mengalir secara makro melintasi 5 subsistem inti persuratan dan berinteraksi dengan 4 kelompok repositori penyimpanan data (*Data Stores*).

<!-- DIAGRAM_14_PLACEHOLDER -->

---

### A.3 DFD Level 2 (Dekomposisi Kotak Proses & Perekaman Surat Masuk)
Diagram ini merinci aliran data internal pada dua modul yang paling kompleks: alur review paraf berjenjang dengan logika perbaikan draf, serta alur perekaman surat masuk luar lengkap dengan deteksi otomatis relasi sekretaris pendamping.

<!-- DIAGRAM_15_PLACEHOLDER -->

---

### A.4 UML Use Case Diagram Menyeluruh (5 Aktor SIPADI)
Diagram ini memetakan matriks interaksi fungsional dan batas hak akses (*authorization boundary*) untuk 5 aktor utama: Staf / User Biasa, Sekretaris Pendamping, Pimpinan / Penandatangan, PIC Backdate, dan Superadmin IT.

<!-- DIAGRAM_16_PLACEHOLDER -->

---

### A.5 Flowchart Percabangan Keputusan Kotak Proses (Decision Tree)
Diagram ini memberikan visualisasi pohon keputusan (*Decision Tree*) operasional: apa yang terjadi pada naskah saat opsi *Setuju*, *Minta Revisi*, atau *Tolak* dieksekusi oleh pemeriksa maupun pejabat penandatangan.

<!-- DIAGRAM_17_PLACEHOLDER -->

---

### A.6 Flowchart Integritas Hash SHA-256 & Verifikasi QR Code TTE
Diagram ini menjabarkan dua fase keamanan dokumen: fase internal pembangkitan hash SHA-256 dan penyematan QR Code pada naskah PDF, serta fase eksternal verifikasi keabsahan dokumen oleh auditor via pemindaian kamera ponsel cerdas (*smartphone*).

<!-- DIAGRAM_18_PLACEHOLDER -->

---

### A.7 DRD (Diagram Relasi Data / Physical Database ERD - Crow's Foot)
Diagram ini merupakan peta fisik tabel basis data MySQL SIPADI, menampilkan kunci utama (*Primary Key*), kunci asing (*Foreign Key*), serta kardinalitas relasi antar-tabel secara nyata.

<!-- DIAGRAM_19_PLACEHOLDER -->

---

### A.8 UML Class Diagram: Domain Models & Relasi Eloquent Laravel
Diagram ini memetakan struktur berorientasi objek (*Object-Oriented*) dari Model-Model Eloquent inti di backend Laravel, atribut propertinya, serta relasi method antar-model (\`belongsTo\`, \`hasMany\`, \`morphMany\`, \`morphTo\`).

<!-- DIAGRAM_20_PLACEHOLDER -->

---

### A.9 UML Class Diagram: Service, Action & Controller Architecture
Diagram ini menunjukkan penerapan prinsip arsitektur *Thin Controller, Fat Service* pada Laravel 12 di SIPADI, memisahkan lapisan kontrol HTTP dari lapisan logika bisnis, generator penomoran, enkripsi QR, dan alur kerja approval.

<!-- DIAGRAM_21_PLACEHOLDER -->

---

### A.10 Topologi Infrastruktur Server & Deployment Environment
Diagram ini menggambarkan arsitektur lingkungan hosting fisik aplikasi, mencakup klien peramban web dan seluler, gerbang firewall/reverse proxy Nginx, server aplikasi PHP 8.2, basis data MySQL, dan repositori berkas PDF terenkripsi.

<!-- DIAGRAM_22_PLACEHOLDER -->

---

# LAMPIRAN B: Panduan Logika Bisnis & Katalog Query SQL Kritis

Bagian ini diperuntukkan khusus bagi tim pengembang (*Developers*), Database Administrator (DBA), dan tim operasional IT sebagai acuan pemecahan masalah (*troubleshooting*) dan audit transaksi data.

### B.1 Formula Spesifikasi Format Penomoran Dokumen
SIPADI menerapkan standardisasi format penomoran dokumen resmi korporat berbasis formula otomatis:

1. **Format Surat Keluar Resmi**:
   \`\`\`text
   [NOMOR_URUT] / [KODE_UNIT_KERJA] / [KODE_KLASIFIKASI_ARSIP] / [BULAN_ROMAWI] / [TAHUN]
   Contoh: 042/SHS.01/KU.01.02/XI/2026
   \`\`\`
2. **Format Memorandum Internal (\`MM\`)**:
   \`\`\`text
   [NOMOR_URUT] / MM / [KODE_UNIT_KERJA] / [BULAN_ROMAWI] / [TAHUN]
   Contoh: 118/MM/IT.02/XI/2026
   \`\`\`
3. **Format Surat Perintah Tugas**:
   \`\`\`text
   [NOMOR_URUT] / ST / [KODE_UNIT_KERJA] / [BULAN_ROMAWI] / [TAHUN]
   Contoh: 015/ST/SDM.01/XI/2026
   \`\`\`
4. **Format Nomor Agenda Surat Masuk**:
   \`\`\`text
   AGM / [NOMOR_URUT_TAHUNAN] / [KODE_TUJUAN] / [TAHUN]
   Contoh: AGM/0854/DIRUT/2026
   \`\`\`

---

### B.2 Logika Dual-Engine Read Adapter (Transisi Data Historis vs SSOT)
Untuk memastikan data persuratan era lama tetap dapat dibaca tanpa menimbulkan galat sistem, SIPADI mengimplementasikan algoritma *Dual-Engine Resolution*:

\`\`\`text
FUNGSI ResolveDocumentRecipients(dokumen):
    // 1. Prioritas Pertama: Cek Jalur Modern SSOT
    recipients = QUERY tb_document_recipients WHERE document_type = dokumen.type AND document_id = dokumen.id ORDER BY sequence ASC
    
    JIKA recipients TIDAK KOSONG MAKA:
        KEMBALIKAN recipients // Berhasil diselesaikan via Single Source of Truth
    AKHIR JIKA

    // 2. Prioritas Kedua: Fallback Relasional Era Menengah
    JIKA dokumen.type == 'SuratKeluar' DAN tabel tb_penerima_surat_keluar MEMILIKI DATA MAKA:
        legacyData = QUERY tb_penerima_surat_keluar WHERE surat_keluar_id = dokumen.id
        KEMBALIKAN AdaptToModernRecipientFormat(legacyData)
    AKHIR JIKA

    // 3. Prioritas Ketiga: Fallback Teks Bebas Era Legacy Awal
    JIKA dokumen.tujuan_surat TIDAK KOSONG MAKA:
        textLines = SplitByNewLine(dokumen.tujuan_surat)
        KEMBALIKAN ConvertLinesToMockRecipients(textLines)
    AKHIR JIKA

    KEMBALIKAN KoleksiKosong()
AKHIR FUNGSI
\`\`\`

---

### B.3 Katalog Query SQL Kritis untuk Investigasi & Audit (DBA / DevOps)

#### Query 1: Pelacakan Jejak Audit Dokumen & Riwayat Persetujuan
Digunakan untuk menelusuri secara kronologis siapa yang membuat draf, siapa yang memverifikasi, waktu paraf, dan catatan revisi yang pernah diberikan:
\`\`\`sql
SELECT 
    h.created_at AS waktu_aksi,
    k.nama AS nama_pegawai,
    j.nama_jabatan,
    h.action AS jenis_aksi,
    h.notes AS catatan_koreksi
FROM tb_history h
LEFT JOIN tb_jabatan_assignment ja ON h.assignment_id = ja.id
LEFT JOIN tb_karyawan k ON ja.id_karyawan = k.id
LEFT JOIN tb_jabatan j ON ja.id_jabatan = j.id
WHERE h.document_type = 'Memo' AND h.document_id = :id_memo
ORDER BY h.created_at ASC;
\`\`\`

#### Query 2: Monitoring Dokumen Belum Dibaca (*UNREAD*) di Kotak Masuk Pimpinan
Digunakan oleh administrator untuk memantau surat masuk atau memo penting yang belum dibuka oleh pejabat struktural terkait:
\`\`\`sql
SELECT 
    j.nama_jabatan,
    k.nama AS nama_pejabat,
    di.document_type,
    di.document_id,
    di.created_at AS waktu_distribusi,
    TIMESTAMPDIFF(HOUR, di.created_at, NOW()) AS jam_tertunda
FROM tb_document_inbox di
JOIN tb_jabatan_assignment ja ON di.assignment_id = ja.id
JOIN tb_karyawan k ON ja.id_karyawan = k.id
JOIN tb_jabatan j ON ja.id_jabatan = j.id
WHERE di.is_read = 0 
  AND ja.is_active = 1
ORDER BY jam_tertunda DESC;
\`\`\`

#### Query 3: Pemetaan Penugasan Aktif (Definitif, Plh, Plt) & Sekretaris Pendamping
Digunakan untuk memvalidasi struktur hierarki aktif dan mendeteksi apakah suatu jabatan pimpinan telah terhubung dengan akun sekretaris pendampingnya:
\`\`\`sql
SELECT 
    j_pimpinan.nama_jabatan AS jabatan_pimpinan,
    k_pimpinan.nama AS pejabat_pimpinan,
    ja_pimpinan.type AS jenis_penugasan,
    j_sekretaris.nama_jabatan AS jabatan_sekretaris,
    k_sekretaris.nama AS staf_sekretaris
FROM tb_hirarki h
JOIN tb_jabatan j_pimpinan ON h.id_atas = j_pimpinan.id
LEFT JOIN tb_jabatan_assignment ja_pimpinan ON ja_pimpinan.id_jabatan = j_pimpinan.id AND ja_pimpinan.is_active = 1
LEFT JOIN tb_karyawan k_pimpinan ON ja_pimpinan.id_karyawan = k_pimpinan.id
JOIN tb_jabatan j_sekretaris ON h.id_bawah = j_sekretaris.id
LEFT JOIN tb_jabatan_assignment ja_sekretaris ON ja_sekretaris.id_jabatan = j_sekretaris.id AND ja_sekretaris.is_active = 1
LEFT JOIN tb_karyawan k_sekretaris ON ja_sekretaris.id_karyawan = k_sekretaris.id
WHERE h.role_pendamping = 'Sekretaris';
\`\`\`

#### Query 4: Health-Check Integritas Data (Deteksi Rekam Anomali / Orphan Records)
Query preventif untuk memeriksa kesehatan database, mendeteksi jika terdapat dokumen yang terbit sah namun kehilangan relasi aktor atau penerima:
\`\`\`sql
-- Cek Dokumen Terbit Sah yang Tidak Memiliki Rekam Aktor Penandatangan (SIGNER)
SELECT 'SuratKeluar' AS tipe, id, nomor_surat, created_at 
FROM tb_surat_keluar sk
WHERE sk.status = 'SELESAI' 
  AND NOT EXISTS (
      SELECT 1 FROM tb_document_actors da 
      WHERE da.document_type = 'SuratKeluar' AND da.document_id = sk.id AND da.role = 'SIGNER'
  )
UNION ALL
SELECT 'Memo' AS tipe, id, nomor_memo, created_at 
FROM tb_memo m
WHERE m.status = 'SELESAI' 
  AND NOT EXISTS (
      SELECT 1 FROM tb_document_actors da 
      WHERE da.document_type = 'Memo' AND da.document_id = m.id AND da.role = 'SIGNER'
  );
\`\`\`

---

# LAMPIRAN C: Laporan Kesehatan Sistem & Bug Tracking

Transparansi kondisi sistem merupakan prasyarat mutlak dalam tata kelola teknologi enterprise. Bagian ini menyajikan matriks kesehatan modul terkini, catatan bug yang telah tuntas diperbaiki, serta daftar isu terbuka (*known issues / backlog*) beserta mitigasinya.

### C.1 Matriks Status Kesehatan Sistem Terkini (System Health Matrix)

| Nama Modul / Komponen | Status Operasional | Tingkat Kesiapan | Catatan Keandalan |
|:---|:---|:---|:---|
| **Modul Rekam & Drafting** | **HEALTHY / STABIL** | Production Ready | Penyusunan Surat Keluar, Memorandum (\`MM\`), Surat Tugas, dan Surat Masuk berjalan optimal. |
| **Kotak Proses & Review Berjenjang** | **HEALTHY / STABIL** | Production Ready | Mekanisme paraf berurutan (*sequential review*), pengembalian draf revisi, dan finalisasi berfungsi akurat. |
| **Penerbitan TTE & QR Code** | **SECURE / STABIL** | Production Ready | Komputasi hash SHA-256 dan stamping QR Code pada berkas PDF sah bekerja presisi dan dapat diverifikasi publik. |
| **Distribusi & Disposisi Multi-Level** | **HEALTHY / STABIL** | Production Ready | Distribusi instan ke \`tb_document_inbox\` penerima (TO) dan tembusan (CC) serta alur disposisi hierarkis berjalan lancar. |
| **Pencarian & Repositori Arsip** | **HEALTHY / STABIL** | Production Ready | Penguncian status arsip (*read-only immutability*) dan pengunduhan berkas PDF resmi terproteksi dari perubahan. |
| **Dual-Engine Read Adapter** | **OPTIMAL / STABIL** | Production Ready | Resolusi data hibrida mampu membaca seluruh dokumen historis era terdahulu tanpa kendala *null reference*. |

---

### C.2 Log Bug Terselesaikan (Resolved Issues Log)

Berikut adalah daftar perbaikan teknis fundamental yang telah berhasil diselesaikan oleh tim pengembang:

1. **Resolusi Teks Terpotong pada Diagram Vektor (*SVG Clipping Fix*)**:
   * *Gejala Awal*: Garis batas kotak pada diagram flowchart memenggal baris teks terbawah (\`• Tembusan: type = CC...\`).
   * *Akar Masalah*: Engine Mermaid secara default tidak memperhitungkan *line-height* dan margin batas bawah saat membungkus teks multiline di dalam elemen SVG \`foreignObject\`.
   * *Tindakan Perbaikan*: Menerapkan injeksi gaya \`foreignObject { overflow: visible !important; }\`, penambahan padding bawah ekstra (\`<br/>&nbsp;\`), dan penyesuaian dimensi koordinat \`rect\` wadah sehingga teks memiliki ruang lega dan bebas terpotong.
2. **Penyelarasan Porsi Naskah Memorandum Elektronik**:
   * *Gejala Awal*: Dokumentasi arsitektur sebelumnya didominasi pembahasan surat keluar, sementara memorandum berformat \`MM\` kurang mendapatkan porsi proporsional.
   * *Tindakan Perbaikan*: Menyusun sub-bab khusus mengenai tata kelola memorandum mandiri, integrasi editor Rich Text TinyMCE, dan standarisasi siklus naskah \`MM\` setara dengan naskah keluar.
3. **Dokumentasi & Standardisasi Alur Perekaman Surat Masuk Eksternal**:
   * *Gejala Awal*: Belum tersedianya diagram dan panduan formal alur digitalisasi surat masuk luar dari pihak eksternal.
   * *Tindakan Perbaikan*: Menambahkan sub-bab 3.3, diagram alur perekaman surat masuk, serta mekanisme penelusuran relasi \`tb_hirarki\` untuk deteksi otomatis akun sekretaris pendamping.

---

### C.3 Daftar Isu Terbuka / Bug Backlog & Rencana Aksi (Open Issues & Action Plan)

Meskipun sistem inti berada dalam kondisi sehat (*production stable*), tim IT memetakan sejumlah area penyempurnaan berkesinambungan (*continuous improvement*):

| No | Identifikasi Masalah | Tingkat Dampak | Akar Masalah | Rencana Tindak Lanjut (*Action Plan*) |
|:---|:---|:---|:---|:---|
| 1 | **Optimasi Pencarian Metadata Dokumen Skala Besar** | *Medium* | Seiring bertambahnya ratusan ribu arsip, pencarian teks bebas pada kolom \`perihal\` dapat mengalami penurunan kecepatan respons jika hanya mengandalkan \`LIKE %...%\`. | Menambahkan indeks komposit pada \`(status, created_at, tanggal_surat)\` serta mempertimbangkan implementasi *Full-Text Search (FTS)* MySQL pada kolom ringkasan dan perihal. |
| 2 | **Notifikasi Real-Time Berbasis WebSocket / Push Notification** | *Low* | Pengguna saat ini mengandalkan *page refresh* berkala atau notifikasi email standar untuk mengetahui adanya surat masuk baru atau draf yang menunggu persetujuan. | Mengintegrasikan event-broadcasting Laravel (Laravel Reverb / Pusher) untuk memicu notifikasi *real-time badge counter* seketika di peramban pengguna. |
| 3 | **Kompresi Otomatis Berkas Pemindaian PDF Berukuran Sangat Besar** | *Low* | Sebagian petugas sekretariat mengunggah file PDF hasil scan fisik dengan resolusi sangat tinggi (>20MB) yang membebani ruang penyimpanan server. | Mengimplementasikan queue worker latar belakang (*Background Job*) menggunakan Ghostscript / PDFtk untuk mereduksi ukuran berkas PDF secara otomatis ke standar 300 DPI tanpa mengurangi keterbacaan teks. |

---

# LAMPIRAN D: Tanya-Jawab Teknis & Operasional (FAQ / Q&A)

Kumpulan solusi atas pertanyaan-pertanyaan yang paling sering diajukan oleh pengguna operasional, pimpinan, dan tim teknis IT:

### Q1: Bagaimana sistem menangani kondisi jika pejabat definitif sedang cuti atau dinas luar dan ada naskah mendesak yang butuh TTE?
**Jawaban Teknis:**
SIPADI dirancang dengan arsitektur multi-assignment. Superadmin dapat mengaktifkan penugasan **Plh (Pelaksana Harian)** kepada pejabat pengganti melalui menu *Master Data > Assignment Jabatan*. Ketika akun Plh login, sistem akan menyediakan *Role Switcher* untuk masuk sebagai Plh jabatan pimpinan tersebut. Pejabat Plh memiliki hak penuh untuk memeriksa, memberikan paraf, dan mengeksekusi TTE. Pada naskah sah, sistem secara otomatis menyematkan titel resmi *"Plh. [Nama Jabatan]"* beserta QR Code validitasnya.

---

### Q2: Apakah aman melakukan restrukturisasi nama atau pemecahan divisi tanpa merusak arsip dokumen yang terbit tahun-tahun lalu?
**Jawaban Teknis:**
**Sangat aman.** Dokumen persuratan di SIPADI berstatus *immutable* (tidak dapat diubah setelah terbit). Saat dokumen disahkan, seluruh metadata penandatangan, nomor naskah, nama jabatan, dan salinan PDF tersimpan permanen. Pembaruan data pada tabel master jabatan atau mutasi pegawai di masa depan hanya berlaku untuk naskah-naskah baru, tanpa pernah mengubah catatan historis naskah masa lalu.

---

### Q3: Apa yang harus dilakukan jika naskah resmi terlanjur terbit sah (*SELESAI*) namun ditemukan kesalahan data fatal yang mengharuskan pencabutan?
**Jawaban Teknis:**
Sistem melarang keras penghapusan record (\`DELETE\`) dari basis data demi menjaga akuntabilitas audit. Solusinya adalah menggunakan **Menu Batal Surat / Batal Memo**:
1. Konseptor atau administrator mengajukan permohonan pembatalan resmi disertai alasan dan nomor Berita Acara Pembatalan.
2. Pejabat penandatangan memberikan otorisasi pembatalan.
3. Sistem secara otomatis mengubah status dokumen menjadi \`BATAL_SAH\`, menarik dokumen dari seluruh kotak masuk penerima, memberikan tanda air (*watermark*) **BATAL / VOID** pada berkas PDF, serta memperbarui respons URL QR Code bahwa dokumen tersebut tidak berlaku lagi secara hukum perusahaan.

---

### Q4: Bagaimana cara auditor eksternal memverifikasi keabsahan dokumen PDF SIPADI tanpa perlu memiliki akun login sistem?
**Jawaban Teknis:**
Auditor cukup mengarahkan kamera ponsel cerdas (*smartphone*) ke gambar **QR Code TTE** yang tercetak di sudut bawah dokumen PDF resmi. Peramban ponsel akan membuka tautan verifikasi publik resmi SIPADI (\`https://sipadi.sanghyangseri.co.id/verify/doc/...\`). Server SIPADI akan mengevaluasi hash kriptografis dan menampilkan halaman status keabsahan secara terbuka: nomor naskah, perihal, nama pejabat penandatangan sah, tanggal penandatanganan, dan status keberlakuan dokumen.

---

### Q5: Bagaimana jika pengguna membuka dokumen naskah terbitan tahun lama yang masih menggunakan format teks bebas tanpa relasi SSOT?
**Jawaban Teknis:**
Modul penampil (*viewer*) dan pencetak PDF SIPADI dilengkapi dengan **Dual-Engine Read Adapter**. Jika sistem mendeteksi bahwa dokumen lama tidak memiliki rekaman di \`tb_document_recipients\`, adapter secara transparan beralih membaca relasi lama atau mem-parsing string multiline \`tujuan_surat\`. Pengguna tetap dapat melihat dan mengunduh berkas tanpa pernah menemui galat *error 500* atau tampilan kosong.
`;

const existingMd = fs.readFileSync(mdPath, 'utf8');

// Ensure we don't append if PENUTUP is already present
if (existingMd.includes('# PENUTUP: Komitmen Tata Kelola Digital')) {
    console.log('PENUTUP already present in Markdown. Skipping duplicate append.');
} else {
    fs.writeFileSync(mdPath, existingMd + appendixContent, 'utf8');
    console.log(`Successfully appended PENUTUP and LAMPIRAN A-D to: ${mdPath}`);
}
