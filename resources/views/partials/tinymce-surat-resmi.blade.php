@php
    $tinymceSelector = $tinymceSelector ?? '#editor_new1';
    $tinymceDisableDefaultTypography = (bool) ($tinymceDisableDefaultTypography ?? false);
    $tinymcePreserveSuratSpacing = (bool) ($tinymcePreserveSuratSpacing ?? false);
    $tinymceFontFamily = $tinymceDisableDefaultTypography ? null : ($tinymceFontFamily ?? 'Times New Roman');
    $tinymceFontSize = $tinymceDisableDefaultTypography ? null : ($tinymceFontSize ?? '14pt');
    $tinymceLineHeight = $tinymceLineHeight ?? '1.8';
    $tinymceContentStyleExtra = trim($tinymceContentStyleExtra ?? '');
    $tinymceToolbarSticky = (bool) ($tinymceToolbarSticky ?? false);
    $tinymceToolbarStickyOffset = max(0, (int) ($tinymceToolbarStickyOffset ?? 0));
    $tinymcePaperSideGap = max(0, (int) ($tinymcePaperSideGap ?? 32));
    $tinymcePaperMode = (bool) ($tinymcePaperMode ?? false);
    $tinymceHeight = max(320, (int) ($tinymceHeight ?? 720));
    $tinymceMinHeight = max(320, (int) ($tinymceMinHeight ?? $tinymceHeight));
    $tinymcePlugins = 'advlist autolink lists table charmap preview anchor searchreplace visualblocks code fullscreen insertdatetime help wordcount';
    if ($tinymcePaperMode) {
        $tinymcePlugins .= ' autoresize';
    }
    if ($tinymcePreserveSuratSpacing) {
        $tinymcePlugins .= ' nonbreaking';
    }
    $tinymceExtendedValidElements = 'ol[type|start|style|class],ul[type|style|class],li[style|class],table[style|border|cellpadding|cellspacing|width|height],colgroup[span|width|style],col[span|width|style],thead[style],tbody[style],tr[style|height],td[style|colspan|rowspan|width|height],th[style|colspan|rowspan|width|height],p[style],div[style],span[style],blockquote[style|class],strong/b,em/i,u,br';
    $tinymcePasteRetainStyleProperties = $tinymcePreserveSuratSpacing
        ? 'margin-left margin-right margin-top margin-bottom padding padding-left padding-right text-indent line-height text-align font-family font-size font-weight font-style text-decoration color background-color vertical-align width height border border-collapse table-layout list-style-type'
        : '';
    $tinymceValidStyles = $tinymcePreserveSuratSpacing
        ? [
            '*' => 'margin,margin-left,margin-right,margin-top,margin-bottom,padding,padding-left,padding-right,text-indent,line-height,text-align,font-family,font-size,font-weight,font-style,text-decoration,color,background-color,vertical-align,width,height,border,border-collapse,table-layout,list-style-type',
        ]
        : null;
    $tinymceContentStyleRules = [];
    if ($tinymceFontFamily !== null) {
        $tinymceFontFamilyCss = strcasecmp($tinymceFontFamily, 'Segoe UI') === 0
            ? '"Segoe UI", Arial, sans-serif'
            : '"Times New Roman", Times, serif';
        $tinymceContentStyleRules[] = 'font-family: ' . $tinymceFontFamilyCss;
    }
    if ($tinymceFontSize !== null) {
        $tinymceContentStyleRules[] = 'font-size: ' . $tinymceFontSize;
    }
    $tinymceContentStyleRules[] = 'line-height: ' . $tinymceLineHeight;
    $tinymceContentStyleRules[] = 'padding: 20mm 20mm';
    $tinymcePaperContentExtra = $tinymcePaperMode
        ? ' html { height: auto !important; min-height: 100%; }'
            . ' body { overflow: visible; }'
        : '';
    $tinymceContentStyle = 'html { min-height: 100%; background: #eef2f6; }'
        . ' body { ' . implode('; ', $tinymceContentStyleRules) . ';'
        . ' box-sizing: border-box; width: 210mm; max-width: calc(100% - ' . $tinymcePaperSideGap . 'px); min-height: 297mm;'
        . ' margin: 24px auto; background: #fff;'
        . ' box-shadow: 0 8px 24px rgba(15, 23, 42, 0.16); }'
        . ' table { border-collapse: collapse; max-width: 100%; }'
        . ' td, th { overflow-wrap: anywhere; }'
        . $tinymcePaperContentExtra
        . ($tinymceContentStyleExtra !== '' ? ' ' . $tinymceContentStyleExtra : '');
