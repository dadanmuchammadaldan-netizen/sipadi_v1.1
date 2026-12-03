<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator as IlluminateValidator;

final class SuratKeluarLampiranUpload
{
    public const MAX_FILE_KB = 30720;

    public const MAX_TOTAL_BYTES = 104857600;

    /**
     * @var array<int, string>
     */
    private const ALLOWED_EXTENSIONS = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'jpg', 'jpeg', 'png'];

    public static function multipleFileRules(string $field = 'lampiran_file'): array
    {
        return [
            $field => ['nullable', 'array'],
            $field . '.*' => ['file', 'mimes:' . implode(',', self::ALLOWED_EXTENSIONS), 'max:' . self::MAX_FILE_KB],
        ];
    }

    public static function singleFileRules(string $field = 'file_signed', bool $required = false): array
    {
        $rules = ['file', 'mimes:' . implode(',', self::ALLOWED_EXTENSIONS), 'max:' . self::MAX_FILE_KB];

        array_unshift($rules, $required ? 'required' : 'nullable');

        return [
            $field => $rules,
        ];
    }

    public static function messages(string $field = 'lampiran_file'): array
    {
        return [
            $field . '.*.mimes' => 'Format file lampiran harus PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, JPG, JPEG, atau PNG.',
            $field . '.*.max' => 'Ukuran setiap lampiran maksimal 30MB.',
            $field . '.mimes' => 'Format file lampiran harus PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, JPG, JPEG, atau PNG.',
            $field . '.max' => 'Ukuran setiap lampiran maksimal 30MB.',
        ];
    }

    public static function appendTotalSizeValidation(IlluminateValidator $validator, iterable $files, string $field = 'lampiran_file'): void
    {
        $validator->after(function (IlluminateValidator $validator) use ($files, $field): void {
            if (self::calculateTotalBytes($files) > self::MAX_TOTAL_BYTES) {
                $validator->errors()->add($field, self::totalSizeExceededMessage());
            }
        });
    }

    public static function assertTotalSizeWithinLimit(iterable $files, string $field = 'lampiran_file'): void
    {
        if (self::calculateTotalBytes($files) > self::MAX_TOTAL_BYTES) {
            throw ValidationException::withMessages([
                $field => self::totalSizeExceededMessage(),
            ]);
        }
    }

    public static function calculateTotalBytes(iterable $files): int
    {
        $total = 0;

        foreach ($files as $file) {
            if ($file && method_exists($file, 'isValid') && $file->isValid()) {
                $total += (int) $file->getSize();
            }
        }

        return $total;
    }

    public static function acceptAttribute(): string
    {
        return '.' . implode(',.', self::ALLOWED_EXTENSIONS);
    }

    public static function allowedFormatsText(): string
    {
        return 'PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, JPG, JPEG, PNG';
    }

    public static function maxPerFileText(): string
    {
        return '30MB';
    }

    public static function totalMaxText(): string
    {
        return '100MB per submit';
    }

    public static function totalSizeExceededMessage(): string
    {
        return 'Total ukuran seluruh lampiran maksimal 100MB per submit.';
    }

}
