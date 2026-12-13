/**
 * Cliente Fetch API centralizado para HelpDesk ESPEU.
 * Toda comunicación con la API REST usa JSON exclusivamente.
 */
window.HelpDeskApi = (() => {
    const getBasePath = () => {
        const meta = document.querySelector('meta[name="app-base"]');
        return meta ? meta.getAttribute('content').replace(/\/$/, '') : '';
    };

    const buildUrl = (endpoint) => {
        const clean = endpoint.startsWith('/') ? endpoint : `/${endpoint}`;
        return `${getBasePath()}/api${clean}`;
    };

    const request = async (endpoint, options = {}) => {
        const headers = {
            'Accept': 'application/json',
            ...(options.headers || {}),
        };

        const config = {
            method: options.method || 'GET',
            credentials: 'same-origin',
            headers,
        };

        if (options.body !== undefined) {
            headers['Content-Type'] = 'application/json';
            config.body = typeof options.body === 'string'
                ? options.body
                : JSON.stringify(options.body);
        }

        const response = await fetch(buildUrl(endpoint), config);
        const contentType = response.headers.get('content-type') || '';

        let payload = null;
        if (contentType.includes('application/json')) {
            payload = await response.json();
        } else {
            const text = await response.text();
            throw new Error(`Respuesta inesperada del servidor (${response.status}): ${text.slice(0, 120)}`);
        }

        if (!response.ok || (payload && payload.ok === false)) {
            if (response.status === 401 && !endpoint.startsWith('/auth/login')) {
                window.location.href = `${getBasePath()}/login.php`;
            }
            const err = new Error(payload?.message || `Error HTTP ${response.status}`);
            err.status = response.status;
            err.errors = payload?.errors || {};
            throw err;
        }

        return payload;
    };

    return {
        basePath: getBasePath,
        apiUrl: buildUrl,
        get: (endpoint) => request(endpoint, { method: 'GET' }),
        post: (endpoint, body) => request(endpoint, { method: 'POST', body }),
        put: (endpoint, body) => request(endpoint, { method: 'PUT', body }),
        patch: (endpoint, body) => request(endpoint, { method: 'PATCH', body }),
        del: (endpoint) => request(endpoint, { method: 'DELETE' }),
    };
})();
