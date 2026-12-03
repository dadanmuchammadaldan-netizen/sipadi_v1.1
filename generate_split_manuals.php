<?php

$indexPath = __DIR__ . '/public/manual-book/index.html';
$html = file_get_contents($indexPath);

// Extract head (lines up to <div class="book-desk">)
$posBookDesk = strpos($html, '<div class="book-desk">');
if ($posBookDesk === false) {
    die("Error: book-desk not found\n");
}

$headerPart = substr($html, 0, $posBookDesk);

// Extract footer scripts (from last </div> of book-desk to end)
$posClosingDesk = strrpos($html, '    </div>');
$footerPart = substr($html, $posClosingDesk);

// Helper function to extract page content by page id
function getPageContent($html, $pageId) {
    $startStr = '<div class="book-page" id="' . $pageId . '">';
    $posStart = strpos($html, $startStr);
    if ($posStart === false) return '';
    
    // Find next page or end of book-desk
    $nextPos = strpos($html, '<div class="book-page" id="page-', $posStart + strlen($startStr));
    if ($nextPos === false) {
        $nextPos = strpos($html, '    </div>', $posStart);
    }
    
    return substr($html, $posStart, $nextPos - $posStart);
}

// Function to generate audit nav
function generateAuditNav($activeTab) {
    $tabs = [
        'eksternal' => [
            'url' => 'surat-keluar-eksternal.html',
            'icon' => 'fa-paper-plane',
            'label' => '1. Surat Keluar Eksternal (ID: 3227)',
            'badge' => '1/SKL/...',
            'color' => '#005691'
        ],
        'internal' => [
            'url' => 'surat-keluar-internal.html',
            'icon' => 'fa-building',
            'label' => '2. Surat Keluar Internal (ID: 3228)',
            'badge' => '1/SE/...',
            'color' => '#6b21a8'
        ],
        'memo' => [
            'url' => 'memorandum.html',
            'icon' => 'fa-file-alt',
            'label' => '3. Memorandum Internal (ID: 6585)',
            'badge' => '1/MM/...',
            'color' => '#065f46'
        ]
    ];

    $html = '<nav class="audit-nav-bar" style="background: #ffffff; border-bottom: 2px solid #e2e8f0; padding: 10px 24px; position: sticky; top: 58px; z-index: 998; box-shadow: 0 4px 12px rgba(0,0,0,0.04); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">';
    $html .= '<div style="display: flex; align-items: center; gap: 10px;">';
    $html .= '<span style="font-size: 0.8rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b; margin-right: 4px;"><i class="fas fa-clipboard-check mr-1 text-primary"></i> MODUL AUDIT:</span>';
    
    foreach ($tabs as $key => $tab) {
        $isActive = ($key === $activeTab);
        $bg = $isActive ? $tab['color'] : '#f8fafc';
        $textColor = $isActive ? '#ffffff' : '#334155';
        $border = $isActive ? $tab['color'] : '#cbd5e1';
        $shadow = $isActive ? 'box-shadow: 0 4px 12px rgba(0,0,0,0.15);' : '';
        
        $html .= '<a href="' . $tab['url'] . '" style="text-decoration: none; display: inline-flex; align-items: center; gap: 8px; padding: 8px 16px; border-radius: 8px; font-size: 0.86rem; font-weight: 700; background: ' . $bg . '; color: ' . $textColor . '; border: 1px solid ' . $border . '; ' . $shadow . ' transition: all 0.2s ease;">';
        $html .= '<i class="fas ' . $tab['icon'] . '"></i> ' . $tab['label'];
        $html .= '</a>';
    }
    
    $html .= '</div>';
    $html .= '<div style="display: flex; align-items: center; gap: 8px;">';
    $html .= '<a href="index.html" style="text-decoration: none; font-size: 0.82rem; font-weight: 600; color: #0284c7; padding: 6px 12px; border-radius: 6px; background: #f0f9ff; border: 1px solid #bae6fd;"><i class="fas fa-book mr-1"></i> Buka Versi Gabungan (Full Book)</a>';
    $html .= '</div>';
    $html .= '</nav>';

    return $html;
}

// -------------------------------------------------------------
// 1. SURAT KELUAR EKSTERNAL (Pages 3, 4, 5, 6)
// -------------------------------------------------------------
$contentEks = getPageContent($html, 'page-3') . "\n" .
              getPageContent($html, 'page-4') . "\n" .
              getPageContent($html, 'page-5') . "\n" .
              getPageContent($html, 'page-6');

$bannerEks = '
<div style="background: linear-gradient(135deg, #005691 0%, #0369a1 100%); color: #ffffff; padding: 22px 28px; border-radius: 12px; margin-bottom: 24px; box-shadow: 0 6px 20px rgba(0,86,145,0.2);">
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 14px;">
        <div>
            <span style="background: rgba(255,255,255,0.2); padding: 3px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em;">AUDIT MODUL 1 DARI 3</span>
            <h1 style="font-size: 1.6rem; font-weight: 800; margin: 8px 0 4px 0; color: #ffffff;">Siklus Lengkap Surat Keluar Eksternal</h1>
            <p style="margin: 0; opacity: 0.9; font-size: 0.92rem; color: #e0f2fe;">Penerbitan surat keluar tujuan luar perusahaan, penetapan alamat kota eksternal, tanda tangan digital, tembusan, dan cetak riwayat disposisi.</p>
        </div>
        <div style="background: rgba(255,255,255,0.12); backdrop-filter: blur(8px); padding: 12px 18px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.25); text-align: right;">
            <div style="font-size: 0.75rem; opacity: 0.8; text-transform: uppercase;">Dokumen Sampel Riil:</div>
            <div style="font-family: \'JetBrains Mono\', monospace; font-size: 1.05rem; font-weight: 700; color: #fed7aa;">1/SKL/HKP.10.2/SHS.01/16/XI/2026</div>
            <div style="font-size: 0.78rem; opacity: 0.85; margin-top: 2px;">ID Sistem: 3227 &bull; Format: Eksternal</div>
        </div>
    </div>
