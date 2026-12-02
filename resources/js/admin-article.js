/**
 * Article editor for the admin panel.
 *
 * Two independent widgets:
 *  - a contenteditable rich-text editor (with an HTML source fallback) that
 *    synchronises into the real `body` textarea on submit;
 *  - a repeating block builder that serialises into the `sections` JSON field.
 *
 * Everything degrades to plain textarea editing when JavaScript is disabled.
 */

const ready = (callback) => {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', callback, { once: true });
    } else {
        callback();
    }
};

ready(() => {
    initEditor();
    initBlocks();
    initFeaturedImagePreview();
    initSeoCounters();
    initSlugSuggestion();
    initAiDraft();
});

/* -------------------------------------------------------------------------- */
/* Rich text editor                                                           */
/* -------------------------------------------------------------------------- */

function initEditor() {
    const editor = document.getElementById('article-editor');
    const textarea = document.getElementById('article-body');
    const toggle = document.getElementById('editor-source-toggle');
    const form = document.getElementById('article-form');

    if (!editor || !textarea || !form) {
        return;
    }

    editor.innerHTML = textarea.value;
    editor.classList.remove('hidden');
    textarea.classList.add('hidden');

    let visual = true;

    const syncToTextarea = () => {
        if (visual) {
            textarea.value = editor.innerHTML;
        }
    };

    editor.addEventListener('input', syncToTextarea);

    if (toggle) {
        toggle.addEventListener('click', () => {
            visual = !visual;

            if (visual) {
                editor.innerHTML = textarea.value;
                editor.classList.remove('hidden');
                textarea.classList.add('hidden');
                toggle.textContent = 'کد HTML';
            } else {
                textarea.value = editor.innerHTML;
                textarea.classList.remove('hidden');
                editor.classList.add('hidden');
                toggle.textContent = 'ویرایش بصری';
            }
        });
    }

    form.addEventListener('submit', syncToTextarea);

    document.querySelectorAll('[data-editor-command]').forEach((button) => {
        // Keep the caret/selection inside the editor when the toolbar is used.
        button.addEventListener('mousedown', (event) => event.preventDefault());

        button.addEventListener('click', async () => {
            if (!visual) {
                return;
            }

            editor.focus();

            const command = button.dataset.editorCommand;

            switch (command) {
                case 'bold':
                case 'italic':
                case 'underline':
                    document.execCommand(command);
                    break;

                case 'h2':
                case 'h3':
                case 'quote':
                case 'paragraph':
                    document.execCommand('formatBlock', false, command === 'paragraph' ? '<p>' : `<${command === 'quote' ? 'blockquote' : command}>`);
                    break;

                case 'ul':
                    document.execCommand('insertUnorderedList');
                    break;

                case 'ol':
                    document.execCommand('insertOrderedList');
                    break;

                case 'undo':
                    document.execCommand('undo');
                    break;

                case 'link': {
                    const href = window.prompt('نشانی پیوند (https://…)');
                    if (href && /^(https?:\/\/|\/)/i.test(href.trim())) {
                        document.execCommand('createLink', false, href.trim());
                    }
                    break;
                }

                case 'image': {
                    const file = await pickImage();
                    if (file === null) {
                        return;
                    }

                    const url = await uploadImage(file);
                    if (url === null) {
                        return;
                    }

                    const alt = window.prompt('متن جایگزین تصویر (alt) — برای سئو مهم است', '');
                    document.execCommand('insertHTML', false, `<img src="${escapeAttribute(url)}" alt="${escapeAttribute(alt || '')}" loading="lazy" decoding="async">`);
                    break;
                }

                case 'table': {
                    const spec = window.prompt('ابعاد جدول را وارد کنید: ردیف × ستون', '3x2');
                    if (!spec) {
                        return;
                    }

                    const parts = spec.toLowerCase().split('x').map((part) => parseInt(part, 10));
                    const rows = Math.min(20, Math.max(1, parts[0] || 0));
                    const columns = Math.min(6, Math.max(1, parts[1] || 0));

                    if (!rows || !columns) {
                        return;
                    }

                    let html = '<table><thead><tr>';
                    for (let column = 1; column <= columns; column += 1) {
                        html += `<th>ستون ${column}</th>`;
                    }
                    html += '</tr></thead><tbody>';

                    for (let row = 1; row <= rows; row += 1) {
                        html += '<tr>';
                        for (let column = 1; column <= columns; column += 1) {
                            html += '<td> </td>';
                        }
                        html += '</tr>';
                    }
                    html += '</tbody></table>';

                    document.execCommand('insertHTML', false, html);
                    break;
                }

                default:
                    break;
            }

            syncToTextarea();
        });
    });
}

