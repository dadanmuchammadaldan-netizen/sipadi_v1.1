# Panduan & Diagram Alur Kotak Proses Memorandum SIPADI
### PT Sang Hyang Seri (Member of ID FOOD)
*(Sistem Informasi Pengarsipan Digital)*

---

## 1. Ringkasan Siklus Hidup Memorandum (Lifecycle)

Memorandum adalah naskah komunikasi resmi internal antar-pejabat struktural atau unit kerja di lingkungan PT Sang Hyang Seri. Siklus hidup memorandum di SIPADI terbagi dalam 6 tahapan utama:

```
[1. DRAFT] ──> [2. MENUNGGU_PERSETUJUAN] ──> [3. MENUNGGU_TTD] ──> [4. SELESAI] ──> [5. DISTRIBUSI & DISPOSISI]
     │                      │                          │
     └──<── [ REVISI ] <────┴──────────────────────────┘
     │
     └──> [ BATAL ]
```

---

## 2. Diagram Alur Lengkap (Flowchart Mermaid)

```mermaid
flowchart TD
    %% =========================================================================
    %% TAHAP 1: PERANCANGAN / DRAFT (KONSEPTOR / PEMBUAT)
    %% =========================================================================
    subgraph TAHAP_1["1. MEJA KONSEPTOR (PEMBUAT MEMORANDUM)"]
        A1["Masuk Menu: Rekam -> Rekam Memorandum"] --> A2["Pilih Penugasan/Jabatan Pengirim"]
        A2 --> A3["1. Isi Metadata:
        • Perihal Memorandum
        • Sifat Naskah (Biasa / Rahasia / Sangat Rahasia)
        • Kode Naskah & Kode Klasifikasi Arsip
        • Mode Tanggal (Normal / Kuota Backdate)"]
        
        A3 --> A4["2. Tentukan Pihak Terkait:
        • Kepada (Pejabat Penerima / Seluruh Pegawai SHS)
        • Tembusan / CC (Pejabat Terkait)
        • Rantai Pemeriksa (Urutan 1, Urutan 2, dst.)
        • Penandatangan Akhir (Direksi / VP / Pemimpin Unit)"]
        
        A4 --> A5["3. Susun Isi Memorandum (Rich Editor) & Unggah Lampiran"]
        A5 --> A6{"Pilihan Tindakan Konseptor"}
        
        A6 -- "Simpan Draft" --> DRAFT["Status: DRAFT
        (Tersimpan di Kotak Proses -> Draft Saya)
        • Bebas diubah kapan saja oleh Pembuat / Sekretaris"]
        
        A6 -- "Kirim Memorandum" --> SUBMIT["Kirim ke Kotak Proses Pemeriksaan"]
    end

    %% =========================================================================
    %% TAHAP 2: PEMERIKSAAN BERJENJANG (KOTAK PROSES PEMERIKSA)
    %% =========================================================================
    subgraph TAHAP_2["2. KOTAK PROSES PEMERIKSA (APPROVAL BERJENJANG)"]
        SUBMIT --> CHK_STAGE["Status: MENUNGGU_PERSETUJUAN
        (Tiket aktif di Pemeriksa Urutan Pertama)"]
        
        CHK_STAGE --> P_INBOX["Pemeriksa Membuka: Kotak Proses -> Memorandum -> Pemeriksa"]
        P_INBOX --> P_DETAIL["Buka Detail & Preview Naskah / Lampiran"]
        P_DETAIL --> P_ACTION{"Keputusan Pemeriksa"}
        
        P_ACTION -- "Kembalikan (Revisi)" --> RET_KONSEPTOR["Pemeriksa Isi Catatan Koreksi
        Status Berubah: REVISI
        Notifikasi Terkirim ke Pembuat"]
        
        P_ACTION -- "Batalkan" --> CANCEL_PRE["Status Berubah: BATAL
        (Naskah Gugur / Dihentikan)"]
        
        P_ACTION -- "Setujui" --> P_APPROVE["Status Approval Pemeriksa = APPROVED
        Jejak Verifikasi Tercatat di Riwayat"]
        
        P_APPROVE --> NEXT_CHK{"Masih Ada Pemeriksa Berikutnya?"}
        NEXT_CHK -- "Ya" --> NEXT_STEP["Tiket Berpindah ke Pemeriksa Urutan Selanjutnya
        (Pemeriksa Ke-2 / Ke-3 Meninjau)"]
        NEXT_STEP --> P_DETAIL
        
        NEXT_CHK -- "Tidak (Semua Pemeriksa Selesai)" --> TO_SIGN["Tiket Berpindah ke Penandatangan Akhir"]
    end

    %% =========================================================================
    %% ALUR REVISI KE KONSEPTOR
    %% =========================================================================
    RET_KONSEPTOR --> EDIT_REV["Pembuat Membuka Kotak Proses -> Draft Saya (Label: Revisi)
    • Membaca Catatan Koreksi Pemeriksa/Penandatangan
    • Mengubah Metadata / Isi / Lampiran
    • Mengirim Ulang (Status kembali Menunggu Persetujuan)"]
    EDIT_REV --> CHK_STAGE

    %% =========================================================================
    %% TAHAP 3: FINALISASI & PENANDATANGANAN (KOTAK PROSES PENANDATANGAN)
    %% =========================================================================
    subgraph TAHAP_3["3. KOTAK PROSES PENANDATANGAN (FINALISASI TTE)"]
        TO_SIGN --> SIGN_WAIT["Status: MENUNGGU_TTD
        (Muncul di Kotak Proses -> Memorandum -> Penandatangan)"]
        
        SIGN_WAIT --> SIGN_INBOX["Penandatangan / Plh Membuka Detail Memorandum"]
        SIGN_INBOX --> SIGN_ACTION{"Keputusan Penandatangan"}
        
        SIGN_ACTION -- "Kembalikan (Revisi)" --> RET_KONSEPTOR
        SIGN_ACTION -- "Batalkan" --> CANCEL_PRE
        
        SIGN_ACTION -- "Setujui & Tanda Tangani" --> EXEC_TTE["Eksekusi TTE Digital:
        1. Masukkan Passphrase / Password Keamanan Akun
        2. Sistem Menerbitkan Nomor Resmi Otomatis:
           [No]/MM/[KodeArsip]/[KodeJabatan]/[Bulan]/[Tahun]
        3. Generate QR Code Resmi TTE & Metadata Penandatangan
        4. Render PDF Resmi (Terkunci Permanen)"]
        
        EXEC_TTE --> FINAL_STATE(["Status Memorandum: SELESAI
        (Dokumen Sah & Berlaku Penuh)"])
    end

    %% =========================================================================
    %% TAHAP 4: DISTRIBUSI OTOMATIS & KOTAK MASUK
    %% =========================================================================
    subgraph TAHAP_4["4. DISTRIBUSI OTOMATIS & PENGARSIPAN"]
        FINAL_STATE --> AUTO_DIST["Mesin Distribusi SIPADI:"]
        
        AUTO_DIST --> ARSIP["1. Simpan Snapshot Permanen ke Modul Arsip
        (tb_arsip_sipadi & tb_arsip_sipadi_akses)"]
        
        AUTO_DIST --> INBOX_TO["2. Kirim ke Kotak Masuk Penerima Utama (Kepada)
        • Muncul di menu: Kotak Masuk -> Memorandum Masuk
        • Badge Notifikasi Aktif"]
        
        AUTO_DIST --> INBOX_CC["3. Kirim ke Kotak Masuk Tembusan (CC)
        • Muncul di menu: Kotak Masuk -> Tembusan Masuk
        • Sifat: Informasi / Tembusan"]
        
        AUTO_DIST --> INBOX_SENDER["4. Masuk ke Riwayat Pengirim:
        • Menu: Kotak Proses -> Status Memorandum
        • Menu: Memorandum Keluar (Arsip Unit)"]
    end

    %% =========================================================================
    %% TAHAP 5: TINDAK LANJUT & DISPOSISI
    %% =========================================================================
    subgraph TAHAP_5["5. TINDAK LANJUT PENERIMA & DISPOSISI BERANTAI"]
        INBOX_TO --> READ_DOC["Penerima Membuka Memorandum Masuk
        (Status Baca Berubah: SUDAH DIBACA)"]
        
        READ_DOC --> ACTION_RECEIVER{"Tindak Lanjut Penerima"}
        
        ACTION_RECEIVER -- "Arsipkan Saja" --> DONE_ARCHIVE["Tersimpan Rapi di Kotak Masuk"]
        
        ACTION_RECEIVER -- "Disposisikan ke Staf / Bawahan" --> DISP_FORM["Buka Form Buat Disposisi Memorandum:
        • Pilih Pejabat / Staf Bawahan (Multi-Penerima)
        • Tentukan Urgensi & Sifat Instruksi
        • Input Catatan Instruksi & Unggah Lampiran Tambahan"]
        
        DISP_FORM --> SEND_DISP["Kirim Disposisi"]
        
        SEND_DISP --> SUB_INBOX["Masuk ke Kotak Masuk Disposisi Memo Bawahan
        (Bawahan dapat menindaklanjuti atau meneruskan disposisi berantai)"]
        
        SUB_INBOX --> DISP_TREE["Riwayat Disposisi Terhubung (Timeline / Tree)
        Dapat Dicetak via: Cetak Lembar Disposisi PDF"]
    end

    %% =========================================================================
    %% TAHAP 6: ALUR PEMBATALAN PASCA-TERBIT (JIKA DIPERLUKAN)
    %% =========================================================================
    subgraph TAHAP_6["6. PEMBATALAN DOKUMEN RESMI PASCA-TERBIT"]
        FINAL_STATE -.->|Jika Terjadi Kesalahan Fatal / Kebijakan Dibatalkan| REQ_CANCEL["Permohonan Pembatalan Dokumen Sah"]
        REQ_CANCEL --> AUTH_CANCEL{"Otorisasi:
        Hanya Penandatangan Asli atau Super Admin"}
        
        AUTH_CANCEL -- "Disetujui Batal" --> DO_CANCEL["1. Status Berubah: BATAL
        2. PDF Diberi Watermark Resmi 'DIBATALKAN'
        3. Notifikasi Otomatis Terkirim ke Seluruh Penerima & CC
        4. Nomor Memorandum Dikunci (Tidak Boleh Dipakai Ulang)"]
    end
```

