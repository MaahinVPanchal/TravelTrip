export function pageUrl(page, parameters = {}) {
    return '?' + new URLSearchParams({ page, ...parameters });
}

export function checkoutUrl(bookingId) {
    const backend = import.meta.env.DEV ? '/index.php' : '../../backend/index.php';
    return backend + pageUrl('checkout', bookingId ? { id: bookingId } : {});
}

export async function request(params, options = {}) {
    const endpoint = import.meta.env.DEV ? '/api.php' : '../../backend/api.php';
    const response = await fetch(endpoint + '?' + params, options);
    if (!response.headers.get('content-type')?.includes('application/json')) {
        throw new Error('The PHP API did not return JSON. Check the Apache server and project path.');
    }
    const data = await response.json();
    if (!data.page && !data.redirect && data.error) {
        throw new Error(data.error);
    }
    return data;
}

export function money(amount) {
    return new Intl.NumberFormat('en-IN', {
        style: 'currency', currency: 'INR', maximumFractionDigits: 0,
    }).format(amount);
}
