/**
 * Lightweight API helpers (fetch wrapper)
 */

(function () {
    async function parseJsonSafe(response) {
        const text = await response.text();
        try {
            return text ? JSON.parse(text) : null;
        } catch (e) {
            return { success: false, error: text || 'Invalid JSON response' };
        }
    }

    async function request(url, options = {}) {
        const resp = await fetch(url, {
            credentials: 'same-origin',
            ...options
        });

        const data = await parseJsonSafe(resp);

        if (!resp.ok) {
            const err = new Error((data && data.error) || `HTTP ${resp.status}`);
            err.status = resp.status;
            err.data = data;
            throw err;
        }

        return data;
    }

    function get(url) {
        return request(url, { method: 'GET' });
    }

    function postForm(url, formData) {
        return request(url, { method: 'POST', body: formData });
    }

    function postJson(url, payload) {
        return request(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
    }

    window.api = { request, get, postForm, postJson };
})();
