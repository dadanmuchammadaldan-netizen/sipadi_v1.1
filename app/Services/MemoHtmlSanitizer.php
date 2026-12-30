<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;

final class MemoHtmlSanitizer
{
    /**
     * Tags that must be removed completely along with their inner contents.
     */
    public const DISALLOWED_SUBTREE_TAGS = [
        'script', 'iframe', 'object', 'embed', 'form', 'svg', 'canvas',
        'audio', 'video', 'source', 'track', 'map', 'area', 'base',
        'meta', 'link', 'style', 'xml', 'applet', 'frameset', 'frame',
        'math', 'input', 'button', 'textarea', 'select', 'option',
        'optgroup', 'noscript',
    ];

    /**
     * Allowed HTML tags in memo content.
     */
    public const ALLOWED_TAGS = [
        // Structure / Containers
        'div', 'p', 'span', 'br', 'hr', 'blockquote', 'pre', 'code',
        // Headings
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        // Text formatting
        'strong', 'b', 'em', 'i', 'u', 's', 'strike', 'del', 'sub', 'sup', 'mark', 'small',
        // Lists
        'ul', 'ol', 'li',
        // Tables
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td', 'caption', 'colgroup', 'col',
        // Media & Links
        'a', 'img',
    ];

    /**
     * Allowed attributes per tag (in addition to global allowed attributes).
     */
    public const ALLOWED_ATTRIBUTES_BY_TAG = [
        'a' => ['href', 'target', 'rel', 'title'],
        'img' => ['src', 'alt', 'title', 'width', 'height'],
        'table' => ['border', 'cellpadding', 'cellspacing', 'width', 'summary'],
        'td' => ['colspan', 'rowspan', 'scope', 'width', 'height'],
        'th' => ['colspan', 'rowspan', 'scope', 'width', 'height'],
        'colgroup' => ['span', 'width'],
        'col' => ['span', 'width'],
        'ol' => ['type', 'start', 'reversed'],
        'li' => ['value'],
    ];

    /**
     * Globally allowed attributes for any allowed tag.
     */
    public const GLOBAL_ALLOWED_ATTRIBUTES = [
        'class', 'style', 'title', 'dir',
    ];

    /**
     * Clean plain text fields (such as perihal, nomor surat, ringkasan) from
     * Word/Office mojibake (â€“, â€œ, â€), double-encoded NBSP, orphan Â, etc.
     */
    public static function cleanPlainText(?string $text): string
    {
        $text = is_string($text) ? trim($text) : '';
        if ($text === '') {
            return '';
        }

        if (str_contains($text, '\r') || str_contains($text, '\n')) {
            $text = str_replace(['\r\n', '\r', '\n'], ["\r\n", "\r", "\n"], $text);
        }

        $mojibakeMap = [
            'mÂ²' => 'm²',
            'mÂ³' => 'm³',
            'Â°' => '°',
            'Â±' => '±',
            'Â§' => '§',
            'Â©' => '©',
            'Â®' => '®',
            'â€“' => '-',
            'â€”' => '-',
            'â€œ' => '"',
            'â€' => '"',
            'œ' => '"',
            'â€˜' => "'",
            'â€™' => "'",
            'â€¦' => '...',
        ];
        $text = str_replace(array_keys($mojibakeMap), array_values($mojibakeMap), $text);

        $doubleEncodedNbsp = ["\xC3\x82\xC2\xA0", "\xC3\x82 ", "\xC3\x82", "\xC2\xA0", "\u{00A0}", 'Â ', 'Â'];
        $text = str_replace($doubleEncodedNbsp, ' ', $text);

        // Normalize multiple spaces and tabs into single space
        $text = preg_replace('/[ \t]+/', ' ', $text);

        return trim((string) $text);
    }

    public static function clean(?string $html): string
    {
        return \App\Services\DokumenNaskah\NaskahHtmlSanitizer::clean($html);
    }

    public static function cleanSuratKeluar(?string $html): string
    {
        return \App\Services\DokumenNaskah\NaskahHtmlSanitizer::clean($html);
    }

    public static function optimizeForDisplay(?string $html): string
    {
        return \App\Services\DokumenNaskah\NaskahHtmlSanitizer::clean($html);
    }

    public static function optimizeSuratKeluarForDisplay(?string $html): string
    {
        return \App\Services\DokumenNaskah\NaskahHtmlSanitizer::clean($html);
    }