/* -------------------------------------------------------------------------- */
/* Content blocks                                                             */
/* -------------------------------------------------------------------------- */

const BLOCK_FIELDS = {
    text: [
        { field: 'title', label: 'عنوان بخش', type: 'text' },
        { field: 'content', label: 'متن', type: 'textarea' },
    ],
    image: [
        { field: 'url', label: 'نشانی تصویر', type: 'text', dir: 'ltr', upload: true },
        { field: 'alt', label: 'متن جایگزین (alt)', type: 'text' },
        { field: 'caption', label: 'زیرنویس', type: 'text' },
    ],
    gallery: [
        { field: 'images', label: 'تصاویر (هر خط یک نشانی)', type: 'textarea', dir: 'ltr' },
        { field: 'caption', label: 'زیرنویس', type: 'text' },
    ],
    video: [
        { field: 'url', label: 'نشانی ویدیو (یوتیوب یا ویمئو)', type: 'text', dir: 'ltr' },
        { field: 'title', label: 'عنوان ویدیو', type: 'text' },
    ],
    callout: [
        { field: 'title', label: 'عنوان', type: 'text' },
        { field: 'text', label: 'متن', type: 'textarea' },
    ],
    quote: [
        { field: 'text', label: 'متن نقل قول', type: 'textarea' },
        { field: 'cite', label: 'گوینده', type: 'text' },
    ],
    table: [
        { field: 'headings', label: 'سرستون‌ها (با کاما)', type: 'text' },
        { field: 'rows', label: 'ردیف‌ها (هر خط یک ردیف، سلول‌ها با |)', type: 'textarea', dir: 'ltr' },
    ],
    cta: [
        { field: 'title', label: 'عنوان', type: 'text' },
        { field: 'text', label: 'متن', type: 'textarea' },
        { field: 'url', label: 'نشانی دکمه', type: 'text', dir: 'ltr' },
        { field: 'button', label: 'متن دکمه', type: 'text' },
    ],
};

function initBlocks() {
    const root = document.getElementById('article-blocks');
    const list = document.getElementById('article-blocks-list');
    const typeSelect = document.getElementById('article-blocks-type');
    const addButton = document.getElementById('article-blocks-add');
    const textarea = document.getElementById('article-sections');
    const form = document.getElementById('article-form');

    if (!root || !list || !textarea || !form) {
        return;
    }

    let blocks = [];

    try {
        const initial = JSON.parse(root.dataset.initial || '[]');
        blocks = Array.isArray(initial) ? initial : [];
    } catch (error) {
        blocks = [];
    }

    if (blocks.length === 0) {
        try {
            const fromTextarea = JSON.parse(textarea.value || '[]');
            blocks = Array.isArray(fromTextarea) ? fromTextarea : [];
        } catch (error) {
            blocks = [];
        }
    }

    // The JSON field stays available as the no-JavaScript fallback, but the
    // visual builder owns it once this script runs.
    textarea.classList.add('hidden');

    const commit = () => {
        textarea.value = JSON.stringify(blocks, null, 2);
    };

    const render = () => {
        list.innerHTML = '';

        if (blocks.length === 0) {
            const empty = document.createElement('p');
            empty.className = 'border border-dashed border-line px-3 py-4 text-center text-[0.6875rem] text-muted';
            empty.textContent = 'هنوز بخشی اضافه نشده است.';
            list.appendChild(empty);
            commit();
            return;
        }

        blocks.forEach((block, index) => {
            list.appendChild(renderBlock(block, index, blocks, render, commit));
        });

        commit();
    };

    addButton?.addEventListener('click', () => {
        const type = typeSelect?.value || 'text';
        blocks.push(defaultBlock(type));
        render();
    });

    form.addEventListener('submit', commit);

    render();
}

