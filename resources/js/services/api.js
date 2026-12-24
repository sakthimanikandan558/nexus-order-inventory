export async function api(path, params = {}, payload) {
    const url = new URL('/api/' + path, window.location.origin)
    for (const [key, value] of Object.entries(params)) {
        if (value !== '' && value != null) url.searchParams.set(key, value)
    }
    const response = await fetch(url, {
        method: payload ? 'POST' : 'GET',
        headers: { Accept: 'application/json', ...(payload && {'Content-Type':'application/json'}) },
        body: payload ? JSON.stringify(payload) : undefined,
        cache: 'no-store',
    })
    const result = await response.json()
    if (!response.ok || result.success !== true) {
        const reason = Object.values(result.errors || {}).flat().join(' ')
        throw Object.assign(new Error(reason || result.message || 'Request failed.'), {status: response.status})
    }
    return result
}

export const orders = {
    history: params => api('orders/history', params),
    detail: id => api('orders/' + id),
    create: payload => api('orders', {}, payload),
}
export const lookup = email => api('customers/lookup', {email})
export const catalog = (params, filter = '') => api(
    filter === 'low' ? 'products/low-stock' : 'products',
    {...params, ...(filter === 'out' && {out_of_stock: 1})}
)