    private static function sanitize(?string $html, bool $preserveTypography): string
    {
        $html = is_string($html) ? trim($html) : '';

        if ($html === '') {
            return '';
        }

        // Normalisasi jika ada teks dengan literal escaped newlines ("\r\n", "\n", "\r")
        if (str_contains($html, '\r') || str_contains($html, '\n')) {
            $html = str_replace(['\r\n', '\r', '\n'], ["\r\n", "\r", "\n"], $html);
        }

        // Unescape escaped quotes ("\"" or "\'") from legacy inputs or JSON encoding
        if (str_contains($html, '\"') || str_contains($html, "\\'")) {
            $html = str_replace(['\"', "\\'"], ['"', "'"], $html);
        }

        // Bersihkan karakter mojibake hasil copy-paste Word/Office seperti â€“ (en-dash), â€œ/â€ (quotes), dsb
        $mojibakeMap = [
            'mÂ²' => 'm²',
            'mÂ³' => 'm³',
            'Â°' => '°',
            'Â±' => '±',
            'Â§' => '§',
            'Â©' => '©',
            'Â®' => '®',
            'â€“' => '-',
            'â€”' => '-',
            'â€œ' => '"',
            'â€' => '"',
            'œ' => '"',
            'â€˜' => "'",
            'â€™' => "'",
            'â€¦' => '...',
        ];
        $html = str_replace(array_keys($mojibakeMap), array_values($mojibakeMap), $html);

        // Normalisasi double-encoded UTF-8 NBSP dan artefak encoding seperti Â (\xc2\xa0, \xc3\x82\xc2\xa0)
        $doubleEncodedNbsp = ["\xC3\x82\xC2\xA0", "\xC3\x82 ", "\xC3\x82", "\xC2\xA0", "\u{00a0}", 'Â ', 'Â'];
        $html = str_replace($doubleEncodedNbsp, ' ', $html);

        // Trim runaway trailing spaces inside paragraph tags before </p>
        $html = preg_replace('/[ \t]+<\/p>/', '</p>', $html);

        // Strip dangerous void/self-closing tags prior to libxml parsing to prevent swallow of sibling elements
        $html = preg_replace('/<\/?(?:embed|base|keygen|param|track|source)\b[^>]*>/i', '', $html);

        libxml_use_internal_errors(true);

        $dom = new DOMDocument('1.0', 'UTF-8');

        $options = 0;
        if (defined('LIBXML_HTML_NOIMPLIED')) {
            $options |= LIBXML_HTML_NOIMPLIED;
        }
        if (defined('LIBXML_HTML_NODEFDTD')) {
            $options |= LIBXML_HTML_NODEFDTD;
        }

        $wrapperHtml = '<div>'.$html.'</div>';

        $dom->loadHTML('<?xml encoding="utf-8" ?>'.$wrapperHtml, $options);

        $xpath = new DOMXPath($dom);

        // Remove comments
        foreach ($xpath->query('//comment()') as $comment) {
            $comment->parentNode?->removeChild($comment);
        }

        // Remove Word/Office related namespaced tags and other non-content tags
        foreach ($xpath->query('//*[contains(name(),":")]') as $node) {
            $node->parentNode?->removeChild($node);
        }

        // Remove dangerous/unauthorized subtree tags along with their inner contents
        $nodesToRemove = [];
        foreach ($xpath->query('//*') as $node) {
            if (! $node instanceof DOMElement) {
                continue;
            }
            $tagName = strtolower($node->tagName);
            if (in_array($tagName, self::DISALLOWED_SUBTREE_TAGS, true)) {
                $nodesToRemove[] = $node;
            }
        }
        foreach ($nodesToRemove as $node) {
            if ($node->parentNode) {
                $node->parentNode->removeChild($node);
            }
        }

        // Unwrap any non-allowed tag (preserving text and safe inner nodes)
        $wrapper = $dom->getElementsByTagName('div')->item(0);
        $nodesToUnwrap = [];
        foreach ($xpath->query('//*') as $node) {
            if (! $node instanceof DOMElement || $node === $wrapper) {
                continue;
            }
            $tagName = strtolower($node->tagName);
            if (! in_array($tagName, self::ALLOWED_TAGS, true)) {
                $nodesToUnwrap[] = $node;
            }
        }
        foreach ($nodesToUnwrap as $node) {
            $parent = $node->parentNode;
            if ($parent) {
                while ($node->firstChild) {
                    $parent->insertBefore($node->firstChild, $node);
                }
                $parent->removeChild($node);
            }
        }

        if (! $preserveTypography) {
            self::unwrapAllSpans($dom);
        }

        // Sanitize attributes
        foreach ($xpath->query('//*') as $node) {
            if (! $node instanceof DOMElement) {
                continue;
            }

            self::sanitizeElementAttributes($node, $preserveTypography);
        }

        if (! $preserveTypography) {
            // Memo boleh dirapikan, tetapi Surat Keluar harus mempertahankan
            // paragraf kosong dari editor.
            $paragraphNodes = [];
            foreach ($dom->getElementsByTagName('p') as $p) {
                $paragraphNodes[] = $p;
            }

            foreach ($paragraphNodes as $p) {
                $text = trim(str_replace("\u{00A0}", ' ', (string) $p->textContent));

                $hasBlockChild = false;
                foreach (['img', 'table', 'ul', 'ol', 'li', 'blockquote'] as $tagName) {
                    if ($p->getElementsByTagName($tagName)->length > 0) {
                        $hasBlockChild = true;
                        break;
                    }
                }

                if (! $hasBlockChild && $text === '') {
                    $p->parentNode?->removeChild($p);
                }
            }
        }

        // Normalize whitespace and split paragraphs that use <br> into separate
        // paragraph nodes so pagination and list detection behave predictably.
        self::normalizeNbspInTextNodes($xpath);

        $wrapperNode = $dom->getElementsByTagName('div')->item(0);
        if ($wrapperNode instanceof DOMElement) {
            // Split paragraphs by explicit line breaks and convert sequences that
            // look like enumerated/bullet items into proper <ol>/<ul> lists.
            self::splitParagraphsByLineBreaks($dom, $wrapperNode);
            self::convertParagraphLists($dom, $wrapperNode);
            // Remove any newly empty paragraphs after transformation.
            self::removeEmptyParagraphChildren($wrapperNode);
        }

        $wrapper = $dom->getElementsByTagName('div')->item(0);
        if (! $wrapper instanceof DOMElement) {
            return $html;
        }

        if ($preserveTypography) {
            self::unwrapRedundantSpans($dom);
        }

        $result = '';
        foreach (iterator_to_array($wrapper->childNodes) as $child) {
            $result .= $dom->saveHTML($child);
        }

        return trim($result);
    }