function defaultBlock(type) {
    switch (type) {
        case 'image':
            return { type, url: '', alt: '', caption: '' };
        case 'gallery':
            return { type, images: [], caption: '' };
        case 'video':
            return { type, url: '', title: '' };
        case 'callout':
            return { type, title: '', text: '' };
        case 'quote':
            return { type, text: '', cite: '' };
        case 'table':
            return { type, headings: [], rows: [] };
        case 'cta':
            return { type, title: '', text: '', url: '', button: '' };
        default:
            return { type: 'text', title: '', content: '' };
    }
}

function renderBlock(block, index, blocks, rerender, commit) {
    const card = document.createElement('div');
    card.className = 'border border-line bg-surface p-3';

    const header = document.createElement('div');
    header.className = 'flex items-center justify-between gap-2';

    const title = document.createElement('p');
    title.className = 'text-[0.6875rem] font-medium text-ink';
    title.textContent = `${blockLabel(block.type)} #${index + 1}`;
    header.appendChild(title);

    const actions = document.createElement('div');
    actions.className = 'flex items-center gap-2 text-[0.625rem] text-muted';

    actions.appendChild(actionButton('↑', 'انتقال به بالا', () => {
        if (index === 0) return;
        [blocks[index - 1], blocks[index]] = [blocks[index], blocks[index - 1]];
        rerender();
    }));

    actions.appendChild(actionButton('↓', 'انتقال به پایین', () => {
        if (index === blocks.length - 1) return;
        [blocks[index + 1], blocks[index]] = [blocks[index], blocks[index + 1]];
        rerender();
    }));

    actions.appendChild(actionButton('حذف', 'حذف بخش', () => {
        blocks.splice(index, 1);
        rerender();
    }, 'text-danger'));

    header.appendChild(actions);
    card.appendChild(header);

    (BLOCK_FIELDS[block.type] || []).forEach((definition) => {
        card.appendChild(field(block, definition, commit));
    });

    return card;
}

function field(block, definition, commit) {
    const wrapper = document.createElement('label');
    wrapper.className = 'mt-2 block';

    const label = document.createElement('span');
    label.className = 'text-[0.625rem] text-muted';
    label.textContent = definition.label;
    wrapper.appendChild(label);

    const value = block[definition.field];
    let input;

    if (definition.type === 'textarea') {
        input = document.createElement('textarea');
        input.rows = 3;
        input.value = Array.isArray(value) ? value.join('\n') : (value || '');
    } else {
        input = document.createElement('input');
        input.type = 'text';
        input.value = Array.isArray(value) ? value.join(', ') : (value || '');
    }

    input.className = 'mt-1 w-full border border-line-strong bg-paper px-2 py-1.5 text-xs text-ink focus:border-ink focus:outline-none';
    if (definition.dir) {
        input.dir = definition.dir;
    }

    input.addEventListener('input', () => {
        if (block.type === 'gallery' && definition.field === 'images') {
            block.images = input.value.split('\n').map((line) => line.trim()).filter(Boolean);
        } else if (block.type === 'table' && definition.field === 'headings') {
            block.headings = input.value.split(',').map((cell) => cell.trim()).filter(Boolean);
        } else if (block.type === 'table' && definition.field === 'rows') {
            block.rows = input.value
                .split('\n')
                .map((line) => line.split('|').map((cell) => cell.trim()))
                .filter((row) => row.some((cell) => cell !== ''));
        } else {
            block[definition.field] = input.value;
        }

        commit();
    });

    wrapper.appendChild(input);

    if (definition.upload) {
        const upload = document.createElement('button');
        upload.type = 'button';
        upload.className = 'mt-1 text-[0.625rem] text-bronze hover:underline';
        upload.textContent = 'بارگذاری تصویر';
        upload.addEventListener('click', async () => {
            const file = await pickImage();
            if (file === null) return;

            const url = await uploadImage(file);
            if (url === null) return;

            input.value = url;
            block[definition.field] = url;
            commit();
        });
        wrapper.appendChild(upload);
    }

    return wrapper;
}

