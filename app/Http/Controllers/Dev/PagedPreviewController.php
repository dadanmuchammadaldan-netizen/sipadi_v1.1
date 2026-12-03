<?php

namespace App\Http\Controllers\Dev;

use App\Http\Controllers\Controller;
use App\Services\Dev\PagedPreviewService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class PagedPreviewController extends Controller
{
    public function __invoke(Request $request, PagedPreviewService $previewService): View
    {
        abort_unless(app()->environment('local') || config('app.debug'), 404);

        return view('dev.paged-preview', [
            'sampleHtml' => $request->old('html', $previewService->sampleTinyMceHtml()),
        ]);
    }
}
