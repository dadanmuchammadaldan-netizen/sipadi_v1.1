<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\KopSurat;
use App\Services\KopSuratService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class KopSuratController extends Controller
{
    public function __construct(
        private KopSuratService $kopSuratService
    ) {}

    public function index(): View
    {
        $activeKop = $this->kopSuratService->resolveActiveKop();
        $history = $this->kopSuratService->history();

        return view('superadmin.kop-surat.index', [
            'activeKop' => $activeKop,
            'history' => $history,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'nama_template' => ['nullable', 'string', 'max:100'],
            'kop_header' => ['nullable', 'file', 'mimetypes:image/svg+xml,image/png,image/jpeg', 'mimes:svg,png,jpg,jpeg', 'max:5120'],
            'kop_footer' => ['nullable', 'file', 'mimetypes:image/svg+xml,image/png,image/jpeg', 'mimes:svg,png,jpg,jpeg', 'max:5120'],
        ], [
            'kop_header.file' => 'File header kop surat harus berupa file gambar.',
            'kop_footer.file' => 'File footer kop surat harus berupa file gambar.',
            'kop_header.mimetypes' => 'File header kop surat harus berformat SVG, PNG, atau JPG.',
            'kop_footer.mimetypes' => 'File footer kop surat harus berformat SVG, PNG, atau JPG.',
            'kop_header.mimes' => 'File header kop surat harus berformat SVG, PNG, atau JPG.',
            'kop_footer.mimes' => 'File footer kop surat harus berformat SVG, PNG, atau JPG.',
            'kop_header.max' => 'Ukuran file header kop surat maksimal 5 MB.',
            'kop_footer.max' => 'Ukuran file footer kop surat maksimal 5 MB.',
        ]);

        if (! $request->hasFile('kop_header') && ! $request->hasFile('kop_footer')) {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors([
                    'kop_header' => 'Pilih minimal salah satu file (Header atau Footer) untuk diperbarui.',
                ]);
        }

        $this->kopSuratService->uploadAndActivate(
            $request->file('kop_header'),
            $request->file('kop_footer'),
            (int) ($request->user()?->id_karyawan ?? 0),
            $request->input('nama_template')
        );

        return redirect()
            ->route('superadmin.kop-surat.index')
            ->with('success', 'Template kop surat baru berhasil disimpan dan diaktifkan.');
    }

    public function activate(Request $request, int $id): RedirectResponse
    {
        $kop = KopSurat::query()->findOrFail($id);

        $this->kopSuratService->activate(
            $kop,
            (int) ($request->user()?->id_karyawan ?? 0)
        );

        return redirect()
            ->route('superadmin.kop-surat.index')
            ->with('success', 'Kop surat berhasil diaktifkan.');
    }

    public function preview(Request $request, ?int $id = null): BinaryFileResponse
    {
        $kop = $id !== null ? KopSurat::query()->findOrFail($id) : null;
        $absolutePath = $this->kopSuratService->previewAbsolutePath($kop, (string) $request->query('part', 'header'));

        abort_unless($absolutePath !== null, 404);

        return response()->file($absolutePath);
    }
}