function actionButton(text, title, handler, extraClass = '') {
    const button = document.createElement('button');
    button.type = 'button';
    button.title = title;
    button.textContent = text;
    button.className = `hover:text-ink ${extraClass}`;
    button.addEventListener('click', handler);

    return button;
}

function blockLabel(type) {
    return {
        text: 'متن',
        image: 'تصویر',
        gallery: 'گالری',
        video: 'ویدیو',
        callout: 'نکته',
        quote: 'نقل قول',
        table: 'جدول',
        cta: 'دکمه اقدام',
    }[type] || type;
}

/* -------------------------------------------------------------------------- */
/* Media helpers                                                              */
/* -------------------------------------------------------------------------- */

function pickImage() {
    return new Promise((resolve) => {
        const input = document.createElement('input');
        input.type = 'file';
        input.accept = 'image/jpeg,image/png,image/webp';
        input.addEventListener('change', () => resolve(input.files?.[0] || null), { once: true });
        input.click();
    });
}

async function uploadImage(file) {
    const endpoint = window.akRoutes?.mediaUpload;

    if (!endpoint) {
        window.alert('مسیر بارگذاری تصویر تنظیم نشده است.');
        return null;
    }

    const data = new FormData();
    data.append('file', file);

    try {
        const response = await fetch(endpoint, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': window.akCsrf,
                Accept: 'application/json',
            },
            body: data,
        });

        const payload = await response.json();

        if (!response.ok || !payload.url) {
            window.alert(payload.message || 'بارگذاری تصویر ناموفق بود.');
            return null;
        }

        return payload.url;
    } catch (error) {
        window.alert('بارگذاری تصویر ناموفق بود.');
        return null;
    }
}

function initFeaturedImagePreview() {    const input = document.querySelector('input[name="featured_image_file"]');

    if (!input) {
        return;
    }

    input.addEventListener('change', () => {
        const file = input.files?.[0];
        if (!file) return;

        const preview = input.closest('div')?.querySelector('img');

        if (preview) {
            preview.src = URL.createObjectURL(file);
        }
    });
}

/* -------------------------------------------------------------------------- */
/* AI editorial draft (never saves or publishes by itself)                    */
/* -------------------------------------------------------------------------- */

function initAiDraft() {
    const button = document.getElementById('ai-draft-button');

    if (!button) {
        return;
    }

    const titleInput = document.getElementById('title');
    const excerptInput = document.querySelector('textarea[name="excerpt"]');
    const bodyTextarea = document.getElementById('article-body');
    const editor = document.getElementById('article-editor');
    const statusSelect = document.querySelector('select[name="status"]');
    const notice = document.getElementById('ai-draft-notice');
    const faqsBox = document.getElementById('ai-draft-faqs');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

    const setNotice = (text, isError = false) => {
        if (!notice) {
            return;
        }

        notice.textContent = text;
        notice.classList.remove('hidden');
        notice.className = 'mt-2 border px-3 py-2 text-[0.625rem] leading-6 '
            + (isError ? 'border-danger/30 bg-danger-wash text-danger' : 'border-success/30 bg-success-wash text-success');
    };

    button.addEventListener('click', async () => {
        const topic = window.prompt('موضوع مقاله چیست؟', titleInput?.value || '');

        if (!topic || topic.trim().length < 3) {
            return;
        }

        const keyword = window.prompt('کلمه کلیدی تمرکز (اختیاری):', '') || '';

        button.disabled = true;
        const originalLabel = button.textContent;
        button.textContent = 'در حال تولید پیش‌نویس…';
        setNotice('در حال ارسال درخواست به دستیار…');

        try {
            const response = await fetch(button.dataset.url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({ topic: topic.trim(), focus_keyword: keyword.trim() }),
            });

            const payload = await response.json().catch(() => ({}));

            if (!response.ok || payload.ok !== true) {
                setNotice(payload.error || 'تولید پیش‌نویس ناموفق بود.', true);

                return;
            }

            const draft = payload.draft || {};

            if (titleInput && draft.title) {
                titleInput.value = draft.title;
                titleInput.dispatchEvent(new Event('input', { bubbles: true }));
            }

            if (excerptInput && draft.excerpt) {
                excerptInput.value = draft.excerpt;
            }

            if (bodyTextarea && typeof draft.body === 'string') {
                bodyTextarea.value = draft.body;
            }

            if (editor && typeof draft.body === 'string') {
                editor.innerHTML = draft.body;
            }

            if (statusSelect) {
                statusSelect.value = 'draft';
            }

            if (faqsBox && Array.isArray(draft.faqs) && draft.faqs.length > 0) {
                faqsBox.innerHTML = '';
                const heading = document.createElement('p');
                heading.className = 'mb-1 font-medium text-ink';
                heading.textContent = 'پرسش‌های پیشنهادی (پس از ذخیره در بخش سوالات متداول ثبت کنید):';
                faqsBox.appendChild(heading);

                const list = document.createElement('ul');
                list.className = 'list-disc space-y-1 ps-4';

                draft.faqs.forEach((faq) => {
                    const item = document.createElement('li');
                    item.textContent = `${faq.question} — ${faq.answer}`;
                    list.appendChild(item);
                });

                faqsBox.appendChild(list);
                faqsBox.classList.remove('hidden');
            }

            setNotice(payload.notice || 'پیش‌نویس تولید شد؛ آن را بازبینی کنید.');
            titleInput?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        } catch (error) {
            setNotice('ارتباط با سرور برقرار نشد.', true);
        } finally {
            button.disabled = false;
            button.textContent = originalLabel;
        }
    });
}

