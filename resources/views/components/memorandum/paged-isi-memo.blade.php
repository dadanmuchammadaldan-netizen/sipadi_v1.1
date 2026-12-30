@php
    $isiMemo = (string) ($isiMemo ?? '');
    if ($isiMemo !== '') {
        $isiMemo = \App\Services\MemoHtmlSanitizer::optimizeForDisplay($isiMemo);

        // Bungkus tabel dengan container responsive agar di HP tidak meluap keluar batas halaman
        if (stripos($isiMemo, '<table') !== false && ! str_contains($isiMemo, 'table-responsive-memo')) {
            $isiMemo = preg_replace_callback('/<table\b[^>]*>.*?<\/table>/is', function ($matches) {
                return '<div class="table-responsive-memo">' . $matches[0] . '</div>';
            }, $isiMemo);
        }
    }
    $renderedIsiMemo = $isiMemo;
@endphp

@if (blank($isiMemo))
    <p class="text-muted">-</p>
@else
    <style>
        .memo-static-viewer.surat-a4-sheet {
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            border-radius: 0.75rem;
            padding: 1.5rem 1rem;
            display: flex;
            justify-content: center;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        .memo-static-viewer .surat-a4-sheet__content {
            width: 100%;
            max-width: 210mm;
            min-height: 297mm;
            margin: 0 auto;
            padding: 25mm 20mm 25mm;
            background: #ffffff;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
            border-radius: 0.25rem;
            box-sizing: border-box;
            word-wrap: break-word;
            overflow-wrap: break-word;
            color: #1e293b;
            font-size: 11pt;
            line-height: 1.6;
            font-family: inherit;
        }
        /* Responsif gambar di dalam isi memo */
        .memo-static-viewer .surat-a4-sheet__content img {
            max-width: 100% !important;
            height: auto !important;
            display: inline-block;
            margin: 0.5rem auto;
            border-radius: 0.375rem;
        }
        /* Responsif tabel di dalam isi memo */
        .memo-static-viewer .surat-a4-sheet__content .table-responsive-memo {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            margin: 1rem 0;
            border-radius: 0.375rem;
        }
        .memo-static-viewer .surat-a4-sheet__content table {
            max-width: 100% !important;
            border-collapse: collapse;
            margin: 1rem 0;
            table-layout: auto;
            border: 1px solid #cbd5e1;
            background: #ffffff;
        }
        .memo-static-viewer .surat-a4-sheet__content table:not([style*="width"]):not([width]) {
            width: 100%;
        }
        .memo-static-viewer .surat-a4-sheet__content th,
        .memo-static-viewer .surat-a4-sheet__content td {
            padding: 0.5rem 0.65rem;
            border: 1px solid #cbd5e1;
            vertical-align: middle;
            font-size: 10pt;
            word-break: normal;
            overflow-wrap: break-word;
        }
        .memo-static-viewer .surat-a4-sheet__content th {
            background-color: #f8fafc;
            font-weight: 700;
            color: #334155;
        }
        .memo-static-viewer .surat-a4-sheet__content table p {
            margin-bottom: 0 !important;
            line-height: 1.35 !important;
        }
        /* Paragraf & List rapi */
        .memo-static-viewer .surat-a4-sheet__content p {
            margin-bottom: 0.85rem;
            line-height: 1.6;
        }
        .memo-static-viewer .surat-a4-sheet__content ol,
        .memo-static-viewer .surat-a4-sheet__content ul {
            margin-bottom: 0.85rem;
            padding-left: 1.75rem;
        }
        .memo-static-viewer .surat-a4-sheet__content li {
            margin-bottom: 0.35rem;
            line-height: 1.6;
        }
        /* Mode Mobile / Handphone */
        @media (max-width: 768px) {
            .memo-static-viewer.surat-a4-sheet {
                padding: 0.25rem;
                background: transparent;
                border: none;
                overflow-x: hidden;
            }
            .memo-static-viewer .surat-a4-sheet__content {
                width: 100% !important;
                max-width: 100% !important;
                min-height: auto !important;
                padding: 1rem 0.75rem !important;
                box-shadow: 0 1px 3px rgba(0,0,0,0.08);
                border-radius: 0.5rem;
                font-size: 9.5pt;
                line-height: 1.5;
                overflow-x: hidden;
            }
            .memo-static-viewer .surat-a4-sheet__content table {
                min-width: 480px; /* Jamin tabel tidak remuk/tergencet saat kolom banyak */
                font-size: 8.5pt !important;
                margin: 0.5rem 0;
            }
            .memo-static-viewer .surat-a4-sheet__content th,
            .memo-static-viewer .surat-a4-sheet__content td {
                padding: 0.4rem 0.45rem !important;
                font-size: 8.5pt !important;
                line-height: 1.35 !important;
            }
            .memo-static-viewer .surat-a4-sheet__content table p {
                font-size: 8.5pt !important;
                line-height: 1.35 !important;
            }
        }
    </style>
    <div class="memo-static-viewer surat-a4-sheet">
        <div class="surat-a4-sheet__content">
            {!! $renderedIsiMemo !!}
        </div>
    </div>
@endif
