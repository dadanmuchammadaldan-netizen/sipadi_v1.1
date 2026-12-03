/*
 * PoC Paged.js Preview SIPADI.
 * Membaca HTML yang diasumsikan berasal dari TinyMCE lalu merendernya sebagai halaman A4.
 * File ini isolated untuk /dev/paged-preview dan tidak mengubah proses TinyMCE/PDF/workflow.
 */

import { Previewer } from 'pagedjs';

document.addEventListener('DOMContentLoaded', () => {
    const htmlInput = document.getElementById('pagedPocHtmlInput');
    const renderBtn = document.getElementById('pagedPocRenderBtn');
    const source = document.getElementById('pagedPocSource');
    const output = document.getElementById('pagedPocPreviewOutput');
    const scroll = document.getElementById('pagedPocPreviewScroll');
    const viewer = document.getElementById('pagedPocViewer');
    const zoomOutBtn = document.getElementById('pagedPocZoomOut');
    const zoomInBtn = document.getElementById('pagedPocZoomIn');
    const zoomLabel = document.getElementById('pagedPocZoomLabel');
    const prevPageBtn = document.getElementById('pagedPocPrevPage');
    const nextPageBtn = document.getElementById('pagedPocNextPage');
    const currentPageLabel = document.getElementById('pagedPocCurrentPage');
    const totalPagesLabel = document.getElementById('pagedPocTotalPages');
    const printBtn = document.getElementById('pagedPocPrint');
    const fullscreenBtn = document.getElementById('pagedPocFullscreen');

    if (!htmlInput || !source || !output || !scroll || !viewer) {
        return;
    }

    let zoom = 1;
    let currentPage = 1;
    let totalPages = 1;
    let isRendering = false;

    function pages() {
        return Array.from(output.querySelectorAll('.pagedjs_page'));
    }

    function syncZoom() {
        output.style.transform = `scale(${zoom})`;
        output.style.marginBottom = `${Math.max(0, (zoom - 1) * 900)}px`;

        if (zoomLabel) {
            zoomLabel.textContent = `${Math.round(zoom * 100)}%`;
        }
    }

    function syncPageLabels() {
        if (currentPageLabel) {
            currentPageLabel.textContent = String(currentPage);
        }

        if (totalPagesLabel) {
            totalPagesLabel.textContent = String(totalPages);
        }

        if (prevPageBtn) {
            prevPageBtn.disabled = currentPage <= 1;
        }

        if (nextPageBtn) {
            nextPageBtn.disabled = currentPage >= totalPages;
        }
    }

    function goToPage(pageNumber) {
        const normalizedPage = Math.max(1, Math.min(totalPages, pageNumber));
        const targetPage = pages()[normalizedPage - 1];

        if (!targetPage) {
            return;
        }

        currentPage = normalizedPage;
        syncPageLabels();
        scroll.scrollTo({
            top: targetPage.offsetTop * zoom - 24,
            behavior: 'smooth',
        });
    }

    function updateCurrentPageFromScroll() {
        const renderedPages = pages();

        if (renderedPages.length === 0) {
            return;
        }

        const scrollTop = scroll.scrollTop / zoom;
        let activePage = 1;

        renderedPages.forEach((page, index) => {
            if (page.offsetTop <= scrollTop + 120) {
                activePage = index + 1;
            }
        });

        currentPage = activePage;
        syncPageLabels();
    }

    async function renderPreview() {
        if (isRendering) {
            return;
        }

        isRendering = true;
        source.innerHTML = htmlInput.value || '';
        output.innerHTML = '';

        try {
            const previewer = new Previewer();
            await previewer.preview(source.innerHTML, [], output);

            totalPages = Math.max(1, pages().length);
            currentPage = 1;
            syncPageLabels();
            syncZoom();
            scroll.scrollTo({ top: 0 });
        } finally {
            isRendering = false;
        }
    }

    renderBtn?.addEventListener('click', renderPreview);

    zoomOutBtn?.addEventListener('click', () => {
        zoom = Math.max(0.5, Number((zoom - 0.1).toFixed(2)));
        syncZoom();
    });

    zoomInBtn?.addEventListener('click', () => {
        zoom = Math.min(1.6, Number((zoom + 0.1).toFixed(2)));
        syncZoom();
    });

    prevPageBtn?.addEventListener('click', () => goToPage(currentPage - 1));
    nextPageBtn?.addEventListener('click', () => goToPage(currentPage + 1));
    scroll.addEventListener('scroll', updateCurrentPageFromScroll, { passive: true });
    printBtn?.addEventListener('click', () => window.print());

    fullscreenBtn?.addEventListener('click', () => {
        if (document.fullscreenElement === viewer) {
            document.exitFullscreen?.();
            return;
        }

        viewer.requestFullscreen?.();
    });

    document.addEventListener('fullscreenchange', () => {
        const icon = fullscreenBtn?.querySelector('i');
        const isFullscreen = document.fullscreenElement === viewer;

        fullscreenBtn?.setAttribute('title', isFullscreen ? 'Keluar fullscreen' : 'Fullscreen');
        icon?.classList.toggle('fa-expand', !isFullscreen);
        icon?.classList.toggle('fa-compress', isFullscreen);
    });

    renderPreview();
});