/* -------------------------------------------------------------------------- */
/* SEO helpers                                                                */
/* -------------------------------------------------------------------------- */

function initSeoCounters() {
    document.querySelectorAll('[data-seo-counter]').forEach((input) => {
        const target = document.getElementById(input.dataset.seoCounter);

        if (!target) {
            return;
        }

        const format = new Intl.NumberFormat('fa-IR');
        const update = () => {
            target.textContent = format.format(input.value.length);
        };

        input.addEventListener('input', update);
        update();
    });
}

const PERSIAN_TO_LATIN = {
    'آ': 'a', 'ا': 'a', 'أ': 'a', 'إ': 'e', 'ب': 'b', 'پ': 'p', 'ت': 't', 'ث': 's',
    'ج': 'j', 'چ': 'ch', 'ح': 'h', 'خ': 'kh', 'د': 'd', 'ذ': 'z', 'ر': 'r', 'ز': 'z',
    'ژ': 'zh', 'س': 's', 'ش': 'sh', 'ص': 's', 'ض': 'z', 'ط': 't', 'ظ': 'z', 'ع': 'a',
    'غ': 'gh', 'ف': 'f', 'ق': 'gh', 'ک': 'k', 'ك': 'k', 'گ': 'g', 'ل': 'l', 'م': 'm',
    'ن': 'n', 'و': 'v', 'ه': 'h', 'ة': 'h', 'ی': 'y', 'ي': 'y', 'ى': 'y', 'ئ': 'y',
    'ء': '', 'ؤ': 'o', '۰': '0', '۱': '1', '۲': '2', '۳': '3', '۴': '4', '۵': '5',
    '۶': '6', '۷': '7', '۸': '8', '۹': '9',
};

function slugifyPersian(value) {
    let output = '';

    for (const character of String(value).toLowerCase()) {
        if (/[a-z0-9]/.test(character)) {
            output += character;
        } else if (character === ' ' || character === '\u200c' || character === '-' || character === '_') {
            output += '-';
        } else if (Object.prototype.hasOwnProperty.call(PERSIAN_TO_LATIN, character)) {
            output += PERSIAN_TO_LATIN[character];
        }
    }

    output = output.replace(/-+/g, '-').replace(/^-|-$/g, '');

    if (output === '') {
        output = 'article-' + Math.random().toString(36).slice(2, 8);
    }

    return output.slice(0, 80);
}

function initSlugSuggestion() {
    const button = document.getElementById('slug-suggest');
    const title = document.getElementById('title');
    const slug = document.getElementById('article-slug');

    if (!button || !title || !slug) {
        return;
    }

    button.addEventListener('click', () => {
        slug.value = slugifyPersian(title.value);
        slug.focus();
    });
}

function escapeAttribute(value) {
    return String(value)
        .replaceAll('&', '&amp;')
        .replaceAll('"', '&quot;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;');
}
