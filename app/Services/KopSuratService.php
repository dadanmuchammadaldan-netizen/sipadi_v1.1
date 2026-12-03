<?php

namespace App\Services;

use App\Models\KopSurat;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class KopSuratService
{
    public const DEFAULT_PUBLIC_RELATIVE_PATH = 'kopsurat/KOP_SURAT_SHS.svg';

    private const DEFAULT_PUBLIC_RELATIVE_PATHS = [
        self::DEFAULT_PUBLIC_RELATIVE_PATH,
        'kopsurat/KOP_SURAT_SHS (1).svg',
        'kopsurat/KOP_SURAT.png',
        'kopsurat/KOP_Surat.png',
    ];

    private const UPLOAD_PUBLIC_DIRECTORY = 'kopsurat/templates';

    public const DEFAULT_CONTENT_PADDING_CSS = '59px 70px 92px 70px';

    public const LEGACY_SINGLE_CONTENT_PADDING_CSS = '140px 70px 118px 70px';

    /**
     * @return array{
     *     id:int|null,
     *     label:string,
     *     layout:string,
     *     header_relative_path:string,
     *     header_absolute_path:string,
     *     footer_relative_path:string,
     *     footer_absolute_path:string,
     *     relative_path:string,
     *     absolute_path:string,
     *     exists:bool,
     *     is_default:bool,
     *     activated_at:\Carbon\CarbonInterface|null,
     *     content_padding_css:string
     * }
     */
    public function resolveActiveKop(): array
    {
        return $this->resolveKopForDate(null);
    }

    /**
     * Resolve kop template sesuai tanggal naskah (date-aware),
     * sehingga dokumen lama tetap menggunakan kop eranya sendiri.
     *
     * @return array{
     *     id:int|null,
     *     label:string,
     *     header_relative_path:string,
     *     header_absolute_path:string,
     *     footer_relative_path:string,
     *     footer_absolute_path:string,
     *     relative_path:string,
     *     absolute_path:string,
     *     exists:bool,
     *     is_default:bool,
     *     activated_at:\Carbon\CarbonInterface|null,
     *     content_padding_css:string
     * }
     */
    public function resolveKopForDate(mixed $date = null): array
    {
        $default = $this->defaultKopPayload();

        if (! Schema::hasTable('tb_kop_surat_template')) {
            return $default;
        }

        $carbonDate = null;
        if ($date instanceof CarbonInterface) {
            $carbonDate = $date;
        } elseif ($date instanceof \DateTimeInterface) {
            $carbonDate = Carbon::instance($date);
        } elseif (is_string($date) && trim($date) !== '') {
            try {
                $carbonDate = Carbon::parse(trim($date));
            } catch (\Throwable) {
                $carbonDate = null;
            }
        }

        if ($carbonDate === null) {
            $kop = KopSurat::query()
                ->where('status_aktif', true)
                ->orderByRaw('COALESCE(activated_at, created_at) DESC')
                ->orderByDesc('id')
                ->first();
        } else {
            $kop = KopSurat::query()
                ->whereRaw('COALESCE(activated_at, created_at) <= ?', [$carbonDate->endOfDay()])
                ->orderByRaw('COALESCE(activated_at, created_at) DESC')
                ->orderByDesc('id')
                ->first();

            // Jika naskah dibuat sebelum ada template aktif di tabel, fallback ke template pertama atau default
            if (! $kop instanceof KopSurat) {
                $kop = KopSurat::query()
                    ->orderByRaw('COALESCE(activated_at, created_at) ASC')
                    ->orderBy('id', 'asc')
                    ->first();
            }
        }

        if (! $kop instanceof KopSurat) {
            return $default;
        }

        $headerAbsolutePath = $this->resolveStoredKopAbsolutePath((string) $kop->header_path);
        $footerAbsolutePath = $this->resolveStoredKopAbsolutePath((string) $kop->footer_path);

        if (! is_file($headerAbsolutePath) || ! is_file($footerAbsolutePath)) {
            return $default;
        }

        $label = trim((string) $kop->nama_template) !== ''
            ? (string) $kop->nama_template
            : (string) $kop->header_original_name;

        $isSingleLayout = ((string) $kop->header_path === (string) $kop->footer_path)
            || ($headerAbsolutePath === $footerAbsolutePath);
        $layout = $isSingleLayout ? 'single' : 'split';
        $contentPaddingCss = $isSingleLayout
            ? self::LEGACY_SINGLE_CONTENT_PADDING_CSS
            : self::DEFAULT_CONTENT_PADDING_CSS;

        $modernFooterPath = $this->resolveModernFooterAbsolutePath();

        if ($isSingleLayout) {
            $sanitizedHeaderPath = $this->sanitizeForPdf($headerAbsolutePath, true);
        } else {
            $sanitizedHeaderPath = $this->sanitizeForPdf($headerAbsolutePath, false);
        }

        $latestId = null;
        if (Schema::hasTable('tb_kop_surat_template')) {
            $latestId = KopSurat::max('id');
        }
        $isLatestKop = ($latestId !== null && (int) $kop->id === (int) $latestId);

        // Adopsi footer baru untuk template lama agar posisi dan ukuran selalu seragam dan rapi
        if (! $isLatestKop && $modernFooterPath !== null) {
            $sanitizedFooterPath = $this->sanitizeForPdf($modernFooterPath);
            $footerRelative = 'kopsurat/templates/footer/'.basename($modernFooterPath);
        } else {
            $sanitizedFooterPath = $this->sanitizeForPdf($footerAbsolutePath, false);
            $footerRelative = (string) $kop->footer_path;
        }

        return [
            'id' => (int) $kop->id,
            'label' => $label,
            'layout' => $layout,
            'header_relative_path' => (string) $kop->header_path,
            'header_absolute_path' => $sanitizedHeaderPath,
            'footer_relative_path' => $footerRelative,
            'footer_absolute_path' => $sanitizedFooterPath,
            'relative_path' => (string) $kop->header_path,
            'absolute_path' => $sanitizedHeaderPath,
            'exists' => true,
            'is_default' => false,
            'activated_at' => $kop->activated_at,
            'content_padding_css' => $contentPaddingCss,
        ];
    }

    /**
     * @return \Illuminate\Support\Collection<int, KopSurat>
     */
    public function history(): Collection
    {
        if (! Schema::hasTable('tb_kop_surat_template')) {
            return collect();
        }

        return KopSurat::query()
            ->with(['uploader.jabatan', 'activator.jabatan'])
            ->orderByDesc('status_aktif')
            ->orderByDesc('activated_at')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
    }

    public function uploadAndActivate(?UploadedFile $headerFile, ?UploadedFile $footerFile, ?int $userId = null, ?string $templateName = null): KopSurat
    {
        if (! $headerFile instanceof UploadedFile && ! $footerFile instanceof UploadedFile) {
            throw new RuntimeException('Minimal salah satu file (Header atau Footer) harus diunggah.');
        }

        $directory = self::UPLOAD_PUBLIC_DIRECTORY;

        if (! Storage::disk('public')->exists($directory) && ! Storage::disk('public')->makeDirectory($directory)) {
            throw new RuntimeException('Direktori upload kop surat tidak dapat dibuat.');
        }

        $activeKop = KopSurat::query()
            ->where('status_aktif', true)
            ->orderByDesc('activated_at')
            ->orderByDesc('id')
            ->first();

        $default = $this->defaultKopPayload();

        if ($headerFile instanceof UploadedFile) {
            $header = $this->storeTemplatePart($headerFile, 'header');
            $headerOriginalName = $header['original_name'];
            $headerPath = $header['relative_path'];
        } else {
            $headerOriginalName = $activeKop instanceof KopSurat
                ? (string) $activeKop->header_original_name
                : basename((string) ($default['header_relative_path'] ?? 'header.svg'));
            $headerPath = $activeKop instanceof KopSurat
                ? (string) $activeKop->header_path
                : (string) ($default['header_relative_path'] ?? self::DEFAULT_PUBLIC_RELATIVE_PATH);
        }

        if ($footerFile instanceof UploadedFile) {
            $footer = $this->storeTemplatePart($footerFile, 'footer');
            $footerOriginalName = $footer['original_name'];
            $footerPath = $footer['relative_path'];
        } else {
            $footerOriginalName = $activeKop instanceof KopSurat
                ? (string) $activeKop->footer_original_name
                : basename((string) ($default['footer_relative_path'] ?? 'footer.svg'));
            $footerPath = $activeKop instanceof KopSurat
                ? (string) $activeKop->footer_path
                : (string) ($default['footer_relative_path'] ?? self::DEFAULT_PUBLIC_RELATIVE_PATH);
        }

        $resolvedTemplateName = trim((string) $templateName);
        if ($resolvedTemplateName === '') {
            if ($headerFile instanceof UploadedFile && ! ($footerFile instanceof UploadedFile)) {
                $resolvedTemplateName = 'Template Kop Surat (Pembaruan Header)';
            } elseif (! ($headerFile instanceof UploadedFile) && $footerFile instanceof UploadedFile) {
                $resolvedTemplateName = 'Template Kop Surat (Pembaruan Footer)';
            } else {
                $resolvedTemplateName = 'Template Kop Surat';
            }
        }

        return DB::transaction(function () use ($headerOriginalName, $headerPath, $footerOriginalName, $footerPath, $userId, $resolvedTemplateName): KopSurat {
            KopSurat::query()->where('status_aktif', true)->update([
                'status_aktif' => false,
                'updated_at' => now(),
            ]);

            return KopSurat::query()->create([
                'nama_template' => $resolvedTemplateName,
                'header_original_name' => $headerOriginalName,
                'header_path' => $headerPath,
                'footer_original_name' => $footerOriginalName,
                'footer_path' => $footerPath,
                'status_aktif' => true,
                'activated_at' => now(),
                'uploaded_by' => $userId,
                'activated_by' => $userId,
            ]);
        });
    }

    public function activate(KopSurat $kop, ?int $userId = null): KopSurat
    {
        $headerAbsolutePath = $this->resolveStoredKopAbsolutePath((string) $kop->header_path);
        $footerAbsolutePath = $this->resolveStoredKopAbsolutePath((string) $kop->footer_path);

        if (! is_file($headerAbsolutePath) || ! is_file($footerAbsolutePath)) {
            throw new RuntimeException('File kop surat yang dipilih tidak ditemukan.');
        }

        return DB::transaction(function () use ($kop, $userId): KopSurat {
            KopSurat::query()->where('status_aktif', true)->update([
                'status_aktif' => false,
                'updated_at' => now(),
            ]);

            $kop->forceFill([
                'status_aktif' => true,
                'activated_at' => now(),
                'activated_by' => $userId,
            ])->save();

            return $kop->refresh();
        });
    }

    public function previewAbsolutePath(?KopSurat $kop = null, string $part = 'header'): ?string
    {
        if ($kop instanceof KopSurat) {
            $field = $part === 'footer' ? 'footer_path' : 'header_path';
            $absolutePath = $this->resolveStoredKopAbsolutePath((string) $kop->{$field});

            return is_file($absolutePath) ? $absolutePath : null;
        }

        $default = $this->defaultKopPayload();

        return $default['exists'] ? $default['absolute_path'] : null;
    }

    public function hasNewerActiveKopThan(?CarbonInterface $timestamp): bool
    {
        if ($timestamp === null) {
            return false;
        }

        $activeKop = $this->resolveActiveKop();
        $activatedAt = $activeKop['activated_at'] ?? null;

        return $activatedAt instanceof CarbonInterface && $activatedAt->gt($timestamp);
    }

    /**
     * @return array{original_name:string, filename:string, relative_path:string, mime_type:string, file_size:int}
     */
    private function storeTemplatePart(UploadedFile $file, string $part): array
    {
        $directory = self::UPLOAD_PUBLIC_DIRECTORY.'/'.$part;
        $originalName = (string) $file->getClientOriginalName();
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'png');
        $mimeType = $this->resolveUploadedKopMimeType($file, $extension);
        $filename = now()->format('YmdHis').'-'.$part.'-'.Str::uuid()->toString().'.'.$extension;

        if (! Storage::disk('public')->exists($directory) && ! Storage::disk('public')->makeDirectory($directory)) {
            throw new RuntimeException('Direktori upload kop surat tidak dapat dibuat.');
        }

        if ($extension === 'svg') {
            $svgContent = $this->sanitizeSvgUpload($file);
            $storedPath = $directory.'/'.$filename;

            if ($svgContent === false || $svgContent === null || trim($svgContent) === '') {
                throw new RuntimeException('SVG kosong setelah proses sanitasi.');
            }

            if (! Storage::disk('public')->put($storedPath, $svgContent)) {
                throw new RuntimeException('Storage::put() gagal menyimpan SVG.');
            }

            $fileSize = strlen($svgContent);
        } else {
            $storedPath = Storage::disk('public')->putFileAs($directory, $file, $filename);

            if (! $storedPath) {
                throw new RuntimeException('File kop surat gagal disimpan.');
            }

            $fileSize = (int) $file->getSize();
        }

        return [
            'original_name' => $originalName,
            'filename' => $filename,
            'relative_path' => str_replace('\\', '/', $storedPath),
            'mime_type' => $mimeType,
            'file_size' => $fileSize,
        ];
    }

    private function resolveUploadedKopMimeType(UploadedFile $file, string $extension): string
    {
        $clientMimeType = strtolower(trim((string) $file->getClientMimeType()));
        $guessedMimeType = strtolower(trim((string) $file->getMimeType()));

        if ($extension === 'svg' || in_array('image/svg+xml', [$clientMimeType, $guessedMimeType], true)) {
            return 'image/svg+xml';
        }

        if (in_array('image/png', [$clientMimeType, $guessedMimeType], true)) {
            return 'image/png';
        }

        if (in_array('image/jpeg', [$clientMimeType, $guessedMimeType], true)) {
            return 'image/jpeg';
        }

        return $clientMimeType !== '' ? $clientMimeType : $guessedMimeType;
    }

    private function isSvgUpload(UploadedFile $file, string $extension, ?string $mimeType = null): bool
    {
        $mimeTypes = array_filter([
            strtolower(trim((string) $mimeType)),
            strtolower(trim((string) $file->getClientMimeType())),
            strtolower(trim((string) $file->getMimeType())),
        ]);

        return $extension === 'svg' || in_array('image/svg+xml', $mimeTypes, true);
    }

    private function sanitizeSvgUpload(UploadedFile $uploadedFile): string
    {
        $realPath = $uploadedFile->getRealPath();

        if (! is_string($realPath) || $realPath === '' || ! is_file($realPath)) {
            throw new RuntimeException('Gagal membaca file SVG.');
        }

        $svgContent = file_get_contents($uploadedFile->getRealPath());

        if ($svgContent === false) {
            throw new RuntimeException('Gagal membaca file SVG.');
        }

        $sanitized = preg_replace([
            '/<script\b[^>]*(?:\/>|>.*?<\/script\s*>)/is',
            '/<(?:[a-zA-Z0-9_-]+:)?foreignObject\b[^>]*(?:\/>|>.*?<\/(?:[a-zA-Z0-9_-]+:)?foreignObject\s*>)/is',
            '/\s+on[a-zA-Z0-9_-]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i',
            '/javascript\s*:/i',
        ], [
            '',
            '',
            '',
            '',
        ], $svgContent);

        $svgContent = $sanitized;

        if (
            $svgContent === false ||
            $svgContent === null ||
            trim($svgContent) === ''
        ) {
            throw new RuntimeException('SVG kosong setelah proses sanitasi.');
        }

        return $svgContent;
    }

    /**
     * @return array{
     *     id:int|null,
     *     label:string,
     *     layout:string,
     *     header_relative_path:string,
     *     header_absolute_path:string,
     *     footer_relative_path:string,
     *     footer_absolute_path:string,
     *     relative_path:string,
     *     absolute_path:string,
     *     exists:bool,
     *     is_default:bool,
     *     activated_at:\Carbon\CarbonInterface|null,
     *     content_padding_css:string
     * }
     */
    private function defaultKopPayload(): array
    {
        $relativePath = $this->resolveDefaultKopRelativePath();
        $absolutePath = public_path($relativePath);
        $sanitizedPath = $this->sanitizeForPdf($absolutePath, true);
        $modernFooterPath = $this->resolveModernFooterAbsolutePath();
        $sanitizedFooterPath = $modernFooterPath !== null ? $this->sanitizeForPdf($modernFooterPath) : $sanitizedPath;
        $footerRelative = $modernFooterPath !== null ? 'kopsurat/templates/footer/'.basename($modernFooterPath) : $relativePath;

        return [
            'id' => null,
            'label' => basename($relativePath).' (default)',
            'layout' => 'single',
            'header_relative_path' => $relativePath,
            'header_absolute_path' => $sanitizedPath,
            'footer_relative_path' => $footerRelative,
            'footer_absolute_path' => $sanitizedFooterPath,
            'relative_path' => $relativePath,
            'absolute_path' => $sanitizedPath,
            'exists' => is_file($absolutePath),
            'is_default' => true,
            'activated_at' => null,
            'content_padding_css' => self::LEGACY_SINGLE_CONTENT_PADDING_CSS,
        ];
    }

    private function resolveDefaultKopRelativePath(): string
    {
        foreach (self::DEFAULT_PUBLIC_RELATIVE_PATHS as $relativePath) {
            if (is_file(public_path($relativePath))) {
                return $relativePath;
            }
        }

        return self::DEFAULT_PUBLIC_RELATIVE_PATH;
    }

    private function resolveStoredKopAbsolutePath(string $relativePath): string
    {
        $relativePath = trim(str_replace('\\', '/', $relativePath), '/');

        if ($relativePath === '') {
            return public_path('/');
        }

        $publicAbsolutePath = public_path($relativePath);

        if (is_file($publicAbsolutePath)) {
            return $publicAbsolutePath;
        }

        $storageAbsolutePath = storage_path('app/public/'.$relativePath);

        if (is_file($storageAbsolutePath)) {
            return $storageAbsolutePath;
        }

        return $publicAbsolutePath;
    }

    private function resolveModernFooterAbsolutePath(): ?string
    {
        if (Schema::hasTable('tb_kop_surat_template')) {
            $splitTemplate = KopSurat::query()
                ->whereNotNull('footer_path')
                ->whereRaw('header_path != footer_path')
                ->orderByDesc('id')
                ->first();

            if ($splitTemplate && filled($splitTemplate->footer_path)) {
                $path = $this->resolveStoredKopAbsolutePath((string) $splitTemplate->footer_path);
                if (is_file($path)) {
                    return $path;
                }
            }
        }

        $fallbackCandidates = [
            storage_path('app/public/kopsurat/templates/footer/20261013180609-footer-7aa136ed-40f0-43aa-9415-b3b8861e25ec.png'),
            public_path('kopsurat/templates/footer/20261013180609-footer-7aa136ed-40f0-43aa-9415-b3b8861e25ec.png'),
        ];

        foreach ($fallbackCandidates as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    public function sanitizeForPdf(string $absolutePath, bool $stripFooter = false): string
    {
        if (! is_file($absolutePath)) {
            return $absolutePath;
        }

        $extension = strtolower(pathinfo($absolutePath, PATHINFO_EXTENSION));

        if (! in_array($extension, ['png', 'svg'], true)) {
            return $absolutePath;
        }

        $cacheDir = storage_path('app/kop-cache');
        if (! is_dir($cacheDir)) {
            @mkdir($cacheDir, 0755, true);
        }

        $hash = md5_file($absolutePath).'-'.filemtime($absolutePath).($stripFooter ? '-nofooter' : '');

        if ($extension === 'png') {
            $cachePath = $cacheDir.'/'.$hash.'.png';
            if (is_file($cachePath)) {
                return $cachePath;
            }

            if (function_exists('imagecreatefrompng')) {
                $src = @imagecreatefrompng($absolutePath);
                if ($src !== false) {
                    $width = imagesx($src);
                    $height = imagesy($src);
                    $bg = imagecreatetruecolor($width, $height);
                    $white = imagecolorallocate($bg, 255, 255, 255);
                    imagefilledrectangle($bg, 0, 0, $width, $height, $white);
                    imagecopy($bg, $src, 0, 0, 0, 0, $width, $height);
                    imagepng($bg, $cachePath);
                    imagedestroy($src);
                    imagedestroy($bg);

                    return $cachePath;
                }
            }

            return $absolutePath;
        }

        $cachePath = $cacheDir.'/'.$hash.'.svg';
        if (is_file($cachePath)) {
            return $cachePath;
        }

        $content = @file_get_contents($absolutePath);
        if ($content === false) {
            return $absolutePath;
        }

        $hasProblematicFeatures = (bool) preg_match('/<(?:mask|filter)\b/i', $content) || $stripFooter;

        if (! $hasProblematicFeatures) {
            return $absolutePath;
        }

        $cleaned = preg_replace('/<g[^>]+mask="url\(#4e349a1144\)"[^>]*>.*?<\/g>\s*<\/g>/s', '', $content);
        $cleaned = preg_replace_callback('/(<image\b[^>]+xlink:href="data:image\/png;base64,)([^"]+)(")/i', function ($matches) {
            $raw = base64_decode($matches[2]);
            if (! $raw || ! function_exists('imagecreatefromstring')) {
                return $matches[0];
            }
            $im = @imagecreatefromstring($raw);
            if (! $im) {
                return $matches[0];
            }
            $w = imagesx($im);
            $h = imagesy($im);
            $corner = imagecolorsforindex($im, imagecolorat($im, 0, 0));
            if ($corner['red'] === 0 && $corner['green'] === 0 && $corner['blue'] === 0 && $corner['alpha'] === 0) {
                $trans = imagecreatetruecolor($w, $h);
                imagealphablending($trans, false);
                imagesavealpha($trans, true);
                for ($y = 0; $y < $h; $y++) {
                    for ($x = 0; $x < $w; $x++) {
                        $rgb = imagecolorsforindex($im, imagecolorat($im, $x, $y));
                        if ($rgb['red'] === 0 && $rgb['green'] === 0 && $rgb['blue'] === 0) {
                            $c = imagecolorallocatealpha($trans, 0, 0, 0, 127);
                        } else {
                            $c = imagecolorallocatealpha($trans, $rgb['red'], $rgb['green'], $rgb['blue'], 0);
                        }
                        imagesetpixel($trans, $x, $y, $c);
                    }
                }
                ob_start();
                imagepng($trans);
                $cleanedPng = ob_get_clean();
                imagedestroy($im);
                imagedestroy($trans);

                return $matches[1].base64_encode($cleanedPng).$matches[3];
            }
            imagedestroy($im);

            return $matches[0];
        }, $cleaned);

        if ($stripFooter) {
            // Potong bersih seluruh blok footer SVG yang dimulai dari group footer (ty > 700)
            $footerPos = strpos($cleaned, '<g transform="matrix(1, 0, 0, 1, 23, 786)">');
            if ($footerPos === false && preg_match('/<g\b[^>]*transform="matrix\([^,]+,\s*[^,]+,\s*[^,]+,\s*[^,]+,\s*[^,]+,\s*(?:[789]\d{2}(?:\.\d+)?)\s*\)"[^>]*>/', $cleaned, $matchPos, PREG_OFFSET_CAPTURE)) {
                $footerPos = $matchPos[0][1];
            }

            if ($footerPos !== false) {
                $cleaned = substr($cleaned, 0, $footerPos).'</g></g></g></svg>';
            }

            // Hapus path yang tersisa di area bawah (y > 700) jika ada
            $cleaned = preg_replace_callback('/<path\b[^>]+d="([^"]+)"[^>]*>/i', function ($m) {
                if (preg_match('/[ML]\s*[0-9\.]+\s+([0-9\.]+)/', $m[1], $coords)) {
                    if ((float) $coords[1] > 700) {
                        return '';
                    }
                }

                return $m[0];
            }, $cleaned);

            // Crop root <svg> viewBox to header-only (top 125pt of the original 842pt)
            $cleaned = preg_replace_callback('/(<svg\b[^>]*)\bviewBox="[^"]*"/', function ($m) {
                return $m[1].'viewBox="0 0 595.5 125"';
            }, $cleaned, 1);
            $cleaned = preg_replace_callback('/(<svg\b[^>]*)\bheight="[^"]*"/', function ($m) {
                return $m[1].'height="125"';
            }, $cleaned, 1);
        }

        $cleaned = preg_replace('/<mask\b[^>]*>.*?<\/mask>/is', '', $cleaned);
        $cleaned = preg_replace('/<filter\b[^>]*>.*?<\/filter>/is', '', $cleaned);
        $cleaned = preg_replace('/\s+mask="url\(#[^"]+\)"/i', '', $cleaned);
        $cleaned = preg_replace('/\s+filter="url\(#[^"]+\)"/i', '', $cleaned);

        if ($cleaned !== null && trim($cleaned) !== '') {
            @file_put_contents($cachePath, $cleaned);

            return $cachePath;
        }

        return $absolutePath;
    }
}
