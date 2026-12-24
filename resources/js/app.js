import Alpine from 'alpinejs'
import { checkout } from './pages/checkout.js'
import { historyPage, inventoryPage } from './pages/lists.js'

window.Alpine = Alpine
Alpine.data('checkout', checkout)
Alpine.data('historyPage', historyPage)
Alpine.data('inventoryPage', inventoryPage)
Alpine.start()
