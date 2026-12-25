import test from 'node:test'
import assert from 'node:assert/strict'
import {pager} from '../../resources/js/utils/pager.js'
import {bill,decimal} from '../../resources/js/utils/billing.js'
import {inventoryPage, historyPage} from '../../resources/js/pages/lists.js'
import {checkout} from '../../resources/js/pages/checkout.js'
const response=(page,size,total)=>({data:Array.from({length:Math.max(0,Math.min(size,total-(page-1)*size))},(_,i)=>i+(page-1)*size+1),meta:{pagination:{current_page:page,total,last_page:Math.max(1,Math.ceil(total/size)),from:total?(page-1)*size+1:null,to:Math.min(page*size,total)}}})
test('page range, page size, shrinking total and empty list', async()=>{
 let total=43
 const list=pager(({page,per_page})=>response(page,per_page,total))
 await list.load(9)
 assert.deepEqual(list.rows,[41,42,43])
 assert.deepEqual(list.numbers,[5,6,7,8,9])
 total=17
 await list.load(9)
 assert.equal(list.page,4)
 list.size=10
 await list.load()
 assert.equal(list.page,1)
 assert.equal(list.last,2)
 total=0
 await list.load(2)
 assert.equal(list.total,0)
 assert.deepEqual(list.rows,[])
})
test('late responses cannot overwrite new results',async()=>{
 let finish
 const list=pager(({page})=>page===1?new Promise(resolve=>finish=resolve):response(2,5,11))
 const first=list.load()
 await list.load(2)
 finish(response(1,5,20))
 await first
 assert.equal(list.page,2)
 assert.equal(list.total,11)
})
test('checkout and half-paise rounding',()=>{
 const result=bill([{quantity:2,unit_price:'50.00',tax_percentage:'8.00'},{quantity:5,unit_price:'10',tax_percentage:'8'}])
 assert.equal(decimal(result.total),'162.00')
 assert.equal(bill([{quantity:1,unit_price:'0.10',tax_percentage:'5'}]).tax,1n)
})
test('server filters and history search persist on subsequent pages',async()=>{
 global.window={location:{origin:'http://localhost'}}
 let url
 global.fetch=async u=>{url=u;return {ok:true,json:async()=>({success:true,...response(+u.searchParams.get('page'),5,18)})}}
 const inv=inventoryPage()
 inv.query='abc'
 inv.apply('out')
 await inv.list.load(2)
 assert.equal(url.searchParams.get('out_of_stock'),'1')
 assert.equal(url.searchParams.get('search'),'abc')
 assert.equal(url.searchParams.get('page'),'2')
 inv.apply('low')
 assert.equal(url.pathname,'/api/products/low-stock')
 assert.equal(url.searchParams.get('available_only'), '1')
 assert.equal(url.searchParams.get('page'),'1')
 const h=historyPage()
 h.email='a+b@example.com'
 h.search()
 await h.list.load(3)
 assert.equal(url.searchParams.get('email'),h.email)
 assert.equal(url.pathname,'/api/orders/history')
})
test('cart merges quantities, retains items after stock conflict and blocks duplicate submits',async()=>{
 const c=checkout()
 const p={id:3,unit_price:'50.00',tax_percentage:'8.00',stock_on_hand:2}
 c.add(p);c.add(p);c.add(p)
 assert.equal(c.cart[0].quantity,2)
 c.state='found';c.name='Thomas';c.cash='120'
 assert.equal(c.changeDue,1200n)
 let posts=0
 global.window={location:{origin:'http://localhost'}}
 global.fetch=async(u,opts)=>{
   if(opts.method==='POST')posts++
   return {ok:false,status:409,json:async()=>({success:false,errors:{items:['Low stock']}})}
 }
 await Promise.all([c.save(),c.save()])
 assert.equal(posts,1)
 assert.equal(c.cart.length,1)
 assert.match(c.error,/Low stock/)
})
