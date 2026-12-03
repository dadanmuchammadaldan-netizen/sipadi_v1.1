$base = Join-Path (Get-Location) 'docs/business/docxbuild'
New-Item -ItemType Directory -Force "$base/_rels", "$base/word", "$base/word/_rels" | Out-Null
Set-Content -Encoding utf8 "$base/[Content_Types].xml" '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>'
Set-Content -Encoding utf8 "$base/_rels/.rels" '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>'
Set-Content -Encoding utf8 "$base/word/_rels/document.xml.rels" '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships" />'
$lines = Get-Content 'docs/business/Pondasi_Alur_Tembusan_Surat_Keluar_SIPADI.md'
$paras = foreach ($line in $lines) { if ($line -eq '') { continue }; $style = ''; $txt = $line; if ($line.StartsWith('# ')) { $style = '<w:pPr><w:jc w:val="center"/></w:pPr>'; $txt = $line.Substring(2) } elseif ($line.StartsWith('## ')) { $txt = $line.Substring(3); $style = '<w:pPr><w:spacing w:before="240"/></w:pPr>' }; $e = [System.Security.SecurityElement]::Escape($txt); "<w:p>$style<w:r><w:t xml:space=\"preserve\">$e</w:t></w:r></w:p>" }
$xml = '<?xml version="1.0"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>' + ($paras -join '') + '<w:sectPr/></w:body></w:document>'
Set-Content -Encoding utf8 "$base/word/document.xml" $xml
Compress-Archive -Path "$base/*" -DestinationPath 'docs/business/Pondasi_Alur_Tembusan_Surat_Keluar_SIPADI.zip' -Force
Move-Item 'docs/business/Pondasi_Alur_Tembusan_Surat_Keluar_SIPADI.zip' 'docs/business/Pondasi_Alur_Tembusan_Surat_Keluar_SIPADI.docx' -Force
Remove-Item -Recurse -Force $base