    private static function normalizeNbspInTextNodes(DOMXPath $xpath): void
    {
        foreach ($xpath->query('//text()') as $node) {
            if (! $node instanceof DOMNode) {
                continue;
            }

            $node->nodeValue = str_replace(["\xC3\x82\xC2\xA0", "\xC3\x82", "\u{00A0}", "\xC2\xA0", 'Â'], ' ', (string) $node->nodeValue);
        }
    }

    private static function splitParagraphsByLineBreaks(DOMDocument $dom, DOMElement $wrapper): void
    {
        $children = iterator_to_array($wrapper->childNodes);

        foreach ($children as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            // Treat simple block containers the same as paragraphs for splitting.
            if (! in_array($tag, ['p', 'div'], true)) {
                continue;
            }

            if ($child->getElementsByTagName('br')->length === 0) {
                continue;
            }

            $segments = [];
            $current = $dom->createElement('p');

            while ($child->firstChild) {
                $node = $child->firstChild;

                if ($node instanceof DOMElement && strtolower($node->tagName) === 'br') {
                    $child->removeChild($node);
                    $segments[] = $current;
                    $current = $dom->createElement('p');

                    continue;
                }

                $current->appendChild($node);
            }

            $segments[] = $current;

            foreach ($segments as $segment) {
                $wrapper->insertBefore($segment, $child);
            }

            $wrapper->removeChild($child);
        }
    }

    private static function removeEmptyParagraphChildren(DOMElement $wrapper): void
    {
        $children = iterator_to_array($wrapper->childNodes);

        foreach ($children as $child) {
            if (! $child instanceof DOMElement || strtolower($child->tagName) !== 'p') {
                continue;
            }

            $text = trim((string) $child->textContent);
            $hasElementContent = $child->getElementsByTagName('img')->length > 0
                || $child->getElementsByTagName('table')->length > 0
                || $child->getElementsByTagName('ul')->length > 0
                || $child->getElementsByTagName('ol')->length > 0
                || $child->getElementsByTagName('blockquote')->length > 0;

            if (! $hasElementContent && $text === '') {
                $wrapper->removeChild($child);
            }
        }
    }

