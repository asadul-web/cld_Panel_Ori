/**
 * VPN Panel — Fetch API Utility
 * Drop-in replacement for jQuery $.ajax() calls.
 * Compatible with the PHP backend (JSON responses: {response, msg}).
 */

// ─── Configuration ────────────────────────────────────────────────────────────

const Api = (() => {

    // Base URL — reads from a <meta name="base-url"> tag set by Smarty,
    // or falls back to the current origin.
    const BASE_URL = (() => {
        const meta = document.querySelector('meta[name="base-url"]');
        return meta ? meta.content : window.location.origin + '/';
    })();

    // Auth token — reads from a <meta name="api-token"> tag (set to {$firenet_encrypt}).
    // Include as Authorization header only when your endpoint requires it.
    const AUTH_TOKEN = (() => {
        const meta = document.querySelector('meta[name="api-token"]');
        return meta ? meta.content : null;
    })();

    // ─── Default headers ──────────────────────────────────────────────────────

    function buildHeaders(extra = {}) {
        const headers = {
            'X-Requested-With': 'XMLHttpRequest', // marks it as AJAX for PHP
            ...extra,
        };
        if (AUTH_TOKEN) {
            headers['Authorization'] = 'Bearer ' + AUTH_TOKEN;
        }
        return headers;
    }

    // ─── Loading state helpers ────────────────────────────────────────────────

    /**
     * Show a loading overlay on a button or element.
     * @param {HTMLElement|null} el  — button or spinner container
     */
    function showLoading(el) {
        if (!el) return;
        el.dataset.originalText = el.innerHTML;
        el.disabled = true;
        el.innerHTML = '<span class="spinner-border spinner-border-sm" role="status"></span> Loading...';
    }

    /**
     * Restore the element after the request completes.
     * @param {HTMLElement|null} el
     */
    function hideLoading(el) {
        if (!el) return;
        el.disabled = false;
        el.innerHTML = el.dataset.originalText || el.innerHTML;
    }

    // ─── Core request function ────────────────────────────────────────────────

    /**
     * Make an HTTP request using the Fetch API.
     *
     * @param {string}  endpoint  — relative or absolute URL
     * @param {object}  options
     * @param {string}  [options.method='GET']
     * @param {object}  [options.body]          — key/value pairs (POST data)
     * @param {object}  [options.headers]       — extra request headers
     * @param {HTMLElement} [options.loadingEl] — button/element to show loading on
     * @param {number}  [options.timeout=15000] — ms before aborting
     * @returns {Promise<object>}  parsed JSON response
     */
    async function request(endpoint, options = {}) {
        const {
            method = 'GET',
            body = null,
            headers: extraHeaders = {},
            loadingEl = null,
            timeout = 15000,
        } = options;

        // Resolve URL (relative to base)
        const url = endpoint.startsWith('http') ? endpoint : BASE_URL + endpoint;

        // Build fetch init object
        const init = {
            method: method.toUpperCase(),
            headers: buildHeaders(extraHeaders),
            credentials: 'same-origin', // send cookies (session)
        };

        // POST body — encode as FormData (PHP reads $_POST normally)
        if (body && init.method !== 'GET') {
            const fd = new FormData();
            Object.entries(body).forEach(([key, value]) => fd.append(key, value));
            init.body = fd;
        }

        // AbortController for timeout
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), timeout);
        init.signal = controller.signal;

        showLoading(loadingEl);

        try {
            const response = await fetch(url, init);

            clearTimeout(timer);

            // HTTP-level error (4xx, 5xx) — throw before trying to parse JSON
            if (!response.ok) {
                throw new ApiError(
                    'HTTP ' + response.status + ' — ' + response.statusText,
                    response.status
                );
            }

            // Parse JSON
            const data = await response.json();

            // App-level error — backend returns {response: 0, msg: "..."}
            if (typeof data.response !== 'undefined' && data.response === 0) {
                throw new ApiError(data.msg || 'Server returned an error.', 0);
            }

            return data;

        } catch (err) {
            clearTimeout(timer);

            // Timeout
            if (err.name === 'AbortError') {
                throw new ApiError('Request timed out. Please try again.', 408);
            }

            // JSON parse failure
            if (err instanceof SyntaxError) {
                throw new ApiError('Invalid response from server (not JSON).', 0);
            }

            throw err; // re-throw ApiError or unknown errors

        } finally {
            hideLoading(loadingEl);
        }
    }

    // ─── Convenience methods ──────────────────────────────────────────────────

    /**
     * GET request.
     * @param {string} endpoint
     * @param {object} [params]   — query string parameters
     * @param {object} [options]
     */
    async function get(endpoint, params = {}, options = {}) {
        const qs = new URLSearchParams(params).toString();
        const url = qs ? endpoint + '?' + qs : endpoint;
        return request(url, { ...options, method: 'GET' });
    }

    /**
     * POST request.
     * @param {string} endpoint
     * @param {object} body       — form fields
     * @param {object} [options]
     */
    async function post(endpoint, body = {}, options = {}) {
        return request(endpoint, { ...options, method: 'POST', body });
    }

    // ─── Custom error class ───────────────────────────────────────────────────

    class ApiError extends Error {
        constructor(message, statusCode = 0) {
            super(message);
            this.name = 'ApiError';
            this.statusCode = statusCode;
        }
    }

    // ─── Public API ───────────────────────────────────────────────────────────

    return { get, post, request, showLoading, hideLoading, ApiError, BASE_URL };

})();
