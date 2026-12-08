function randomBlockId() {
    return 'blk_' + Math.random().toString(36).slice(2, 10);
}

function defaultBlockData(type) {
    switch (type) {
        case 'paragraph':
            return { html: '' };
        case 'heading':
            return { level: 2, text: '' };
        case 'list':
            return { style: 'unordered', items: [''] };
        case 'quote':
            return { text: '', citation: '' };
        case 'image':
            return { media_id: null, alt: '', caption: '', alignment: 'wide' };
        case 'gallery':
            return { columns: 2, caption: '', items: [] };
        case 'video':
            return { video_id: null, video_url: '', caption: '' };
        case 'cta':
            return { label: '', url: '', style: 'forest', open_in_new_tab: false };
        case 'separator':
            return { style: 'rule' };
        case 'table':
            return {
                caption: '',
                has_header: true,
                rows: [
                    ['Column 1', 'Column 2'],
                    ['', ''],
                ],
            };
        case 'code':
            return { language: 'text', code: '' };
        default:
            return {};
    }
}

export function registerBlogBlockEditor(Alpine) {
    Alpine.data('blogBlockEditor', (config = {}) => ({
        blocks: Array.isArray(config.initialBlocks) && config.initialBlocks.length > 0
            ? config.initialBlocks.map((block) => ({
                id: block.id || randomBlockId(),
                type: block.type || 'paragraph',
                data: { ...defaultBlockData(block.type || 'paragraph'), ...(block.data || {}) },
            }))
            : [{ id: randomBlockId(), type: 'paragraph', data: defaultBlockData('paragraph') }],

        mediaLibrary: Array.isArray(config.mediaLibrary) ? config.mediaLibrary : [],
        videoLibrary: Array.isArray(config.videoLibrary) ? config.videoLibrary : [],

        mediaModalOpen: false,
        mediaModalTarget: null, // { blockIndex, mode: 'image' | 'gallery' }
        uploadingMedia: false,
        uploadError: '',
        newMediaAlt: '',
        newMediaCaption: '',

        blockTypes: [
            { type: 'paragraph', label: 'Paragraph' },
            { type: 'heading', label: 'Heading (H2–H4)' },
            { type: 'list', label: 'List' },
            { type: 'quote', label: 'Blockquote' },
            { type: 'image', label: 'Image' },
            { type: 'gallery', label: 'Image Gallery' },
            { type: 'video', label: 'Video Embed' },
            { type: 'cta', label: 'Button / CTA' },
            { type: 'separator', label: 'Separator' },
            { type: 'table', label: 'Table' },
            { type: 'code', label: 'Code Block' },
        ],

        get serializedBlocks() {
            return JSON.stringify(this.blocks);
        },

        get estimatedMinutes() {
            const text = this.blocks
                .map((b) => {
                    if (b.type === 'paragraph') return (b.data.html || '').replace(/<[^>]+>/g, ' ');
                    if (b.type === 'heading') return b.data.text || '';
                    if (b.type === 'list') return (b.data.items || []).join(' ').replace(/<[^>]+>/g, ' ');
                    if (b.type === 'quote') return ((b.data.text || '') + ' ' + (b.data.citation || '')).replace(/<[^>]+>/g, ' ');
                    if (b.type === 'table') return (b.data.rows || []).flat().join(' ').replace(/<[^>]+>/g, ' ');
                    return '';
                })
                .join(' ')
                .trim();

            const words = text ? text.split(/\s+/).length : 0;
            return Math.max(1, Math.ceil(words / 200));
        },

        blockLabel(type) {
            return this.blockTypes.find((t) => t.type === type)?.label || type;
        },

        addBlock(type, afterIndex = null) {
            const next = {
                id: randomBlockId(),
                type,
                data: defaultBlockData(type),
            };
            if (afterIndex === null || afterIndex < 0 || afterIndex >= this.blocks.length) {
                this.blocks.push(next);
            } else {
                this.blocks.splice(afterIndex + 1, 0, next);
            }
        },

        removeBlock(index) {
            if (this.blocks.length === 1) {
                this.blocks.splice(0, 1, { id: randomBlockId(), type: 'paragraph', data: defaultBlockData('paragraph') });
                return;
            }
            this.blocks.splice(index, 1);
        },

        duplicateBlock(index) {
            const source = this.blocks[index];
            const clone = JSON.parse(JSON.stringify(source));
            clone.id = randomBlockId();
            this.blocks.splice(index + 1, 0, clone);
        },

        moveBlock(index, direction) {
            const target = index + direction;
            if (target < 0 || target >= this.blocks.length) return;
            const [item] = this.blocks.splice(index, 1);
            this.blocks.splice(target, 0, item);
        },

        addListItem(block) {
            if (!Array.isArray(block.data.items)) block.data.items = [];
            block.data.items.push('');
        },

        removeListItem(block, itemIndex) {
            block.data.items.splice(itemIndex, 1);
            if (block.data.items.length === 0) block.data.items.push('');
        },

        addTableRow(block) {
            const cols = block.data.rows?.[0]?.length || 2;
            block.data.rows.push(Array(cols).fill(''));
        },

        addTableColumn(block) {
            if (!Array.isArray(block.data.rows) || block.data.rows.length === 0) {
                block.data.rows = [['Column 1', 'Column 2']];
                return;
            }
            block.data.rows.forEach((row) => row.push(''));
        },

        removeTableRow(block, rowIndex) {
            if (block.data.rows.length <= 1) return;
            block.data.rows.splice(rowIndex, 1);
        },

        removeTableColumn(block, colIndex) {
            if ((block.data.rows?.[0]?.length || 0) <= 1) return;
            block.data.rows.forEach((row) => row.splice(colIndex, 1));
        },

        wrapSelection(eventTargetId, openTag, closeTag) {
            const el = document.getElementById(eventTargetId);
            if (!el) return;
            const start = el.selectionStart ?? el.value.length;
            const end = el.selectionEnd ?? el.value.length;
            const selected = el.value.slice(start, end) || 'text';
            const updated = el.value.slice(0, start) + openTag + selected + closeTag + el.value.slice(end);
            el.value = updated;
            el.dispatchEvent(new Event('input', { bubbles: true }));
            el.focus();
        },

        insertInlineLink(eventTargetId) {
            const href = window.prompt('Enter link URL (https://..., /relative-path, or mailto:...):', 'https://');
            if (!href) return;
            const trimmed = href.trim();
            if (!trimmed) return;
            const el = document.getElementById(eventTargetId);
            if (!el) return;
            const start = el.selectionStart ?? el.value.length;
            const end = el.selectionEnd ?? el.value.length;
            const label = el.value.slice(start, end) || 'Read more';
            const safeHref = trimmed.replace(/"/g, '&quot;');
            const updated = el.value.slice(0, start) + `<a href="${safeHref}">${label}</a>` + el.value.slice(end);
            el.value = updated;
            el.dispatchEvent(new Event('input', { bubbles: true }));
            el.focus();
        },

        findMedia(mediaId) {
            return this.mediaLibrary.find((m) => Number(m.id) === Number(mediaId)) || null;
        },

        openMediaModal(blockIndex, mode = 'image') {
            this.mediaModalTarget = { blockIndex, mode };
            this.uploadError = '';
            this.newMediaAlt = '';
            this.newMediaCaption = '';
            this.mediaModalOpen = true;
        },

        closeMediaModal() {
            this.mediaModalOpen = false;
            this.mediaModalTarget = null;
        },

        selectMediaForTarget(mediaItem) {
            if (!this.mediaModalTarget) return;
            const { blockIndex, mode } = this.mediaModalTarget;
            const block = this.blocks[blockIndex];
            if (!block) return;

            if (mode === 'image') {
                block.data.media_id = mediaItem.id;
                if (!block.data.alt) block.data.alt = mediaItem.alt || mediaItem.title || '';
                if (!block.data.caption && mediaItem.caption) block.data.caption = mediaItem.caption;
                this.closeMediaModal();
            } else if (mode === 'gallery') {
                if (!Array.isArray(block.data.items)) block.data.items = [];
                block.data.items.push({
                    media_id: mediaItem.id,
                    alt: mediaItem.alt || mediaItem.title || '',
                    caption: mediaItem.caption || '',
                });
                this.closeMediaModal();
            }
        },

        removeGalleryItem(block, itemIndex) {
            block.data.items.splice(itemIndex, 1);
        },

        async uploadNewBlockMedia(event) {
            const file = event.target.files?.[0];
            if (!file || !config.mediaUploadUrl) return;

            this.uploadingMedia = true;
            this.uploadError = '';

            const formData = new FormData();
            formData.append('image', file);
            if (this.newMediaAlt) formData.append('alt_text', this.newMediaAlt);
            if (this.newMediaCaption) formData.append('caption', this.newMediaCaption);

            try {
                const response = await fetch(config.mediaUploadUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': config.csrfToken,
                        'Accept': 'application/json',
                    },
                    body: formData,
                });

                const payload = await response.json();
                if (!response.ok) {
                    const firstErr = payload?.errors ? Object.values(payload.errors).flat()[0] : null;
                    this.uploadError = firstErr || payload?.message || 'Image upload failed.';
                    return;
                }

                this.mediaLibrary.unshift(payload);
                this.selectMediaForTarget(payload);
            } catch {
                this.uploadError = 'Network error uploading image.';
            } finally {
                this.uploadingMedia = false;
                event.target.value = '';
            }
        },
    }));
}
