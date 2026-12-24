// Each list owns its request counter so slower responses cannot replace newer results.
export function pager(fetchPage, size = 5) {
    return {
        rows: [], meta: {}, size, page: 1, last: 1, total: 0, from: 0, to: 0,
        busy: false, error: '', sequence: 0,
        get numbers() {
            const start = Math.max(1, Math.min(this.page - 2, this.last - 4))
            return Array.from({length: Math.min(5, this.last)}, (_, i) => start + i)
        },
        reset() {
            ++this.sequence
            Object.assign(this, {rows: [], meta: {}, page: 1, last: 1, total: 0, from: 0, to: 0, busy: false, error: ''})
        },
        async load(target = 1) {
            const current = ++this.sequence
            this.busy = true
            this.error = ''
            this.rows = []
            this.meta = {}
            this.total = 0
            try {
                let page = Math.max(1, Number(target) || 1)
                while (true) {
                    const {data, meta} = await fetchPage({page, per_page: Number(this.size)})
                    if (current !== this.sequence) return
                    const p = meta.pagination
                    const last = Math.max(1, Number(p.last_page))
                    if (page > last) { page = last; continue }
                    Object.assign(this, {rows: data, meta, page: Number(p.current_page), last,
                        total: Number(p.total), from: p.from || 0, to: p.to || 0})
                    return
                }
            } catch (error) {
                if (current === this.sequence) {
                    this.page = 1
                    this.last = 1
                    this.error = error.status === 404 ? 'No customer found for this email.' : error.message
                }
            } finally {
                if (current === this.sequence) this.busy = false
            }
        },
    }
}