    private static function convertParagraphLists(DOMDocument $dom, DOMElement $wrapper): void
    {
        $activeList = null;
        $activeMeta = null;
        $lastLi = null;

        $node = $wrapper->firstChild;
        while ($node) {
            $next = $node->nextSibling;

            if (! $node instanceof DOMElement) {
                if ($node->nodeType === XML_TEXT_NODE && trim(str_replace("\u{00A0}", ' ', (string) $node->nodeValue)) === '') {
                    $node = $next;

                    continue;
                }

                $activeList = null;
                $activeMeta = null;
                $lastLi = null;
                $node = $next;

                continue;
            }

            $tag = strtolower($node->tagName);
            if (! in_array($tag, ['p', 'div'], true)) {
                $activeList = null;
                $activeMeta = null;
                $lastLi = null;
                $node = $next;

                continue;
            }

            // Use textContent which flattens inline tags; normalize nbsp.
            $text = trim(str_replace("\u{00A0}", ' ', (string) $node->textContent));
            $meta = self::detectListMarker($text);

            if ($meta !== null) {
                $indent = self::extractParagraphListIndent(
                    (string) $node->getAttribute('style'),
                    (string) $node->textContent
                );
                $meta['indent'] = $indent;

                if ($activeList === null || $activeMeta === null || $activeMeta['kind'] !== $meta['kind'] || $activeMeta['type'] !== $meta['type'] || ($activeMeta['indent'] ?? '') !== $indent) {
                    $activeList = $dom->createElement($meta['kind'] === 'ul' ? 'ul' : 'ol');
                    if ($meta['kind'] === 'ol') {
                        if ($meta['type'] !== null) {
                            $activeList->setAttribute('type', $meta['type']);
                        }
                        if (($meta['start'] ?? 1) > 1) {
                            $activeList->setAttribute('start', (string) $meta['start']);
                        }
                    }
                    if ($indent !== '') {
                        $activeList->setAttribute('style', 'margin-left: '.$indent);
                    }

                    $wrapper->insertBefore($activeList, $node);
                    $activeMeta = $meta;
                    $lastLi = null;
                }

                $li = $dom->createElement('li');
                while ($node->firstChild) {
                    $li->appendChild($node->firstChild);
                }

                self::stripListPrefixFromFirstTextNode($li, $meta['stripRegex']);
                $activeList->appendChild($li);
                $lastLi = $li;

                $wrapper->removeChild($node);
                $node = $next;

                continue;
            }

            $activeList = null;
            $activeMeta = null;
            $lastLi = null;
            $node = $next;
        }
    }

    private static function extractParagraphListIndent(string $styleAttr, string $rawText = ''): string
    {
        $styleAttr = trim($styleAttr);
        if ($styleAttr !== '') {
            foreach (array_filter(array_map('trim', explode(';', $styleAttr))) as $decl) {
                $parts = array_map('trim', explode(':', $decl, 2));
                if (count($parts) !== 2) {
                    continue;
                }
                $prop = strtolower($parts[0]);
                if (in_array($prop, ['margin-left', 'padding-left'], true)) {
                    $len = self::sanitizeCssLength(strtolower(trim($parts[1])), allowNegative: false);
                    if ($len !== null && ! preg_match('/^0(?:\.0+)?(?:px|pt|em|rem|cm|mm|in|%)?$/', $len)) {
                        return $len;
                    }
                }
            }
        }

        // Deteksi indentasi dari spasi / nbsp / tab di awal teks paragraf (misal "   a. ...")
        if ($rawText !== '' && preg_match('/^([ \t\x{00A0}]+)/u', $rawText, $m) === 1) {
            $leading = str_replace("\u{00A0}", ' ', $m[1]);
            $leading = str_replace("\t", '    ', $leading);
            $spaces = strlen($leading);
            if ($spaces >= 2) {
                return min($spaces * 6, 160).'px';
            }
        }

        return '';
    }