---

## 3. Matriks Peran & Hak Akses pada Setiap Status Memorandum

| Peran Aktor | `draft` | `menunggu_persetujuan` | `revisi` | `menunggu_ttd` | `selesai` | `batal` |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: |
| **Pembuat / Konseptor** | Edit Penuh, Hapus, Kirim | Lihat, Ubah Draft Field*, Batal | Edit Penuh, Kirim Ulang, Batal | Lihat, Ubah Draft Field* | Lihat, Unduh PDF, Tracking | Lihat (Watermark Batal) |
| **Sekretaris (Pendamping)** | Mewarisi hak Pembuat | Mewarisi hak Pembuat | Mewarisi hak Pembuat | Mewarisi hak Pembuat | Mewarisi hak Pembuat | Lihat |
| **Pemeriksa (Reviewer)** | Tidak Terlihat | Review, Setujui, Kembalikan (Revisi), Batal | Tidak Aktif (Menunggu Konseptor) | Riwayat Saja | Lihat Riwayat | Lihat |
| **Penandatangan (Signer)** | Tidak Terlihat | Riwayat/Monitoring | Riwayat/Monitoring | Review, Setujui & TTE, Kembalikan, Batal | Lihat, Unduh PDF, Batalkan Resmi | Lihat |
| **Penerima Utama (Kepada)** | Tidak Terlihat | Tidak Terlihat | Tidak Terlihat | Tidak Terlihat | Buka, Baca, Disposisi Bawahan | Notifikasi Batal |
| **Tembusan (CC)** | Tidak Terlihat | Tidak Terlihat | Tidak Terlihat | Tidak Terlihat | Buka, Baca (Info Only) | Notifikasi Batal |