@endphp
<style>
    .tox.tox-tinymce {
        width: 100% !important;
        min-height: {{ $tinymceMinHeight }}px !important;
        max-height: none !important;
        overflow: visible;
    }

    @if (! $tinymcePaperMode)
    .tox.tox-tinymce {
        height: {{ $tinymceHeight }}px !important;
    }

    .tox.tox-tinymce .tox-edit-area {
        width: 100% !important;
        height: 100% !important;
        background: #eef2f6;
    }

    .tox.tox-tinymce .tox-edit-area iframe {
        width: 100% !important;
        height: 100% !important;
    }
    @else
    .tox.tox-tinymce .tox-edit-area {
        width: 100% !important;
        min-height: calc({{ $tinymceMinHeight }}px - 118px);
        background: #eef2f6;
        overflow: visible;
    }

    .tox.tox-tinymce .tox-edit-area iframe {
        width: 100% !important;
        min-height: calc({{ $tinymceMinHeight }}px - 118px);
        background: #ffffff;
    }
    @endif
</style>
<script>
    if (typeof tinymce !== 'undefined') {
        const existingEditor = tinymce.get(String(@json(ltrim($tinymceSelector, '#'))));

        if (existingEditor) {
            existingEditor.remove();
        }

        const isWordPasteHtml = (html) => /Microsoft Office|mso-|Mso|urn:schemas-microsoft-com|<o:p/i.test(html);
        const wordPasteStyleProperties = new Set([
            'margin', 'margin-left', 'margin-right', 'margin-top', 'margin-bottom',
            'padding', 'padding-left', 'padding-right', 'text-indent', 'line-height',
            'text-align', 'font-family', 'font-size', 'font-weight', 'font-style',
            'text-decoration', 'color', 'background-color', 'vertical-align',
            'width', 'height', 'border', 'border-collapse', 'list-style-type'
        ]);

        const normalizeWordPasteHtml = (html) => {
            const parsed = new DOMParser().parseFromString(html, 'text/html');
            const root = parsed.body;

            root.querySelectorAll('script,style,meta,link,title').forEach((node) => node.remove());
            Array.from(root.querySelectorAll('*')).forEach((node) => {
                const tagName = node.tagName.toLowerCase();

                if (tagName === 'xml' || tagName === 'o:p' || tagName.endsWith(':p')) {
                    node.remove();
                }
            });

            const getWordListInfo = (node) => {
                const style = node.getAttribute('style') || '';
                const className = node.getAttribute('class') || '';

                if (!/mso-list\s*:/i.test(style) && !/MsoListParagraph/i.test(className)) {
                    return null;
                }

                const levelMatch = style.match(/level\s*(\d+)/i);
                const markerNode = Array.from(node.querySelectorAll('*')).find((child) =>
                    /mso-list\s*:\s*ignore/i.test(child.getAttribute('style') || '')
                );
                const marker = markerNode?.textContent?.trim() || '';
                const isBullet = /[\u2022\u00b7\u25e6\u25aa\u2023]|^[*-]/.test(marker)
                    || /wingdings|symbol/i.test(markerNode?.style?.fontFamily || '');

                return {
                    level: Math.max(1, Number(levelMatch?.[1] || 1)),
                    type: isBullet ? 'ul' : 'ol',
                    markerNode,
                };
            };

            const convertWordLists = (container) => {
                const fragment = parsed.createDocumentFragment();
                const listStack = [];
                let lastListItem = null;

                Array.from(container.childNodes).forEach((node) => {
                    if (node.nodeType === 3 && !node.textContent.trim()) {
                        fragment.appendChild(node.cloneNode(true));
                        return;
                    }

                    if (node.nodeType !== 1) {
                        fragment.appendChild(node.cloneNode(true));
                        listStack.length = 0;
                        lastListItem = null;
                        return;
                    }

                    const listInfo = getWordListInfo(node);
                    if (!listInfo) {
                        const clone = node.cloneNode(true);
                        convertWordLists(clone);
                        fragment.appendChild(clone);
                        listStack.length = 0;
                        lastListItem = null;
                        return;
                    }

                    while (listStack.length && listStack[listStack.length - 1].level > listInfo.level) {
                        listStack.pop();
                    }

                    let currentList = listStack[listStack.length - 1];
                    if (!currentList || currentList.level < listInfo.level) {
                        const list = parsed.createElement(listInfo.type);
                        (lastListItem || fragment).appendChild(list);
                        currentList = { level: listInfo.level, type: listInfo.type, list };
                        listStack.push(currentList);
                    } else if (currentList.level === listInfo.level && currentList.type !== listInfo.type) {
                        const list = parsed.createElement(listInfo.type);
                        currentList.list.parentNode.appendChild(list);
                        currentList = { level: listInfo.level, type: listInfo.type, list };
                        listStack[listStack.length - 1] = currentList;
                    }

                    const listItem = parsed.createElement('li');
                    const content = node.cloneNode(true);
                    content.removeAttribute('class');
                    content.removeAttribute('style');
                    content.querySelectorAll('*').forEach((child) => {
                        if (/mso-list\s*:\s*ignore/i.test(child.getAttribute('style') || '')) {
                            child.remove();
                        }
                    });

                    while (content.firstChild) {
                        listItem.appendChild(content.firstChild);
                    }

                    currentList.list.appendChild(listItem);
                    lastListItem = listItem;
                });

                container.replaceChildren(fragment);
            };

            const cleanWordStyles = (node) => {
                if (node.nodeType !== 1) {
                    return;
                }

                const tagName = node.tagName.toLowerCase();
                const originalClass = node.getAttribute('class') || '';
                const originalStyle = node.getAttribute('style') || '';
                const tableHasGrid = tagName === 'table'
                    && (/MsoTableGrid/i.test(originalClass) || /border\s*:/i.test(originalStyle) || node.hasAttribute('border'));

                Array.from(node.attributes).forEach((attribute) => {
                    const name = attribute.name.toLowerCase();

                    if (name.startsWith('on') || ['class', 'lang', 'xmlns', 'xmlns:o', 'xmlns:w'].includes(name)) {
                        node.removeAttribute(attribute.name);
                    }
                });

                if (node.hasAttribute('style')) {
                    const styles = [];
                    const declaration = node.style;

                    for (let index = 0; index < declaration.length; index += 1) {
                        const property = declaration[index].toLowerCase();
                        const value = declaration.getPropertyValue(property).trim();

                        if (!wordPasteStyleProperties.has(property)
                            || property.startsWith('mso-')
                            || /expression|javascript:|url\s*\(/i.test(value)) {
                            continue;
                        }

                        styles.push(`${property}: ${value}`);
                    }

                    if (styles.length) {
                        node.setAttribute('style', styles.join('; '));
                    } else {
                        node.removeAttribute('style');
                    }
                }

                if (tableHasGrid) {
                    node.style.borderCollapse = node.style.borderCollapse || 'collapse';
                    node.querySelectorAll('td,th').forEach((cell) => {
                        cell.style.border = cell.style.border || '1px solid #b7b7b7';
                        cell.style.padding = cell.style.padding || '4px';
                    });
                }

                Array.from(node.children).forEach(cleanWordStyles);

                if (tagName === 'span' && node.attributes.length === 0) {
                    node.replaceWith(...Array.from(node.childNodes));
                }
            };

            convertWordLists(root);
            cleanWordStyles(root);

            return root.innerHTML;
        };

        tinymce.init({
        selector: @json($tinymceSelector),
        @if (! $tinymcePaperMode)
        height: @json($tinymceHeight),
        @endif
        min_height: @json($tinymceMinHeight),
        menubar: 'file edit view insert format tools table help',
        plugins: @json($tinymcePlugins),
        toolbar: 'undo redo | blocks fontfamily fontsize | bold italic underline strikethrough | forecolor backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | table tablecellvalign | charmap insertdatetime | searchreplace preview fullscreen code | removeformat help',
        resize: @json(! $tinymcePaperMode),
        toolbar_mode: 'wrap',
        toolbar_sticky: @json($tinymceToolbarSticky),
        toolbar_sticky_offset: @json($tinymceToolbarStickyOffset),
        autoresize_overflow_padding: 0,
        autoresize_bottom_margin: @json($tinymcePaperMode ? 32 : 50),
        font_family_formats: 'Segoe UI=Segoe UI,sans-serif;Andale Mono=andale mono,monospace;Arial=arial,helvetica,sans-serif;Arial Black=arial black,sans-serif;Book Antiqua=book antiqua,palatino,serif;Comic Sans MS=comic sans ms,sans-serif;Courier New=courier new,courier,monospace;Georgia=georgia,palatino,serif;Helvetica=helvetica,arial,sans-serif;Impact=impact,sans-serif;Symbol=symbol;Tahoma=tahoma,arial,helvetica,sans-serif;Terminal=terminal,monaco,monospace;Times New Roman=times new roman,times,serif;Trebuchet MS=trebuchet ms,geneva,sans-serif;Verdana=verdana,geneva,sans-serif;Webdings=webdings;Wingdings=wingdings,zapf dingbats',
        advlist_number_styles: 'default,decimal,lower-alpha,upper-alpha,lower-roman,upper-roman',
        advlist_bullet_styles: 'default,disc,circle,square',
        table_sizing_mode: 'relative',
        table_column_resizing: 'preservetable',
        indentation: '24pt',
        indent_use_margin: true,
        content_style: @json($tinymceContentStyle),
        extended_valid_elements: @json($tinymceExtendedValidElements),
        valid_children: '+ol[li],+ul[li],+li[ol|ul]',
        valid_styles: @json($tinymceValidStyles),
        paste_as_text: false,
        paste_word_valid_elements: 'p,b,strong,i,em,u,s,strike,h1,h2,h3,h4,h5,h6,table,thead,tbody,tr,td,th,ol,ul,li,br,blockquote,span',
        paste_retain_style_properties: @json($tinymcePasteRetainStyleProperties),
        setup: function(editor) {
            editor.on('keydown', function(event) {
                if (event.key !== 'Tab') {
                    return;
                }

                const node = editor.selection ? editor.selection.getNode() : null;
                const listItem = node ? editor.dom.getParent(node, 'li') : null;
                if (!listItem) {
                    return;
                }

                event.preventDefault();
                event.stopImmediatePropagation();
                editor.execCommand(event.shiftKey ? 'Outdent' : 'Indent');

                const currentLi = editor.selection ? editor.selection.getNode() : null;
                const parentOl = currentLi ? editor.dom.getParent(currentLi, 'ol') : null;
                if (parentOl) {
                    let depth = 0;
                    let ancestor = parentOl.parentElement;
                    while (ancestor) {
                        if (ancestor.tagName && ancestor.tagName.toLowerCase() === 'ol') {
                            depth++;
                        }
                        ancestor = ancestor.parentElement;
                    }
                    const levelTypes = ['1', 'a', 'i'];
                    const targetType = levelTypes[depth % levelTypes.length];
                    if (depth > 0 && !parentOl.getAttribute('type')) {
                        parentOl.setAttribute('type', targetType);
                    }
                }
            });

            editor.on('init', function() {
                const editorBody = editor.getBody();

                if (!editorBody || editorBody.dataset.wordPasteNormalizerBound === '1') {
                    return;
                }

                editorBody.dataset.wordPasteNormalizerBound = '1';
                editorBody.addEventListener('paste', function(event) {
                    const clipboard = event.clipboardData || window.clipboardData;
                    const html = clipboard?.getData('text/html') || '';

                    if (!html || !isWordPasteHtml(html)) {
                        return;
                    }

                    const normalizedHtml = normalizeWordPasteHtml(html);
                    if (!normalizedHtml.trim()) {
                        return;
                    }

                    event.preventDefault();
                    event.stopImmediatePropagation();
                    editor.undoManager.transact(function() {
                        editor.focus();
                        editor.insertContent(normalizedHtml);
                    });
                }, true);
            });
        },
        nonbreaking_force_tab: @json($tinymcePreserveSuratSpacing ? 4 : false),
        license_key: 'gpl',
        promotion: false,
        branding: false,
        init_instance_callback: function(editor) {
            const container = editor.getContainer();

            if (container) {
                container.style.minHeight = @json($tinymceMinHeight . 'px');

                if (@json($tinymcePaperMode)) {
                    container.style.height = 'auto';
                    editor.execCommand('mceAutoResize');
                } else {
                    container.style.height = @json($tinymceHeight . 'px');
                }
            }
        }
        });
    }
</script>