    /**
     * @return array{kind:'ol'|'ul', type: null|'a'|'A'|'1', stripRegex: string}|null
     */
    private static function detectListMarker(string $text): ?array
    {
        $text = trim(str_replace("\u{00A0}", ' ', $text));

        if ($text === '') {
            return null;
        }

        // Numeric markers: 1. or 1)
        if (preg_match('/^\s*([0-9]+)\s*[\.)]\s*/u', $text, $m) === 1) {
            return [
                'kind' => 'ol',
                'type' => '1',
                'start' => max(1, (int) $m[1]),
                'stripRegex' => '/^\s*[\x{00A0}\s]*'.preg_quote($m[1], '/').'\s*[\.)]\s*/u',
            ];
        }

        // Lower-alpha: a. or a)
        if (preg_match('/^\s*([a-z])\s*[\.)]\s*/u', $text, $m) === 1) {
            return [
                'kind' => 'ol',
                'type' => 'a',
                'start' => ord($m[1]) - ord('a') + 1,
                'stripRegex' => '/^\s*[\x{00A0}\s]*'.preg_quote($m[1], '/').'\s*[\.)]\s*/u',
            ];
        }

        // Upper-alpha: A. or A)
        if (preg_match('/^\s*([A-Z])\s*[\.)]\s*/u', $text, $m) === 1) {
            return [
                'kind' => 'ol',
                'type' => 'A',
                'start' => ord($m[1]) - ord('A') + 1,
                'stripRegex' => '/^\s*[\x{00A0}\s]*'.preg_quote($m[1], '/').'\s*[\.)]\s*/u',
            ];
        }

        // Bullets: hyphen, middle dot, or unicode bullet.
        if (preg_match('/^\s*[-\x{00B7}\x{2022}]\s*/u', $text) === 1) {
            return [
                'kind' => 'ul',
                'type' => null,
                'stripRegex' => '/^\s*[\x{00A0}\s]*[-\x{00B7}\x{2022}]\s*/u',
            ];
        }

        return null;
    }

    private static function stripListPrefixFromFirstTextNode(DOMNode $root, string $stripRegex): void
    {
        foreach (iterator_to_array($root->childNodes) as $child) {
            if ($child->nodeType === XML_TEXT_NODE) {
                $value = (string) $child->nodeValue;
                $value = str_replace("\u{00A0}", ' ', $value);
                $child->nodeValue = preg_replace($stripRegex, '', $value) ?? $value;

                return;
            }

            if ($child->hasChildNodes()) {
                self::stripListPrefixFromFirstTextNode($child, $stripRegex);

                return;
            }
        }
    }

    private static function sanitizeElementAttributes(DOMElement $el, bool $preserveTypography): void
    {
        if (! $el->hasAttributes()) {
            return;
        }

        $tagName = strtolower($el->tagName);
        $allowedAttrs = array_merge(
            self::GLOBAL_ALLOWED_ATTRIBUTES,
            self::ALLOWED_ATTRIBUTES_BY_TAG[$tagName] ?? []
        );

        // Iterate backwards because we'll remove attributes.
        for ($i = $el->attributes->length - 1; $i >= 0; $i--) {
            $attr = $el->attributes->item($i);
            if (! $attr instanceof \DOMAttr) {
                continue;
            }

            $name = strtolower($attr->name);

            // Strip any on* event handlers (onerror, onload, onclick, onmouseover, etc.)
            if (str_starts_with($name, 'on')) {
                $el->removeAttributeNode($attr);

                continue;
            }

            // Strip any attribute not in the allowlist
            if (! in_array($name, $allowedAttrs, true)) {
                $el->removeAttributeNode($attr);

                continue;
            }

            // Sanitize class
            if ($name === 'class') {
                $filtered = self::filterCssClasses((string) $attr->value);
                if ($filtered === '') {
                    $el->removeAttributeNode($attr);
                } else {
                    $el->setAttribute('class', $filtered);
                }

                continue;
            }

            // Sanitize style
            if ($name === 'style') {
                $filtered = self::filterCssStyle((string) $attr->value, $preserveTypography);
                if ($filtered === '') {
                    $el->removeAttributeNode($attr);
                } else {
                    $el->setAttribute('style', $filtered);
                }

                continue;
            }

            // Sanitize href on <a>
            if ($name === 'href') {
                $hrefVal = (string) $attr->value;
                if (! self::isSafeHref($hrefVal)) {
                    $el->removeAttributeNode($attr);
                } else {
                    $el->setAttribute('href', trim($hrefVal));
                    if (strtolower((string) $el->getAttribute('target')) === '_blank') {
                        $el->setAttribute('rel', 'noopener noreferrer');
                    }
                }

                continue;
            }

            // Sanitize target on <a>
            if ($name === 'target') {
                $targetVal = strtolower(trim((string) $attr->value));
                if (! in_array($targetVal, ['_blank', '_self'], true)) {
                    $el->removeAttributeNode($attr);
                } else {
                    $el->setAttribute('target', $targetVal);
                    if ($targetVal === '_blank' && ! $el->hasAttribute('rel')) {
                        $el->setAttribute('rel', 'noopener noreferrer');
                    }
                }

                continue;
            }

            // Sanitize rel on <a>
            if ($name === 'rel') {
                $tokens = preg_split('/\s+/', strtolower(trim((string) $attr->value))) ?: [];
                $safeTokens = array_intersect($tokens, ['noopener', 'noreferrer', 'nofollow']);
                if (empty($safeTokens)) {
                    $el->removeAttributeNode($attr);
                } else {
                    $el->setAttribute('rel', implode(' ', $safeTokens));
                }

                continue;
            }

            // Sanitize src on <img>
            if ($name === 'src' && $tagName === 'img') {
                $srcVal = (string) $attr->value;
                if (! self::isSafeImgSrc($srcVal)) {
                    $el->removeAttributeNode($attr);
                } else {
                    $cleanedSrc = self::cleanSrcString($srcVal);
                    $el->setAttribute('src', $cleanedSrc);
                }

                continue;
            }

            // Drop width/height only if they look like Word artifacts.
            if (in_array($name, ['width', 'height'], true)) {
                $value = trim((string) $attr->value, " \t\n\r\0\x0B\"\\'");
                if ($value === '' || str_contains(strtolower($value), 'pt')) {
                    $el->removeAttributeNode($attr);
                } else {
                    $el->setAttribute($name, $value);
                }

                continue;
            }

            // Numeric attributes like colspan, rowspan
            if (in_array($name, ['colspan', 'rowspan'], true)) {
                $value = trim((string) $attr->value);
                if (! ctype_digit($value) || (int) $value < 1) {
                    $el->removeAttributeNode($attr);
                } else {
                    $el->setAttribute($name, $value);
                }

                continue;
            }
        }
    }

