export default function invoicePicker(url, initialId) {
    return {
        selected: String(initialId ?? ''),
        current: null,
        items: [],
        query: '',
        page: 1,
        loading: false,
        error: false,
        more: false,
        requestId: 0,

        init() {
            this.load();
        },
        get choices() {
            if (!this.selected || this.items.some(item => String(item.id) === this.selected)) {
                return this.items;
            }
            const pinned = String(this.current?.id) === this.selected ? this.current : { id: this.selected };
            return [pinned, ...this.items];
        },
        label(item) {
            const code = item.code || '#' + item.id;
            return item.total_amount == null ? code : code + ' — ' + Number(item.total_amount).toLocaleString('vi-VN', { maximumFractionDigits: 0 });
        },
        search(value) {
            this.query = value.trim();
            this.page = 1;
            this.load();
        },
        async load() {
            const id = ++this.requestId;
            this.loading = true;
            this.error = false;
            const params = new URLSearchParams({ q: this.query, page: this.page, selected: this.page === 1 ? this.selected : '' });
            try {
                const response = await fetch(url + '?' + params, { headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error();
                const data = await response.json();
                if (id !== this.requestId) return;
                if (this.page === 1) this.current = data.selected;
                this.items = this.page === 1 ? data.options : [...this.items, ...data.options];
                this.more = data.more;
                this.page++;
            } catch {
                if (id === this.requestId) this.error = true;
            } finally {
                if (id === this.requestId) this.loading = false;
            }
        },
    };
}
