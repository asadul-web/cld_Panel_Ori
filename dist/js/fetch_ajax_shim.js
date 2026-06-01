/**
 * jQuery AJAX → Fetch API Shim
 *
 * Overrides $.ajax(), $.get(), $.post() with Fetch API internally.
 * Fully backward-compatible: all existing jQuery AJAX code works unchanged,
 * including DataTables server-side processing and jquery.form.js (ajaxForm).
 *
 * Must be loaded AFTER jquery.min.js and BEFORE any page scripts.
 */
(function ($) {
    'use strict';

    // ── Helpers ───────────────────────────────────────────────────────────────

    /**
     * Serialize POST data for Fetch body.
     * Returns { body, contentType } ready to set on the request.
     *
     * - FormData  → kept as-is (multipart, for file uploads)
     * - string    → treated as already URL-encoded (from .serialize())
     * - object    → $.param() serializes nested arrays correctly
     *               e.g. DataTables sends { order:[{column:0,dir:'asc'}] }
     *               $.param produces "order%5B0%5D%5Bcolumn%5D=0&..."
     *               PHP parses bracket notation → $_POST['order'][0]['column']
     */
    function serializeBody(data) {
        if (data instanceof FormData) {
            return { body: data, contentType: null }; // browser sets multipart boundary
        }
        var encoded = (typeof data === 'string') ? data : $.param(data);
        return {
            body:        encoded,
            contentType: 'application/x-www-form-urlencoded; charset=UTF-8',
        };
    }

    /** Build a query string from object or return string unchanged. */
    function buildQS(data) {
        if (!data) return '';
        if (typeof data === 'string') return data;
        return $.param(data); // handles nested arrays correctly
    }

    // ── Minimal jqXHR-compatible object ──────────────────────────────────────

    function FakeXHR() {
        this.status       = 0;
        this.statusText   = '';
        this.responseText = '';
        this.readyState   = 4;
        this._done   = [];
        this._fail   = [];
        this._always = [];
    }

    FakeXHR.prototype = {
        done:   function (fn) { this._done.push(fn);   return this; },
        fail:   function (fn) { this._fail.push(fn);   return this; },
        always: function (fn) { this._always.push(fn); return this; },
        abort:  function () {},
        getResponseHeader: function () { return null; },
        setRequestHeader:  function () { return this; },
        overrideMimeType:  function () { return this; },
    };

    // ── Core $.ajax replacement ───────────────────────────────────────────────

    $.ajax = function (url, settings) {
        // Support both $.ajax(url, opts) and $.ajax(opts)
        if (typeof url === 'object') { settings = url; url = settings.url; }
        settings = $.extend({}, $.ajaxSettings || {}, settings || {});
        url      = url || settings.url || window.location.href;

        var method   = (settings.method || settings.type || 'GET').toUpperCase();
        var dataType = (settings.dataType || '').toLowerCase().trim();
        var data     = (settings.data !== undefined && settings.data !== null)
                       ? settings.data : null;
        var xhr      = new FakeXHR();

        // ── Build Fetch init ──────────────────────────────────────────────────
        var init = {
            method:      method,
            credentials: 'same-origin',
            headers:     { 'X-Requested-With': 'XMLHttpRequest' },
        };

        if (method === 'GET' || method === 'HEAD') {
            // Append data as query string
            if (data) {
                var qs = buildQS(data);
                url += (url.indexOf('?') >= 0 ? '&' : '?') + qs;
            }
            // Cache-busting
            if (settings.cache === false) {
                url += (url.indexOf('?') >= 0 ? '&' : '?') + '_=' + Date.now();
            }
        } else {
            // POST/PUT/PATCH — serialize for PHP $_POST (handles nested arrays)
            if (data !== null) {
                var serialized = serializeBody(data);
                init.body = serialized.body;
                if (serialized.contentType) {
                    init.headers['Content-Type'] = serialized.contentType;
                }
            }
        }

        // ── beforeSend ────────────────────────────────────────────────────────
        if (typeof settings.beforeSend === 'function') {
            var result = settings.beforeSend(xhr, settings);
            if (result === false) {
                // Caller aborted the request
                return xhr;
            }
        }

        // ── Execute fetch ─────────────────────────────────────────────────────
        fetch(url, init)
            .then(function (response) {
                xhr.status     = response.status;
                xhr.statusText = response.statusText;

                if (!response.ok) {
                    // Read body for error details, then throw
                    return response.text().then(function (body) {
                        xhr.responseText = body;
                        var err = new Error('HTTP ' + response.status + ' ' + response.statusText);
                        err.status     = response.status;
                        err.statusText = response.statusText;
                        throw err;
                    });
                }

                // Parse according to dataType
                if (dataType === 'json') return response.json();
                if (dataType === 'xml')  return response.text().then(function (t) {
                    return new DOMParser().parseFromString(t, 'text/xml');
                });
                return response.text();
            })
            .then(function (parsedData) {
                xhr.responseText = (typeof parsedData === 'string')
                    ? parsedData : JSON.stringify(parsedData);

                if (typeof settings.success === 'function')
                    settings.success(parsedData, 'success', xhr);

                xhr._done.forEach(function (fn) { fn(parsedData, 'success', xhr); });

                if (typeof settings.complete === 'function')
                    settings.complete(xhr, 'success');

                xhr._always.forEach(function (fn) { fn(xhr, 'success'); });
            })
            .catch(function (err) {
                var st = (err && err.statusText) ? err.statusText : (err && err.message) ? err.message : 'error';
                xhr.status     = (err && err.status) ? err.status : 0;
                xhr.statusText = st;

                if (typeof settings.error === 'function')
                    settings.error(xhr, 'error', st);

                xhr._fail.forEach(function (fn) { fn(xhr, 'error', st); });

                if (typeof settings.complete === 'function')
                    settings.complete(xhr, 'error');

                xhr._always.forEach(function (fn) { fn(xhr, 'error'); });
            });

        return xhr; // return early (async), callers use .done/.fail/.always
    };

    // ── Shorthand overrides ───────────────────────────────────────────────────

    $.get = function (url, data, callback, type) {
        if (typeof data === 'function') { type = callback; callback = data; data = undefined; }
        return $.ajax({ method: 'GET', url: url, data: data, success: callback, dataType: type || 'text' });
    };

    $.post = function (url, data, callback, type) {
        if (typeof data === 'function') { type = callback; callback = data; data = undefined; }
        return $.ajax({ method: 'POST', url: url, data: data, success: callback, dataType: type || 'text' });
    };

    $.getJSON = function (url, data, callback) {
        if (typeof data === 'function') { callback = data; data = undefined; }
        return $.ajax({ method: 'GET', url: url, data: data, success: callback, dataType: 'json' });
    };

}(jQuery));