    public static function isSafeHref(?string $url): bool
    {
        if ($url === null) {
            return false;
        }

        $url = trim($url);
        if ($url === '') {
            return false;
        }

        // Relative anchors and paths are safe if they contain no control characters
        if (str_starts_with($url, '#') || str_starts_with($url, '/') || str_starts_with($url, './') || str_starts_with($url, '../')) {
            return ! preg_match('/[\x00-\x1F\x7F]/', $url);
        }

        // Normalize by removing all ASCII control characters and whitespace within scheme check
        $cleaned = preg_replace('/[\x00-\x20\x7F]+/', '', $url);

        // Check for dangerous pseudo-protocols (javascript:, vbscript:, data:, file:)
        if (preg_match('/^(javascript|vbscript|data|file):/i', $cleaned)) {
            return false;
        }

        // Parse scheme
        $scheme = parse_url($url, PHP_URL_SCHEME);
        if ($scheme === null || $scheme === false) {
            return ! preg_match('/^(javascript|vbscript|data|file):/i', $cleaned);
        }

        return in_array(strtolower($scheme), ['http', 'https', 'mailto', 'tel'], true);
    }

    public static function isSafeImgSrc(?string $src): bool
    {
        if ($src === null) {
            return false;
        }

        $src = trim($src);
        if ($src === '') {
            return false;
        }

        $src = self::cleanSrcString($src);

        // Check for inline base64 image (TinyMCE format)
        if (str_starts_with(strtolower($src), 'data:')) {
            // Must strictly match safe raster image mime types (png, jpeg, gif, webp, bmp)
            // Explicitly disallows data:text/html, data:image/svg+xml, etc.
            return (bool) preg_match('#^data:image\/(png|jpe?g|gif|webp|bmp);base64,[A-Za-z0-9+/=\s]+$#i', $src);
        }

        // Relative paths
        if (str_starts_with($src, '/') || str_starts_with($src, './') || str_starts_with($src, '../')) {
            return ! preg_match('/[\x00-\x1F\x7F]/', $src);
        }

        $cleaned = preg_replace('/[\x00-\x20\x7F]+/', '', $src);
        if (preg_match('/^(javascript|vbscript|data|file):/i', $cleaned)) {
            return false;
        }

        $scheme = parse_url($src, PHP_URL_SCHEME);
        if ($scheme === null || $scheme === false) {
            return true;
        }

        return in_array(strtolower($scheme), ['http', 'https'], true);
    }

    public static function cleanSrcString(string $src): string
    {
        $srcVal = trim($src);
        if (str_contains($srcVal, '%5C%22') || str_contains($srcVal, '%5c%22') || str_contains($srcVal, '\"')) {
            return str_ireplace(['%5C%22', '%5c%22', '\\"', '"'], '', $srcVal);
        }

        return $srcVal;
    }

