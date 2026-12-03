<?php

namespace App\Services\Dev;

class PagedPreviewService
{
    /**
     * PoC sample HTML that mimics content produced by TinyMCE.
     *
     * Service ini sengaja tidak mengubah/membersihkan HTML TinyMCE.
     * Tujuan PoC adalah membaca HTML apa adanya lalu membiarkan Paged.js
     * melakukan pagination visual di presentation layer.
     */
    public function sampleTinyMceHtml(): string
    {
        return <<<'HTML'
<h2 style="text-align:center;">Contoh Isi Surat Panjang</h2>
<p style="text-align:justify;">Dengan hormat,</p>
<p style="text-align:justify;">Sehubungan dengan pelaksanaan User Acceptance Test Sistem Informasi Pengarsipan Digital, bersama ini kami sampaikan bahwa preview dokumen perlu mampu menampilkan isi surat dalam bentuk halaman A4 yang konsisten.</p>
<p style="text-align:justify;">Preview ini hanya Proof of Concept. Tidak mengubah workflow, TinyMCE, database, maupun proses generate PDF resmi SIPADI.</p>
<h3>Daftar Kebutuhan</h3>
<ol>
    <li>Assignment First tetap menjadi fondasi identity workflow.</li>
    <li>Preview mendukung heading, paragraph, numbering, bullet, nested list, table, image, bold, italic, underline, alignment, font family, dan font size.</li>
    <li>Pagination dilakukan otomatis oleh Paged.js.</li>
</ol>
<ul>
    <li><strong>Surat Keluar</strong>
        <ul>
            <li>Draft</li>
            <li>Persetujuan</li>
            <li>Finalisasi</li>
            <li>Status</li>
        </ul>
    </li>
    <li><em>Surat Masuk</em></li>
    <li><u>Memorandum</u></li>
</ul>
<table style="width:100%; border-collapse:collapse;" border="1" cellpadding="6">
    <thead>
        <tr>
            <th>No</th>
            <th>Komponen</th>
            <th>Status</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>1</td>
            <td>HTML TinyMCE</td>
            <td>Dibaca apa adanya</td>
        </tr>
        <tr>
            <td>2</td>
            <td>Paged.js</td>
            <td>Presentation Layer</td>
        </tr>
        <tr>
            <td>3</td>
            <td>PDF resmi</td>
            <td>Tidak berubah</td>
        </tr>
    </tbody>
</table>
<p style="text-align:justify;">Paragraf panjang berikut digunakan untuk memaksa konten melewati satu halaman A4. SIPADI membutuhkan preview yang nyaman dibaca administrator maupun user tanpa harus mengubah sumber data. Karena itu PoC ini mencoba memisahkan antara kebutuhan tampilan dan business rule. Tampilan boleh berkembang, tetapi source of truth dan workflow tetap dibekukan.</p>
<p style="text-align:justify;">Kalau konten surat bertambah panjang, Paged.js akan membagi konten menjadi halaman berikutnya. Dengan demikian user bisa melihat struktur halaman sebelum dokumen benar-benar dicetak atau diproses dalam workflow resmi.</p>
<p style="text-align:justify;">Ini paragraf tambahan untuk menguji halaman kedua. Lorem ipsum dolor sit amet, consectetur adipiscing elit. Donec hendrerit, justo sed ultrices hendrerit, neque tortor malesuada nibh, sit amet porta risus justo sed mauris. Integer facilisis lectus at ligula dapibus, vitae vestibulum mi aliquam.</p>
<p style="text-align:justify;">Ini paragraf tambahan untuk menguji halaman ketiga jika ruang tidak cukup. Vestibulum ante ipsum primis in faucibus orci luctus et ultrices posuere cubilia curae; Integer in malesuada magna. Suspendisse potenti. Curabitur pharetra pretium sapien, a dapibus erat bibendum quis.</p>
HTML;
    }
}