*\*Catatan*: Sesuai standar SSOT SIPADI ([PRD_FONDASI_SSOT_DAN_OPTIMASI_MEMORANDUM_KOTAKPROSES.md](file:///e:/Local/SIPADI/docs/PRD_FONDASI_SSOT_DAN_OPTIMASI_MEMORANDUM_KOTAKPROSES.md)), Pembuat memo tetap diberikan hak ubah metadata/isi selama memorandum belum disahkan (*selesai*) agar tidak perlu membatalkan seluruh berkas jika ada perbaikan minor.

---

## 4. Format Penomoran Otomatis Memorandum SIPADI

Saat Penandatangan menekan tombol **Setujui & Tanda Tangani**, sistem secara otomatis menerbitkan nomor memorandum dengan formula baku:

$$\text{Format: } \mathbf{[NomorUrut]/MM/[KodeArsip]/[KodeJabatan]/[BulanRomawi]/[Tahun]}$$

* **NomorUrut**: Nomor urut otomatis per penandatangan pada tahun berjalan (didukung loop proteksi duplikasi).
* **MM**: Kode baku naskah Memorandum.
* **KodeArsip**: Kode klasifikasi arsip (misal `HKP.00`, `SDM.01`, `KUG.02`).
* **KodeJabatan**: Kode jabatan unit kerja penandatangan (misal `SHS.01` untuk Direktur Utama).
* **BulanRomawi**: Angka romawi bulan penerbitan (misal `XI` untuk November).
* **Tahun**: 4 digit tahun (misal `2026`).

Contoh Nomor Terbit Riil:
$$\mathbf{1/MM/HKP.00/SHS.01/16/XI/2026}$$

---

## 5. Hubungan Integrasi Antar-Tabel Database (Read-Only Blueprint)

1. **`tb_memo`**: Tabel induk data memorandum (perihal, tanggal, nomor_memo, status, pembuat_id, penandatangan_id).
2. **`tb_memo_pemeriksa`**: Tabel rantai approval pemeriksa (urutan, karyawan_id, assignment_id, status_pemeriksa).
3. **`tb_memo_penerima`**: Tabel penerima utama (*kepada*).
4. **`tb_tembusan_memo`**: Tabel tembusan naskah (*CC*).
5. **`tb_disposisi_memo` & `tb_disposisi_memo_detail`**: Tabel transaksi rantai disposisi antar-bawahan setelah memo selesai.
6. **`tb_arsip_sipadi` & `tb_arsip_sipadi_akses`**: Repositori arsip digital permanen dokumen terbit.
