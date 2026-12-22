document.addEventListener('alpine:init', () => {
    window.Alpine.data('rdmClientTable', (config = {}) => ({
        page: 1,
        perPage: 20,
        category: config.initialCategory ?? 'all',
        keyword: config.initialKeyword ?? '',
        items: Array.isArray(config.items) ? config.items : [],
        totalRows: typeof config.totalRows === 'number' ? config.totalRows : 0,
        hasFilter: Boolean(config.hasFilter),
        hasCategory: Boolean(config.hasCategory),

        init() {
            this.$watch('category', () => {
                this.page = 1;
            });
            this.$watch('keyword', () => {
                this.page = 1;
            });
            this.$watch('perPage', () => {
                this.page = 1;
            });
        },

        filteredIndices() {
            if (! this.hasFilter) {
                return Array.from({ length: this.totalRows }, (_, idx) => idx);
            }

            const q = this.keyword.trim().toLowerCase();
            const indices = [];

            for (let i = 0; i < this.items.length; i++) {
                const item = this.items[i];
                if (this.hasCategory) {
                    const catOk = this.category === 'all' || this.category === item.group;
                    const textOk = q === '' || (item.text ?? '').includes(q);
                    if (catOk && textOk) {
                        indices.push(i);
                    }
                } else {
                    const text = typeof item === 'string' ? item : (item.text ?? '');
                    if (q === '' || text.includes(q)) {
                        indices.push(i);
                    }
                }
            }

            return indices;
        },

        get hasMatch() {
            return this.filteredIndices().length > 0;
        },

        get totalFiltered() {
            return this.filteredIndices().length;
        },

        get totalPages() {
            return Math.max(1, Math.ceil(this.totalFiltered / this.perPage));
        },

        get currentPage() {
            return Math.min(this.page, this.totalPages);
        },

        get pageStart() {
            return this.totalFiltered === 0 ? 0 : (this.currentPage - 1) * this.perPage + 1;
        },

        get pageEnd() {
            return Math.min(this.currentPage * this.perPage, this.totalFiltered);
        },

        get visibleIndexSet() {
            const list = this.filteredIndices();
            const start = (this.currentPage - 1) * this.perPage;

            return new Set(list.slice(start, start + this.perPage));
        },

        isRowVisible(index) {
            return this.visibleIndexSet.has(index);
        },

        get pageNumbers() {
            const total = this.totalPages;
            const current = this.currentPage;

            if (total <= 7) {
                return Array.from({ length: total }, (_, idx) => idx + 1);
            }

            const start = Math.max(2, Math.min(current - 1, total - 3));
            const end = Math.min(total - 1, Math.max(current + 1, 4));
            const pages = [1];

            if (start > 2) {
                pages.push(null);
            }
            for (let p = start; p <= end; p++) {
                pages.push(p);
            }
            if (end < total - 1) {
                pages.push(null);
            }
            pages.push(total);

            return pages;
        },
    }));
});
