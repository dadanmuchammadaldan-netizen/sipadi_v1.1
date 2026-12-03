/*
 * Surat Keluar Isi Viewer.
 * Membaca HTML isi_surat existing lalu merender preview A4 dengan Paged.js.
 * Presentation layer only: tidak mengubah TinyMCE, workflow, database, atau PDF resmi.
 */

import { Previewer } from 'pagedjs';

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-suratkeluar-paged-viewer]').forEach((viewer) => {
        const source = viewer.querySelector('[data-paged-source]');
        const output = viewer.querySelector('[data-paged-output]');
        const scroll = viewer.querySelector('[data-paged-scroll]');
        const zoomOutBtn = viewer.querySelector('[data-paged-zoom-out]');
        const zoomInBtn = viewer.querySelector('[data-paged-zoom-in]');
        const zoomLabel = viewer.querySelector('[data-paged-zoom-label]');
        const prevPageBtn = viewer.querySelector('[data-paged-prev]');
        const nextPageBtn = viewer.querySelector('[data-paged-next]');
        const currentPageLabel = viewer.querySelector('[data-paged-current]');
        const totalPagesLabel = viewer.querySelector('[data-paged-total]');
        const fullscreenBtn = viewer.querySelector('[data-paged-fullscreen]');
        const printBtn = viewer.querySelector('[data-paged-print]');

        if (!source || !output || !scroll) {
            return;
        }

        let zoom = 1;
        let currentPage = 1;
        let totalPages = 1;
        let hasRendered = false;
        let isRenderingPaged = false;
        let fitScale = 1;
        const fitToWidth = viewer.hasAttribute('data-paged-fit-width');

        function pages() {
            return Array.from(output.querySelectorAll('.pagedjs_page'));
        }

        function markScheduleTables() {
            source.querySelectorAll('table').forEach((table) => {
                const headerRow = table.querySelector('thead > tr');
                const headers = headerRow
                    ? Array.from(headerRow.children).filter((cell) => /^(TH|TD)$/i.test(cell.tagName))
                    : [];
                const firstHeader = headers[0]?.textContent.trim().toLowerCase();

                if (headers.length === 5 && firstHeader === 'no.') {
                    table.classList.add('suratkeluar-schedule-table');
                }
            });
        }

        function normalizeBulletParagraphs() {
            source.querySelectorAll('p').forEach((paragraph) => {
                const nodes = Array.from(paragraph.childNodes);

                if (!nodes.some((node) => node.nodeType === Node.ELEMENT_NODE && node.tagName === 'BR')) {
                    return;
                }

                const segments = [];
                let currentSegment = [];

                nodes.forEach((node) => {
                    if (node.nodeType === Node.ELEMENT_NODE && node.tagName === 'BR') {
                        segments.push(currentSegment);
                        currentSegment = [];
                        return;
                    }

                    currentSegment.push(node);
                });
                segments.push(currentSegment);

                const segmentTexts = segments.map((segment) => segment
                    .map((node) => node.textContent || '')
                    .join('')
                    .trim());

                if (segmentTexts.length < 2 || !segmentTexts.every((text) => text.startsWith('•'))) {
                    return;
                }

                const list = document.createElement('ul');
                list.className = 'suratkeluar-preview-bullet-list';

                segments.forEach((segment) => {
                    const item = document.createElement('li');
                    let bulletRemoved = false;

                    segment.forEach((node) => {
                        if (!bulletRemoved && node.nodeType === Node.TEXT_NODE) {
                            node.nodeValue = node.nodeValue.replace(/^\s*•\s*/, '');
                            bulletRemoved = true;
                        }

                        item.appendChild(node);
                    });

                    list.appendChild(item);
                });

                paragraph.parentNode?.insertBefore(list, paragraph);
                paragraph.remove();
            });
        }

        function syncFitScale() {
            if (!fitToWidth) {
                fitScale = 1;
                return;
            }

            const page = output.querySelector('.pagedjs_page, .suratkeluar-fast-page');
            const scrollStyles = window.getComputedStyle(scroll);
            const horizontalPadding = parseFloat(scrollStyles.paddingLeft || '0')
                + parseFloat(scrollStyles.paddingRight || '0');
            const outputStyles = window.getComputedStyle(output);
            const horizontalMargin = parseFloat(outputStyles.marginLeft || '0')
                + parseFloat(outputStyles.marginRight || '0');
            const availableWidth = Math.max(
                1,
                scroll.clientWidth - horizontalPadding - horizontalMargin
            );
            const pageWidth = page?.offsetWidth || 0;

            fitScale = pageWidth > 0 ? Math.min(1, availableWidth / pageWidth) : 1;
        }

        function syncZoom() {
            syncFitScale();

            const visualScale = fitScale * zoom;
            output.style.transform = `scale(${visualScale})`;
            output.style.marginBottom = `${Math.max(0, (visualScale - 1) * 900)}px`;

            if (fitToWidth) {
                // Keep the mobile workspace clean at the default zoom;
                // horizontal scrolling is only needed after zooming in.
                scroll.style.overflowX = zoom > 1.01 ? 'auto' : 'hidden';
            }

            if (zoomLabel) {
                zoomLabel.textContent = `${Math.round(zoom * 100)}%`;
            }
        }

        function syncZoomAfterLayout() {
            window.requestAnimationFrame(() => {
                syncZoom();
                window.requestAnimationFrame(syncZoom);
            });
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
            const visualScale = fitScale * zoom;
            scroll.scrollTo({
                top: targetPage.offsetTop * visualScale - 24,
                behavior: 'smooth',
            });
        }

        function updateCurrentPageFromScroll() {
            const renderedPages = pages();

            if (renderedPages.length === 0) {
                return;
            }

            const visualScale = fitScale * zoom;
            const scrollTop = scroll.scrollTop / visualScale;
            let activePage = 1;

            renderedPages.forEach((page, index) => {
                if (page.offsetTop <= scrollTop + 120) {
                    activePage = index + 1;
                }
            });

            currentPage = activePage;
            syncPageLabels();
        }

        function renderFast(html) {
            output.innerHTML = `
                <div class="suratkeluar-fast-pages">
                    <div class="suratkeluar-fast-page">
                        <div class="suratkeluar-fast-content">${html}</div>
                    </div>
                </div>
            `;
            totalPages = 1;
            currentPage = 1;
            syncPageLabels();
            syncZoom();
            scroll.scrollTo({ top: 0 });
        }

        function renderEmpty() {
            output.innerHTML = `
                <div class="suratkeluar-paged-empty">
                    <div>
                        <i class="fas fa-file-alt mb-2" style="font-size: 2rem;" aria-hidden="true"></i>
                        <div>Isi surat belum tersedia.</div>
                    </div>
                </div>
            `;
            totalPages = 1;
            currentPage = 1;
            syncPageLabels();
            syncZoom();
        }

        function schedulePagedRender(html) {
            // Start pagination immediately so the viewer does not wait for
            // the browser idle period before showing the real A4 pages.
            window.requestAnimationFrame(() => renderPaged(html));
        }

        async function renderPaged(html) {
            if (isRenderingPaged) {
                return;
            }

            isRenderingPaged = true;
            const fallbackMarkup = output.innerHTML;

            try {
                // Paged.js needs an attached container to measure the A4 layout.
                output.replaceChildren();
                const previewer = new Previewer();
                await previewer.preview(html, [], output);

                if (pages().length === 0) {
                    output.innerHTML = fallbackMarkup;
                    return;
                }

                totalPages = pages().length;
                currentPage = 1;
                syncPageLabels();
                syncZoom();
                syncZoomAfterLayout();
                scroll.scrollTo({ top: 0 });
            } catch (error) {
                output.innerHTML = fallbackMarkup;
                totalPages = 1;
                currentPage = 1;
                syncPageLabels();
                syncZoom();
                console.error('Gagal merender Paged.js preview surat keluar', error);
            } finally {
                isRenderingPaged = false;
            }
        }

        function render() {
            if (hasRendered) {
                return;
            }

            hasRendered = true;
            markScheduleTables();
            normalizeBulletParagraphs();
            const sourceMarkup = source.innerHTML.trim();
            const sourceText = source.textContent.trim();
            const hasEncodedMarkup = /&lt;\s*(?:h[1-6]|p|ul|ol|li|table|div|br|strong|em|span)\b/i.test(sourceMarkup)
                && /<\s*(?:h[1-6]|p|ul|ol|li|table|div|br|strong|em|span)\b/i.test(sourceText);
            const html = hasEncodedMarkup ? sourceText : sourceMarkup;

            if (html === '') {
                renderEmpty();
                return;
            }

            renderFast(html);
            schedulePagedRender(html);
        }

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

            fullscreenBtn?.setAttribute('title', isFullscreen ? 'Keluar fullscreen' : 'Fullscreen isi surat');
            icon?.classList.toggle('fa-expand', !isFullscreen);
            icon?.classList.toggle('fa-compress', isFullscreen);
            syncZoom();
        });

        window.addEventListener('resize', () => {
            if (fitToWidth) {
                syncZoom();
            }
        });

        printBtn?.addEventListener('click', () => window.print());

        if (viewer.offsetParent !== null) {
            render();
        }

        document.querySelectorAll('a[data-toggle="tab"][href$="-isi"]').forEach((tabLink) => {
            tabLink.addEventListener('click', () => {
                window.setTimeout(render, 80);
            });
        });

        if (window.jQuery) {
            window.jQuery('a[data-toggle="tab"][href$="-isi"]').on('shown.bs.tab', () => {
                render();
            });
        }
    });
});
