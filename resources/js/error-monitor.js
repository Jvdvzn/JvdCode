/*
 * Frontend error reporting.
 *
 * Captures uncaught exceptions, unhandled promise rejections and failed
 * fetch/XHR calls, then posts a sanitised payload to /monitoring/frontend.
 * The server re-validates and sanitises everything; this file only decides
 * what is worth reporting.
 *
 * Rules of the road:
 *  - never throw, never change application behaviour;
 *  - never report our own ingestion request (infinite loop);
 *  - at most two reports per distinct message per page view, twenty total;
 *  - ignore browser-extension noise.
 */

const ENDPOINT = '/monitoring/frontend';
const MAX_REPORTS = 20;
const MAX_PER_KEY = 2;
const MAX_MESSAGE = 1500;
const MAX_STACK = 4000;

const counts = new Map();
let sent = 0;
let installed = false;

function csrfToken() {
    return (
        document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ||
        window.akCsrf ||
        ''
    );
}

function truncate(value, limit) {
    if (typeof value !== 'string') {
        return value ?? null;
    }

    return value.length > limit ? `${value.slice(0, limit)}…` : value;
}

function isExtensionUrl(value) {
    return typeof value === 'string' && /^(chrome|moz|safari|safari-web)-extension:|^chrome:\/\//i.test(value);
}

function isNoise(message) {
    if (!message) return true;

    return (
        /ResizeObserver loop/i.test(message) ||
        /Script error\.?$/i.test(message) ||
        /error-monitor/i.test(message)
    );
}

function report(payload) {
    try {
        if (installed === false || sent >= MAX_REPORTS) return;
        if (!payload || !payload.message || isNoise(payload.message)) return;
        if (isExtensionUrl(payload.file) || isExtensionUrl(payload.stack)) return;

        const key = `${payload.type}|${payload.message}|${payload.http_status || ''}`;
        const count = counts.get(key) || 0;

        if (count >= MAX_PER_KEY) return;

        counts.set(key, count + 1);
        sent += 1;

        const body = JSON.stringify({
            type: payload.type || 'error',
            message: truncate(payload.message, MAX_MESSAGE),
            name: truncate(payload.name, 120),
            file: truncate(payload.file, 500),
            line: Number.isFinite(payload.line) ? payload.line : null,
            stack: truncate(payload.stack, MAX_STACK),
            severity: payload.severity || 'error',
            page: window.location.href,
            request_url: truncate(payload.request_url, 500),
            method: payload.method || null,
            http_status: payload.http_status || null,
        });

        const token = csrfToken();

        fetch(ENDPOINT, {
            method: 'POST',
            credentials: 'same-origin',
            keepalive: true,
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': token,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body,
        }).catch(() => {});
    } catch {
        // A monitoring failure must never surface to the visitor.
    }
}

function handleErrorEvent(event) {
    const target = event.target;

    // Resource failures (img/script/link) do not bubble; capture phase only.
    if (target && target !== window && target.tagName) {
        const url = target.currentSrc || target.src || target.href;

        report({
            type: 'resource',
            message: `Failed to load ${String(target.tagName).toLowerCase()} ${truncate(url, 300)}`,
            file: url,
            severity: 'warning',
        });

        return;
    }

    const error = event.error;

    report({
        type: 'error',
        message: (error && error.message) || event.message || 'Unknown JavaScript error',
        name: (error && error.name) || null,
        file: event.filename || (error && error.fileName) || null,
        line: event.lineno || (error && error.lineNumber) || null,
        stack: (error && error.stack) || null,
        severity: 'error',
    });
}

function handleRejection(event) {
    const reason = event.reason;

    if (reason instanceof Error) {
        report({
            type: 'unhandledrejection',
            message: reason.message || 'Unhandled promise rejection',
            name: reason.name,
            stack: reason.stack || null,
            severity: 'error',
        });

        return;
    }

    let message = 'Unhandled promise rejection';

    if (typeof reason === 'string') {
        message = reason;
    } else if (reason && typeof reason === 'object') {
        try {
            message = JSON.stringify(reason).slice(0, 500);
        } catch {
            message = String(reason);
        }
    } else if (reason !== undefined) {
        message = String(reason);
    }

    report({ type: 'unhandledrejection', message, severity: 'warning' });
}

function installFetchMonitor() {
    if (typeof window.fetch !== 'function') return;

    const originalFetch = window.fetch;

    window.fetch = function monitoredFetch(input, init) {
        const url = typeof input === 'string' ? input : input && input.url ? input.url : '';
        const method = (init && init.method) || (input && input.method) || 'GET';

        // Never monitor the ingestion call itself.
        if (url.includes(ENDPOINT)) {
            return originalFetch.apply(this, arguments);
        }

        return originalFetch
            .apply(this, arguments)
            .then((response) => {
                try {
                    if (response && response.status >= 400) {
                        report({
                            type: 'http',
                            message: `Fetch failed: ${method} ${truncate(url, 300)} → HTTP ${response.status}`,
                            request_url: url,
                            method,
                            http_status: response.status,
                            severity: response.status >= 500 ? 'critical' : 'warning',
                        });
                    }
                } catch {
                    /* ignore */
                }

                return response;
            })
            .catch((error) => {
                try {
                    report({
                        type: 'http',
                        message: `Network error: ${method} ${truncate(url, 300)}`,
                        request_url: url,
                        method,
                        severity: 'error',
                    });
                } catch {
                    /* ignore */
                }

                throw error;
            });
    };
}

function installXhrMonitor() {
    if (typeof XMLHttpRequest === 'undefined') return;

    const originalOpen = XMLHttpRequest.prototype.open;
    const originalSend = XMLHttpRequest.prototype.send;

    XMLHttpRequest.prototype.open = function monitoredOpen(method, url) {
        try {
            this.__akMonitor = { method: String(method || 'GET'), url: String(url || '') };
        } catch {
            /* ignore */
        }

        return originalOpen.apply(this, arguments);
    };

    XMLHttpRequest.prototype.send = function monitoredSend() {
        try {
            const meta = this.__akMonitor;

            if (meta && !meta.url.includes(ENDPOINT)) {
                this.addEventListener('loadend', () => {
                    try {
                        if (this.status >= 400) {
                            report({
                                type: 'http',
                                message: `XHR failed: ${meta.method} ${truncate(meta.url, 300)} → HTTP ${this.status}`,
                                request_url: meta.url,
                                method: meta.method,
                                http_status: this.status,
                                severity: this.status >= 500 ? 'critical' : 'warning',
                            });
                        }
                    } catch {
                        /* ignore */
                    }
                });

                this.addEventListener('error', () => {
                    report({
                        type: 'http',
                        message: `Network error: ${meta.method} ${truncate(meta.url, 300)}`,
                        request_url: meta.url,
                        method: meta.method,
                        severity: 'error',
                    });
                });
            }
        } catch {
            /* ignore */
        }

        return originalSend.apply(this, arguments);
    };
}

export function initErrorMonitor() {
    if (installed || typeof window === 'undefined') return;

    installed = true;

    try {
        window.addEventListener('error', handleErrorEvent, true);
        window.addEventListener('unhandledrejection', handleRejection);

        installFetchMonitor();
        installXhrMonitor();
    } catch {
        // Monitoring must never break the page.
    }
}
