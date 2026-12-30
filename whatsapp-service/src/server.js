import http from 'node:http';
import crypto from 'node:crypto';
import { SessionError } from './session-manager.js';

const STATUS_BY_CODE = {
    not_connected: 409,
    invalid_number: 422,
    send_failed: 502,
    start_failed: 502,
};

function safeEqual(a, b) {
    const x = Buffer.from(String(a));
    const y = Buffer.from(String(b));

    return x.length === y.length && crypto.timingSafeEqual(x, y);
}

function readJson(req, limit = 100_000) {
    return new Promise((resolve, reject) => {
        let size = 0;
        const chunks = [];

        req.on('data', (chunk) => {
            size += chunk.length;
            if (size > limit) {
                reject(Object.assign(new Error('Body too large'), { status: 413 }));
                req.destroy();
                return;
            }
            chunks.push(chunk);
        });
        req.on('end', () => {
            if (!chunks.length) return resolve({});
            try {
                resolve(JSON.parse(Buffer.concat(chunks).toString('utf8')));
            } catch {
                reject(Object.assign(new Error('Invalid JSON'), { status: 400 }));
            }
        });
        req.on('error', reject);
    });
}

/**
 * Plain node:http server (no framework).
 *
 *   GET    /sessions/:id           -> { status, qr, qr_image, phone }
 *   POST   /sessions/:id/start     -> same shape, opens the session (shows a QR when not linked yet)
 *   DELETE /sessions/:id           -> unlink the device and forget the login
 *   POST   /sessions/:id/messages  -> body { to, text } -> { id }
 *   GET    /health                 -> { ok: true }   (no key needed)
 *
 * Every other route needs the X-Api-Key header.
 * `qrToImage(qr)` turns the QR text into a data URL (injected so tests do not need the qrcode package).
 */
export function createServer({ manager, apiKey, qrToImage = async () => null }) {
    if (!apiKey) {
        throw new Error('API_KEY is required: the service refuses to start without a shared secret.');
    }

    const view = async (id) => {
        const s = manager.status(id);

        return { ...s, qr_image: s.qr ? await qrToImage(s.qr) : null };
    };

    return http.createServer(async (req, res) => {
        const send = (status, body) => {
            res.writeHead(status, { 'Content-Type': 'application/json' });
            res.end(JSON.stringify(body));
        };

        try {
            const url = new URL(req.url, 'http://localhost');

            if (req.method === 'GET' && url.pathname === '/health') {
                return send(200, { ok: true });
            }

            if (!safeEqual(req.headers['x-api-key'] ?? '', apiKey)) {
                return send(401, { error: 'unauthorized' });
            }

            const match = url.pathname.match(/^\/sessions\/([A-Za-z0-9_-]{1,64})(\/start|\/messages)?$/);

            if (!match) {
                return send(404, { error: 'not_found' });
            }

            const [, id, action] = match;

            if (!action && req.method === 'GET') {
                return send(200, await view(id));
            }

            if (action === '/start' && req.method === 'POST') {
                await manager.start(id);

                return send(200, await view(id));
            }

            if (!action && req.method === 'DELETE') {
                await manager.logout(id);

                return send(200, await view(id));
            }

            if (action === '/messages' && req.method === 'POST') {
                const { to, text } = await readJson(req);

                if (!/^\d{8,15}$/.test(String(to ?? '')) || typeof text !== 'string' || text.trim() === '') {
                    return send(422, { error: 'invalid_payload', message: '"to" must be digits only with country code, "text" is required' });
                }

                const result = await manager.send(id, String(to), text);

                return send(200, result);
            }

            return send(405, { error: 'method_not_allowed' });
        } catch (error) {
            if (error instanceof SessionError) {
                return send(STATUS_BY_CODE[error.code] ?? 500, { error: error.code, message: error.message });
            }

            return send(error.status ?? 500, { error: 'server_error', message: error.message });
        }
    });
}
