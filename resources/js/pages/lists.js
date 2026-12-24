import {orders, catalog} from '../services/api.js'
import {pager} from '../utils/pager.js'
import {money, dateText} from '../utils/billing.js'

export function historyPage() {
    let selected = ''
    return {
        money, dateText, email:'', searched:false, receipt:null, detailError:'', fetching:false,
        list:pager(params => orders.history({...params, email:selected})),
        search() {
            selected = this.email.trim().toLowerCase()
            this.searched = true
            this.detailError = ''
            this.list.load()
        },
        async view(id) {
            this.fetching = true
            this.detailError = ''
            try {
                this.receipt = (await orders.detail(id)).data
                this.$nextTick(() => this.$refs.receipt.showModal())
            } catch (e) { this.detailError = e.message }
            finally { this.fetching = false }
        },
    }
}

export function inventoryPage() {
    let filter = '', search = ''
    return {
        money, query:'', filter:'',
        list:pager(params => catalog({...params,search}, filter)),
        init() {
            this.apply(new URLSearchParams(location.search).get('filter') === 'low' ? 'low' : '')
        },
        apply(value) {
            filter = this.filter = value
            search = this.query.trim()
            this.list.load()
        },
    }
}
