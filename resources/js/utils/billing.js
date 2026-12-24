export const money = amount => new Intl.NumberFormat('en-IN', {style:'currency',currency:'INR'}).format(amount)
export const dateText = stamp => new Date(stamp).toLocaleString('en-IN', {dateStyle:'medium',timeStyle:'short'})
export function minor(value) {
    const [whole, fraction = ''] = String(value).split('.')
    return BigInt(whole || 0) * 100n + BigInt(fraction.padEnd(2, '0'))
}
export function decimal(n) {
    return (n / 100n) + '.' + String(n % 100n).padStart(2, '0')
}
export function line(product) {
    const base = minor(product.unit_price) * BigInt(product.quantity)
    const tax = (base * minor(product.tax_percentage) + 5000n) / 10000n
    return {base, tax, total: base + tax}
}
export function bill(items) {
    let base = 0n, tax = 0n
    for (const item of items) {
        const amounts = line(item)
        base += amounts.base
        tax += amounts.tax
    }
    return {base, tax, total:base + tax}
}