    private static function unwrapAllSpans(DOMDocument $dom): void
    {
        $spanNodes = [];
        foreach ($dom->getElementsByTagName('span') as $span) {
            $spanNodes[] = $span;
        }

        foreach ($spanNodes as $span) {
            if (! $span instanceof DOMElement || strtolower($span->tagName) !== 'span') {
                continue;
            }

            $parent = $span->parentNode;
            if (! $parent) {
                continue;
            }

            while ($span->firstChild) {
                $parent->insertBefore($span->firstChild, $span);
            }

            $parent->removeChild($span);
        }
    }

    private static function unwrapRedundantSpans(DOMDocument $dom): void
    {
        $spanNodes = [];
        foreach ($dom->getElementsByTagName('span') as $span) {
            $spanNodes[] = $span;
        }

        foreach ($spanNodes as $span) {
            if (! $span instanceof DOMElement || strtolower($span->tagName) !== 'span' || $span->hasAttributes()) {
                continue;
            }

            $parent = $span->parentNode;
            if (! $parent) {
                continue;
            }

            while ($span->firstChild) {
                $parent->insertBefore($span->firstChild, $span);
            }

            $parent->removeChild($span);
        }
    }

    private static function filterCssClasses(string $classAttr): string
    {
        $tokens = preg_split('/\s+/', trim($classAttr)) ?: [];

        $kept = [];
        foreach ($tokens as $token) {
            if ($token === '') {
                continue;
            }

            // Remove common Word classes.
            if (preg_match('/^(Mso|WordSection)/i', $token)) {
                continue;
            }

            $kept[] = $token;
        }

        return implode(' ', array_values(array_unique($kept)));
    }

    private static function filterCssStyle(string $styleAttr, bool $preserveTypography): string
    {
        $styleAttr = trim($styleAttr);
        if ($styleAttr === '') {
            return '';
        }

        $declarations = array_filter(array_map('trim', explode(';', $styleAttr)));

        $kept = [];
        foreach ($declarations as $decl) {
            $parts = array_map('trim', explode(':', $decl, 2));
            if (count($parts) !== 2) {
                continue;
            }

            [$prop, $value] = $parts;
            $prop = strtolower($prop);
            $value = trim($value);
            $lowerValue = strtolower($value);

            // Drop Word/MSO styles
            if (str_starts_with($prop, 'mso-') || $prop === 'tab-stops') {
                continue;
            }

            // Whitelist only what we intentionally support in memo content.
            if ($prop === 'text-align' && in_array($lowerValue, ['left', 'right', 'center', 'justify'], true)) {
                $kept[] = 'text-align: '.$lowerValue;
            }

            if ($prop === 'list-style-type' && in_array($lowerValue, self::allowedListStyleTypes(), true)) {
                $kept[] = 'list-style-type: '.$lowerValue;
            }

            if (in_array($prop, ['width', 'height', 'border-width', 'border-spacing'], true)) {
                $length = self::sanitizeCssLength($lowerValue);
                if ($length !== null) {
                    $kept[] = $prop.': '.$length;
                }
            }

            if ($prop === 'table-layout' && in_array($lowerValue, ['auto', 'fixed'], true)) {
                $kept[] = 'table-layout: '.$lowerValue;
            }

            if ($prop === 'border-collapse' && in_array($lowerValue, ['collapse', 'separate'], true)) {
                $kept[] = 'border-collapse: '.$lowerValue;
            }

            if ($prop === 'vertical-align' && in_array($lowerValue, ['baseline', 'top', 'middle', 'bottom', 'sub', 'super', 'text-top', 'text-bottom'], true)) {
                $kept[] = 'vertical-align: '.$lowerValue;
            }

            if (in_array($prop, ['border', 'border-color', 'background-color'], true)) {
                $colorOrBorder = self::sanitizeTableStyleValue($prop, $lowerValue);
                if ($colorOrBorder !== null) {
                    $kept[] = $prop.': '.$colorOrBorder;
                }
            }

            if (in_array($prop, ['margin-left', 'padding-left', 'text-indent'], true)
                || ($preserveTypography && in_array($prop, ['margin-right', 'margin-top', 'margin-bottom', 'padding-right'], true))
            ) {
                $cssLength = self::sanitizeCssLength($lowerValue, allowNegative: in_array($prop, ['margin-left', 'margin-right', 'margin-top', 'margin-bottom', 'text-indent'], true));
                if ($cssLength !== null) {
                    $kept[] = $prop.': '.$cssLength;
                }
            }

            if ($preserveTypography && $prop === 'line-height') {
                $lineHeight = self::sanitizeLineHeight($lowerValue);
                if ($lineHeight !== null) {
                    $kept[] = 'line-height: '.$lineHeight;
                }
            }

            if ($prop === 'font-family') {
                if ($preserveTypography) {
                    $fontFamily = self::sanitizeFontFamily($value);
                    if ($fontFamily !== null) {
                        $kept[] = 'font-family: '.$fontFamily;
                    }
                } elseif (self::isSegoeUiFontFamily($lowerValue)) {
                    $kept[] = 'font-family: "Segoe UI", Arial, sans-serif';
                }
            }

            if ($prop === 'font-size') {
                if ($preserveTypography) {
                    $fontSize = self::sanitizeFontSize($lowerValue);
                    if ($fontSize !== null) {
                        $kept[] = 'font-size: '.$fontSize;
                    }
                } elseif ($lowerValue === '10pt') {
                    $kept[] = 'font-size: 10pt';
                }
            }
        }

        return implode('; ', $kept);
    }

