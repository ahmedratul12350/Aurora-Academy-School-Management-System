/* Browser requests use the same REST API as Postman. Login tokens stay in an HttpOnly cookie. */
window.SchoolAPI = {
    csrf: '',
    changeKey: 'school:data-changed:' + new URL('.', document.baseURI).pathname,
    url(route, params = {}) {
        const url = new URL('api/index.php', document.baseURI);
        url.searchParams.set('route', route);
        Object.entries(params).forEach(([key, value]) => {
            if (value !== '' && value !== null && value !== undefined) url.searchParams.set(key, value);
        });
        return url.href;
    },
    async request(route, method = 'GET', data = null, params = {}) {
        if (method !== 'GET' && !this.csrf) {
            const token = await this.request('auth/csrf');
            this.csrf = token.data.csrf_token;
        }
        const headers = { 'Accept': 'application/json', 'X-Client': 'web' };
        const multipart = data instanceof FormData;
        if (method !== 'GET') headers['X-CSRF-Token'] = this.csrf;
        if (data !== null && !multipart) headers['Content-Type'] = 'application/json';
        const response = await fetch(this.url(route, params), {
            method, credentials: 'same-origin', cache: 'no-store', headers,
            body: data === null ? undefined : multipart ? data : JSON.stringify(data)
        });
        let result;
        try { result = await response.json(); }
        catch { throw new Error('The API did not return JSON. Start Apache and MySQL, and open the PHP project through localhost.'); }
        if (!response.ok || !result.success) {
            const error = new Error(result.message || 'The request failed.');
            error.status = response.status;
            error.fields = result.errors || {};
            throw error;
        }
        if (!['GET', 'HEAD', 'OPTIONS'].includes(method)) {
            // Only an invalidation signal is shared; records always come from PHP/MySQL.
            const detail = { entity: route.split('/')[0], at: Date.now() };
            window.dispatchEvent(new CustomEvent('school:data-changed', { detail }));
            try { localStorage.setItem(this.changeKey, JSON.stringify({ ...detail, nonce: Math.random() })); }
            catch { /* Polling and focus refresh still work when storage is disabled. */ }
        }
        return result;
    }
};
