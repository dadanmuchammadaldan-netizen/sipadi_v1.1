<?php

namespace App\Services\DokumenNaskah;

/**
 * Sanitasi keamanan ringan untuk konten HTML TinyMCE modul Naskah Dinas.
 * Menjaga struktur <p>, <ol>, <ul>, <li>, <table>, dan inline style tetap utuh
 * agar tampilan editor, halaman detail, dan hasil cetak PDF konsisten.
 */
final class NaskahHtmlSanitizer
{
    public static function clean(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }

        // Hapus tag berbahaya beserta isinya
        $html = preg_replace(
            '#<\s*(script|iframe|object|embed|form|applet|meta|base)\b[^>]*>.*?<\s*/\s*\1\s*>#is',
            '',
            $html
        ) ?? $html;

        // Hapus self-closing / unpaired dangerous tags
        $html = preg_replace(
            '#<\s*(script|iframe|object|embed|form|applet|meta|base)\b[^>]*/?\s*>#is',
            '',
            $html
        ) ?? $html;

        // Hapus event handler inline (onclick, onload, onerror, dll)
        $html = preg_replace(
            '/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/is',
            '',
            $html
        ) ?? $html;

        // Netralkan skema berbahaya pada href / src
        $html = preg_replace(
            '/\b(href|src)\s*=\s*(["\'])\s*(?:javascript|vbscript|data\s*:\s*text\/html):.*?\2/is',
            '$1="#"',
            $html
        ) ?? $html;

        // Konversi ideographic space (U+3000, sering muncul dari copy-paste) ke &nbsp;
        // agar DomPDF (yang tidak punya glyph U+3000) tetap merender indentasinya.
        if (str_contains($html, "\u{3000}")) {
            $html = str_replace("\u{3000}", '&nbsp;&nbsp;&nbsp;', $html);
        }

        return $html;
    }
}