</div>
';

$fileEks = $headerPart . generateAuditNav('eksternal') . '<div class="book-desk">' . $bannerEks . $contentEks . $footerPart;
file_put_contents(__DIR__ . '/public/manual-book/surat-keluar-eksternal.html', $fileEks);
echo "Generated surat-keluar-eksternal.html\n";

// -------------------------------------------------------------
// 2. SURAT KELUAR INTERNAL (Pages 7, 8, 9)
// -------------------------------------------------------------
$contentInt = getPageContent($html, 'page-7') . "\n" .
              getPageContent($html, 'page-8') . "\n" .
              getPageContent($html, 'page-9');

// Replace the 2-row screenshot with single-row screenshot in surat-keluar-internal.html
$contentInt = str_replace(
    'assets/internal_surat_masuk_daftar_dirut.png',
    'assets/internal_surat_masuk_daftar_single.png',
    $contentInt
);

$bannerInt = '
<div style="background: linear-gradient(135deg, #4c1d95 0%, #6b21a8 100%); color: #ffffff; padding: 22px 28px; border-radius: 12px; margin-bottom: 24px; box-shadow: 0 6px 20px rgba(107,33,168,0.2);">
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 14px;">
        <div>
            <span style="background: rgba(255,255,255,0.2); padding: 3px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em;">AUDIT MODUL 2 DARI 3</span>
            <h1 style="font-size: 1.6rem; font-weight: 800; margin: 8px 0 4px 0; color: #ffffff;">Siklus Lengkap Surat Keluar Internal</h1>
            <p style="margin: 0; opacity: 0.9; font-size: 0.92rem; color: #f3e8ff;">Penerbitan surat keluar antar-unit kerja internal PT Sang Hyang Seri, approval Plh, pengesahan Direktur Utama, penerimaan surat masuk, dan pembuatan lembar disposisi.</p>
        </div>
        <div style="background: rgba(255,255,255,0.12); backdrop-filter: blur(8px); padding: 12px 18px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.25); text-align: right;">
            <div style="font-size: 0.75rem; opacity: 0.8; text-transform: uppercase;">Dokumen Sampel Riil:</div>
            <div style="font-family: \'JetBrains Mono\', monospace; font-size: 1.05rem; font-weight: 700; color: #fef08a;">1/SE/HKP.10.1/SHS.01/17/XI/2026</div>
            <div style="font-size: 0.78rem; opacity: 0.85; margin-top: 2px;">ID Sistem: 3228 &bull; Format: Internal</div>
        </div>
    </div>
</div>
';

$fileInt = $headerPart . generateAuditNav('internal') . '<div class="book-desk">' . $bannerInt . $contentInt . $footerPart;
file_put_contents(__DIR__ . '/public/manual-book/surat-keluar-internal.html', $fileInt);
echo "Generated surat-keluar-internal.html\n";

// -------------------------------------------------------------
// 3. MEMORANDUM INTERNAL (Pages 10, 11, 12)
// -------------------------------------------------------------
$contentMemo = getPageContent($html, 'page-10') . "\n" .
               getPageContent($html, 'page-11') . "\n" .
               getPageContent($html, 'page-12');

$bannerMemo = '
<div style="background: linear-gradient(135deg, #064e3b 0%, #047857 100%); color: #ffffff; padding: 22px 28px; border-radius: 12px; margin-bottom: 24px; box-shadow: 0 6px 20px rgba(4,120,87,0.2);">
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 14px;">
        <div>
            <span style="background: rgba(255,255,255,0.2); padding: 3px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em;">AUDIT MODUL 3 DARI 3</span>
            <h1 style="font-size: 1.6rem; font-weight: 800; margin: 8px 0 4px 0; color: #ffffff;">Siklus Hidup Lengkap Memorandum Internal</h1>
            <p style="margin: 0; opacity: 0.9; font-size: 0.92rem; color: #d1fae5;">Nota dinas internal antar-pimpinan, verifikasi draf memo oleh Plh, peralihan peran, tanda tangan digital Direktur Utama, terbit nomor sah, dan disposisi memorandum.</p>
        </div>
        <div style="background: rgba(255,255,255,0.12); backdrop-filter: blur(8px); padding: 12px 18px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.25); text-align: right;">
            <div style="font-size: 0.75rem; opacity: 0.8; text-transform: uppercase;">Dokumen Sampel Riil:</div>
            <div style="font-family: \'JetBrains Mono\', monospace; font-size: 1.05rem; font-weight: 700; color: #a7f3d0;">1/MM/HKP.00/SHS.01/16/XI/2026</div>
            <div style="font-size: 0.78rem; opacity: 0.85; margin-top: 2px;">ID Sistem: 6585 &bull; Jenis: Memorandum</div>
        </div>
    </div>
</div>
';

$fileMemo = $headerPart . generateAuditNav('memo') . '<div class="book-desk">' . $bannerMemo . $contentMemo . $footerPart;
file_put_contents(__DIR__ . '/public/manual-book/memorandum.html', $fileMemo);
echo "Generated memorandum.html\n";

echo "All 3 separated audit manuals generated successfully!\n";
