@php
    use Illuminate\Support\Facades\Storage;
    use Illuminate\Support\Str;

    $default = asset($default ?? 'assets/img/default-avatar.png');
    $raw = trim((string) ($path ?? ''));
    $valid = $raw !== ''
        && strtolower($raw) !== 'null'
        && Str::startsWith($raw, ['foto_profil/', 'data-karyawan/foto-profil/'])
        && Storage::disk('public')->exists($raw);

    if ($valid) {
        $abs = public_path('storage/' . $raw);
        $ver = is_file($abs) && is_readable($abs) ? (filemtime($abs) ?: time()) : time();
        $url = asset('storage/' . $raw) . '?v=' . $ver;
    } else {
        $url = $default;
    }

    $attrs = $attributes->merge(['src' => $url, 'alt' => $alt ?? 'Foto Profil']);
@endphp
<img {{ $attrs }}>