    private static function sanitizeTableStyleValue(string $property, string $value): ?string
    {
        if ($property === 'border') {
            return preg_match(
                '/^(?:0|[0-9]+(?:\.[0-9]+)?(?:px|pt|em|rem|cm|mm|in))\s+(?:none|hidden|dotted|dashed|solid|double|groove|ridge|inset|outset)(?:\s+(?:#[0-9a-f]{3,8}|[a-z]+))?$/i',
                $value
            ) === 1 ? $value : null;
        }

        return preg_match('/^(?:#[0-9a-f]{3,8}|[a-z]+)$/i', $value) === 1 ? $value : null;
    }

    /**
     * @return list<string>
     */
    private static function allowedListStyleTypes(): array
    {
        return [
            'decimal',
            'lower-alpha',
            'upper-alpha',
            'lower-roman',
            'upper-roman',
            'disc',
            'circle',
            'square',
        ];
    }

    private static function sanitizeFontFamily(string $value): ?string
    {
        $families = array_filter(array_map(
            fn (string $family): string => trim($family, " \t\n\r\0\x0B'\""),
            explode(',', $value)
        ));

        if ($families === []) {
            return null;
        }

        $sanitized = [];
        foreach ($families as $family) {
            if (preg_match('/^[a-z0-9 \-]+$/i', $family) !== 1) {
                return null;
            }

            $sanitized[] = str_contains($family, ' ') ? '"'.$family.'"' : $family;
        }

        return implode(', ', array_values(array_unique($sanitized)));
    }

    private static function isSegoeUiFontFamily(string $value): bool
    {
        $families = array_filter(array_map(
            fn (string $family): string => trim($family, " \t\n\r\0\x0B'\""),
            explode(',', $value)
        ));

        if ($families === []) {
            return false;
        }

        foreach ($families as $family) {
            if (! in_array($family, ['segoe ui', 'arial', 'sans-serif'], true)) {
                return false;
            }
        }

        return in_array('segoe ui', $families, true);
    }

    private static function sanitizeFontSize(string $value): ?string
    {
        $normalized = trim($value);

        if ($normalized === '') {
            return null;
        }

        if (preg_match('/^(?:[0-9]|1[0-9]|2[0-4])(?:\.[0-9]+)?(?:pt|px|em|rem|%)$/', $normalized) !== 1) {
            return null;
        }

        return $normalized;
    }

    private static function sanitizeCssLength(string $value, bool $allowNegative = false): ?string
    {
        $normalized = trim(strtolower($value));

        if ($normalized === '0') {
            return '0';
        }

        $pattern = $allowNegative
            ? '/^-?(?:[0-9]|[1-9][0-9]{0,2})(?:\.[0-9]+)?(?:px|pt|em|rem|%|cm|mm|in)$/'
            : '/^(?:[0-9]|[1-9][0-9]{0,2})(?:\.[0-9]+)?(?:px|pt|em|rem|%|cm|mm|in)$/';

        if (preg_match($pattern, $normalized) !== 1) {
            return null;
        }

        return $normalized;
    }

    private static function sanitizeLineHeight(string $value): ?string
    {
        $normalized = trim(strtolower($value));

        if ($normalized === 'normal') {
            return 'normal';
        }

        if (preg_match('/^(?:[0-9]|[1-9][0-9]{0,2})(?:\.[0-9]+)?$/', $normalized) === 1) {
            return $normalized;
        }

        return self::sanitizeCssLength($normalized);
    }
}
