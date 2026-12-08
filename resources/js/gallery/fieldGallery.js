/**
 * Register interactive SIBHN Field Gallery controller on Alpine.js.
 *
 * Features:
 * - Multi-folder switching (horizontally scrollable folder ribbon + <select> jump)
 * - All / Photos / Videos media filtering with live counts
 * - Grid / List view mode switcher
 * - Progressive "View More" pagination for hundreds of items
 * - Native <dialog closedby="any"> lightbox with zoom (+ / - / wheel / dblclick),
 *   pointer drag-to-pan, keyboard arrows, and bottom thumbnail filmstrip scrubbing.
 */
export function registerFieldGallery(Alpine) {
    Alpine.data('sibhnFieldGallery', (config) => ({
        folders: Array.isArray(config?.folders) ? config.folders : [],
        activeFolderSlug: config?.initialFolder || 'all',
        mediaFilter: config?.initialType || 'all',
        viewMode: config?.initialView === 'list' ? 'list' : 'grid',
        perPage: Number(config?.perPage) > 0 ? Number(config.perPage) : 12,
        visibleLimit: Number(config?.perPage) > 0 ? Number(config.perPage) : 12,

        // Ribbon scroll indicator state
        canScrollLeft: false,
        canScrollRight: false,

        // Lightbox state
        lightboxOpen: false,
        activeIndex: 0,
        zoom: 1,
        panX: 0,
        panY: 0,
        isDragging: false,
        dragStartX: 0,
        dragStartY: 0,
        originPanX: 0,
        originPanY: 0,
        lastFocusedEl: null,
        imageFallbacks: {},

        init() {
            this.$nextTick(() => {
                this.updateRibbonEdges();
                if (typeof ResizeObserver !== 'undefined' && this.$refs.folderRibbon) {
                    this._ribbonObserver = new ResizeObserver(() => this.updateRibbonEdges());
                    this._ribbonObserver.observe(this.$refs.folderRibbon);
                }
            });
        },

        destroy() {
            if (this._ribbonObserver) {
                this._ribbonObserver.disconnect();
            }
        },

        get activeFolder() {
            if (this.activeFolderSlug === 'all') {
                return null;
            }
            return this.folders.find((f) => f.slug === this.activeFolderSlug) || null;
        },

        get folderItems() {
            if (this.activeFolder) {
                return Array.isArray(this.activeFolder.items) ? this.activeFolder.items : [];
            }
            const combined = [];
            for (const folder of this.folders) {
                if (Array.isArray(folder.items)) {
                    for (const item of folder.items) {
                        combined.push(item);
                    }
                }
            }
            return combined;
        },

        get totalFolderItemsCount() {
            return this.folderItems.length;
        },

        get totalPhotosCount() {
            return this.folderItems.filter((item) => !item.is_video).length;
        },

        get totalVideosCount() {
            return this.folderItems.filter((item) => item.is_video).length;
        },

        get filteredItems() {
            const list = this.folderItems;
            if (this.mediaFilter === 'image') {
                return list.filter((item) => !item.is_video);
            }
            if (this.mediaFilter === 'video') {
                return list.filter((item) => item.is_video);
            }
            return list;
        },

        get visibleItems() {
            return this.filteredItems.slice(0, this.visibleLimit);
        },

        get hasMore() {
            return this.visibleLimit < this.filteredItems.length;
        },

        get remainingCount() {
            return Math.max(0, this.filteredItems.length - this.visibleLimit);
        },

        get nextBatchCount() {
            return Math.min(this.perPage, this.remainingCount);
        },

        get currentItem() {
            if (!this.filteredItems.length) {
                return null;
            }
            const safeIndex = Math.max(0, Math.min(this.activeIndex, this.filteredItems.length - 1));
            return this.filteredItems[safeIndex] || null;
        },

        selectFolder(slug) {
            this.activeFolderSlug = slug || 'all';
            this.visibleLimit = this.perPage;
            this.activeIndex = 0;

            if (this.mediaFilter === 'video' && this.totalVideosCount === 0) {
                this.mediaFilter = 'all';
            } else if (this.mediaFilter === 'image' && this.totalPhotosCount === 0) {
                this.mediaFilter = 'all';
            }

            this.$nextTick(() => this.scrollSelectedPillIntoView());
        },

        setMediaFilter(type) {
            this.mediaFilter = type;
            this.visibleLimit = this.perPage;
            this.activeIndex = 0;
        },

        setViewMode(mode) {
            this.viewMode = mode === 'list' ? 'list' : 'grid';
        },

        loadMore() {
            this.visibleLimit = Math.min(this.filteredItems.length, this.visibleLimit + this.perPage);
        },

        showAll() {
            this.visibleLimit = this.filteredItems.length;
        },

        scrollRibbon(direction) {
            const el = this.$refs.folderRibbon;
            if (!el) return;
            el.scrollBy({ left: direction * 280, behavior: 'smooth' });
        },

        updateRibbonEdges() {
            const el = this.$refs.folderRibbon;
            if (!el) return;
            this.canScrollLeft = el.scrollLeft > 4;
            this.canScrollRight = el.scrollLeft + el.clientWidth < el.scrollWidth - 4;
        },

        scrollSelectedPillIntoView() {
            const el = this.$refs.folderRibbon;
            if (!el) return;
            const activePill = el.querySelector('[data-active-folder="true"]');
            if (activePill && typeof activePill.scrollIntoView === 'function') {
                activePill.scrollIntoView({ behavior: 'smooth', inline: 'nearest', block: 'nearest' });
            }
            this.updateRibbonEdges();
        },

        resolveThumb(item) {
            if (!item) return '';
            const key = `thumb_${item.id}`;
            if (this.imageFallbacks[key]) {
                return this.imageFallbacks[key];
            }
            return item.thumb_url || item.full_url || '';
        },

        resolveFull(item) {
            if (!item) return '';
            const key = `full_${item.id}`;
            if (this.imageFallbacks[key]) {
                return this.imageFallbacks[key];
            }
            return item.full_url || item.thumb_url || '';
        },

        handleImageError(item, kind = 'thumb') {
            if (!item) return;
            const key = `${kind}_${item.id}`;
            if (this.imageFallbacks[key]) {
                return;
            }
            const fallback = kind === 'full'
                ? (item.fallback_full_url || item.thumb_url || item.fallback_thumb_url)
                : (item.fallback_thumb_url || null);
            if (fallback) {
                this.imageFallbacks = { ...this.imageFallbacks, [key]: fallback };
            }
        },

        openLightbox(itemId, event) {
            const idx = this.filteredItems.findIndex((i) => i.id === itemId);
            if (idx === -1) return;

            this.lastFocusedEl = event?.currentTarget || document.activeElement;
            this.activeIndex = idx;
            this.resetZoom();
            this.lightboxOpen = true;

            const dialog = this.$refs.lightboxDialog;
            if (dialog && typeof dialog.showModal === 'function' && !dialog.open) {
                dialog.showModal();
            }

            this.$nextTick(() => {
                this.scrollFilmstripToActive();
                if (this.$refs.closeBtn) {
                    this.$refs.closeBtn.focus({ preventScroll: true });
                }
            });
        },

        closeLightbox() {
            const dialog = this.$refs.lightboxDialog;
            if (dialog && dialog.open) {
                dialog.close();
            }
            this.handleDialogClosed();
        },

        handleDialogClosed() {
            this.lightboxOpen = false;
            this.resetZoom();
            const target = this.lastFocusedEl;
            this.lastFocusedEl = null;
            if (target && typeof target.focus === 'function') {
                this.$nextTick(() => target.focus({ preventScroll: true }));
            }
        },

        onBackdropClick(event) {
            if (!('closedBy' in HTMLDialogElement.prototype) && event.target === this.$refs.lightboxDialog) {
                this.closeLightbox();
            }
        },

        nextItem() {
            if (!this.filteredItems.length) return;
            this.activeIndex = (this.activeIndex + 1) % this.filteredItems.length;
            this.resetZoom();
            this.$nextTick(() => this.scrollFilmstripToActive());
        },

        prevItem() {
            if (!this.filteredItems.length) return;
            this.activeIndex = (this.activeIndex - 1 + this.filteredItems.length) % this.filteredItems.length;
            this.resetZoom();
            this.$nextTick(() => this.scrollFilmstripToActive());
        },

        jumpToIndex(idx) {
            if (idx < 0 || idx >= this.filteredItems.length) return;
            this.activeIndex = idx;
            this.resetZoom();
            this.$nextTick(() => this.scrollFilmstripToActive());
        },

        scrollFilmstripToActive() {
            const strip = this.$refs.filmstrip;
            if (!strip) return;
            const activeThumb = strip.querySelector(`[data-thumb-idx="${this.activeIndex}"]`);
            if (activeThumb && typeof activeThumb.scrollIntoView === 'function') {
                activeThumb.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
            }
        },

        zoomIn() {
            if (!this.currentItem || this.currentItem.is_video) return;
            this.zoom = Math.min(3, Number((this.zoom + 0.5).toFixed(2)));
        },

        zoomOut() {
            if (!this.currentItem || this.currentItem.is_video) return;
            const next = Math.max(1, Number((this.zoom - 0.5).toFixed(2)));
            this.zoom = next;
            if (next <= 1) {
                this.panX = 0;
                this.panY = 0;
            }
        },

        resetZoom() {
            this.zoom = 1;
            this.panX = 0;
            this.panY = 0;
            this.isDragging = false;
        },

        toggleDoubleZoom() {
            if (!this.currentItem || this.currentItem.is_video) return;
            if (this.zoom > 1) {
                this.resetZoom();
            } else {
                this.zoom = 2;
            }
        },

        onWheelZoom(event) {
            if (!this.lightboxOpen || !this.currentItem || this.currentItem.is_video) return;
            if (event.deltaY < 0) {
                this.zoomIn();
            } else {
                this.zoomOut();
            }
        },

        startPan(event) {
            if (this.zoom <= 1 || !this.currentItem || this.currentItem.is_video) return;
            this.isDragging = true;
            this.dragStartX = event.clientX;
            this.dragStartY = event.clientY;
            this.originPanX = this.panX;
            this.originPanY = this.panY;
            if (event.currentTarget?.setPointerCapture) {
                try {
                    event.currentTarget.setPointerCapture(event.pointerId);
                } catch {}
            }
        },

        movePan(event) {
            if (!this.isDragging || this.zoom <= 1) return;
            const maxPan = 260 * (this.zoom - 1);
            const rawX = this.originPanX + (event.clientX - this.dragStartX);
            const rawY = this.originPanY + (event.clientY - this.dragStartY);
            this.panX = Math.max(-maxPan, Math.min(maxPan, rawX));
            this.panY = Math.max(-maxPan, Math.min(maxPan, rawY));
        },

        endPan() {
            this.isDragging = false;
        },

        onLightboxKeydown(event) {
            if (!this.lightboxOpen) return;
            if (event.key === 'ArrowRight') {
                event.preventDefault();
                this.nextItem();
            } else if (event.key === 'ArrowLeft') {
                event.preventDefault();
                this.prevItem();
            } else if (event.key === '+' || event.key === '=') {
                event.preventDefault();
                this.zoomIn();
            } else if (event.key === '-') {
                event.preventDefault();
                this.zoomOut();
            } else if (event.key === '0') {
                event.preventDefault();
                this.resetZoom();
            }
        },

        get stageTransformStyle() {
            return `transform: translate3d(${this.panX}px, ${this.panY}px, 0) scale(${this.zoom});`;
        },
    }));
}
