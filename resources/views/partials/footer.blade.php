@php
    $footerData = app(\App\Services\SystemVersionService::class)->getFooterData();
@endphp
<footer class="main-footer sipadi-footer">
    <div class="sipadi-footer__left">
        <strong>&copy; {{ date('Y') }} PT. Sang Hyang Seri</strong>
    </div>
    <div class="sipadi-footer__right d-none d-sm-inline">
        {{ $footerData['full_footer_text'] }}
    </div>
</footer>
