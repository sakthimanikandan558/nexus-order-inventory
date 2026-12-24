import {lookup, orders, catalog} from '../services/api.js'
import {pager} from '../utils/pager.js'
import {money, bill, minor, decimal, line, dateText} from '../utils/billing.js'

export function checkout() {
    let query = '', lookupId = 0, timer
    return {
        money, dateText, email:'', name:'', state:'idle', cart:[], cash:'', saving:false,
        receipt:null, notice:'', error:'', search:'', uncertain:false,
        list:pager(params => catalog({...params,search:query})),
        alerts:pager(params => catalog(params,'low')),
        init() { this.list.load(); this.alerts.load() },
        find() { query = this.search.trim(); this.list.load() },
        identify() {
            const id = ++lookupId
            clearTimeout(timer)
            this.name = ''
            this.state = 'idle'
            if (!this.email.trim() || !this.$refs.email.validity.valid) return
            this.state = 'checking'
            timer = setTimeout(async () => {
                try {
                    const result = await lookup(this.email.trim())
                    if (id !== lookupId) return
                    this.name = result.data?.name || ''
                    this.state = result.data ? 'found' : 'new'
                } catch { if (id === lookupId) this.state = 'failed' }
            }, 350)
        },
        limit(p) { return Math.min(p.stock_on_hand, 1000000) },
        available(p) {
            const current = this.cart.find(x => x.id === p.id)
            return (current?.quantity || 0) < this.limit(p) && (!!current || this.cart.length < 100)
        },
        add(p) {
            if (!this.available(p)) return
            const current = this.cart.find(x => x.id === p.id)
            if (current) {Object.assign(current,p); current.quantity++}
            else this.cart.push({...p,quantity:1})
            this.error = ''
        },
        change(p, value) {
            p.quantity = Math.min(this.limit(p),Math.max(1, Math.floor(Number(value)||1)))
        },
        lineTotal(p) {return money(decimal(line(p).total))},
        get totals() { return bill(this.cart) },
        get validCash() { return /^\d{1,12}(\.\d{1,2})?$/.test(this.cash) },
        get changeDue() { return (this.validCash ? minor(this.cash) : 0n) - this.totals.total },
        get canPay() {
            return !this.saving && !this.uncertain && ['found','new'].includes(this.state)
                && this.name.trim() && this.cart.length && this.validCash && this.changeDue >= 0n
        },
        format(n) {return money(decimal(n))},
        async save() {
            if (!this.canPay) return
            this.saving = true
            this.error = ''
            this.notice = ''
            try {
                const result = await orders.create({
                    customer_email:this.email.trim(), customer_name:this.name.trim(),
                    amount_received:this.cash,
                    items:this.cart.map(({id,quantity})=>({product_id:id,quantity})),
                })
                this.receipt = result.data
                this.notice = result.meta?.confirmation_queued ? 'Confirmation queued.' : 'Order saved. Confirmation could not be queued.'
                this.cart = []
                this.cash = this.name = this.email = this.search = query = ''
                this.state = 'idle'
                this.list.load()
                this.alerts.load()
                this.$nextTick(() => this.$refs.receipt.showModal())
            } catch (e) {
                if (e.status === 409) {
                    this.list.load(this.list.page)
                    this.alerts.load()
                    this.error = e.message + ' Reduce the quantity or remove the item and add it again.'
                } else if (!e.status || e.status >= 500) {
                    this.uncertain = true
                    this.error = 'Order status unknown. Check Order History in a new tab before starting another sale.'
                } else this.error = e.message
            } finally { this.saving = false }
        },
    }
}
