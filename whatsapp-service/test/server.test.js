import { test } from 'node:test';
import assert from 'node:assert/strict';
import { SessionManager } from '../src/session-manager.js';
import { createServer } from '../src/server.js';
import { fakeDriver, silentLogger, tmpDir } from './helpers.js';

async function boot() {
    const driver = fakeDriver();
    const manager = new SessionManager({
        driver,
        dataDir: await tmpDir(),
        logger: silentLogger,
        sendDelayMs: [0, 0],
        wait: async () => {},
        schedule: () => 0,
    });
    const server = createServer({ manager, apiKey: 'secret', qrToImage: async (qr) => `img:${qr}` });
    await new Promise((resolve) => server.listen(0, '127.0.0.1', resolve));
    const base = `http://127.0.0.1:${server.address().port}`;

    const call = async (method, path, { key = 'secret', body } = {}) => {
        const res = await fetch(base + path, {
            method,
            headers: { ...(key ? { 'X-Api-Key': key } : {}), 'Content-Type': 'application/json' },
            body: body ? JSON.stringify(body) : undefined,
        });

        return { status: res.status, json: await res.json() };
    };

    return { driver, call, close: () => server.close() };
}

test('refuses to be created without an API key', () => {
    assert.throws(() => createServer({ manager: {}, apiKey: '' }), /API_KEY/);
});

test('health needs no key, everything else does', async () => {
    const { call, close } = await boot();
    assert.equal((await call('GET', '/health', { key: null })).status, 200);
    assert.equal((await call('GET', '/sessions/1', { key: null })).status, 401);
    assert.equal((await call('GET', '/sessions/1', { key: 'wrong' })).status, 401);
    close();
});

test('start returns the QR as text and as an image, then status shows connected', async () => {
    const { driver, call, close } = await boot();

    const started = await call('POST', '/sessions/1/start');
    assert.equal(started.status, 200);
    assert.equal(started.json.status, 'connecting');

    driver.last().opts.onQr('QR-TEXT');
    const qr = await call('GET', '/sessions/1');
    assert.equal(qr.json.status, 'qr');
    assert.equal(qr.json.qr, 'QR-TEXT');
    assert.equal(qr.json.qr_image, 'img:QR-TEXT');

    driver.last().opts.onOpen('201000000000');
    const ok = await call('GET', '/sessions/1');
    assert.deepEqual(ok.json, { status: 'connected', qr: null, phone: '201000000000', qr_image: null });
    close();
});

test('messages: validation, not connected, then success', async () => {
    const { driver, call, close } = await boot();

    const bad = await call('POST', '/sessions/1/messages', { body: { to: '012-abc', text: 'x' } });
    assert.equal(bad.status, 422);

    const empty = await call('POST', '/sessions/1/messages', { body: { to: '201000000000', text: '  ' } });
    assert.equal(empty.status, 422);

    const off = await call('POST', '/sessions/1/messages', { body: { to: '201000000000', text: 'hi' } });
    assert.equal(off.status, 409);
    assert.equal(off.json.error, 'not_connected');

    await call('POST', '/sessions/1/start');
    driver.last().opts.onOpen('201111111111');

    const sent = await call('POST', '/sessions/1/messages', { body: { to: '201000000000', text: 'hi' } });
    assert.equal(sent.status, 200);
    assert.equal(sent.json.id, 'msg-1');
    close();
});

test('number not on WhatsApp gives 422 invalid_number', async () => {
    const driver = fakeDriver({ onWhatsApp: () => null });
    const manager = new SessionManager({ driver, dataDir: await tmpDir(), logger: silentLogger, sendDelayMs: [0, 0], wait: async () => {}, schedule: () => 0 });
    const server = createServer({ manager, apiKey: 'k' });
    await new Promise((r) => server.listen(0, '127.0.0.1', r));
    const base = `http://127.0.0.1:${server.address().port}`;
    const h = { 'X-Api-Key': 'k', 'Content-Type': 'application/json' };

    await fetch(`${base}/sessions/1/start`, { method: 'POST', headers: h });
    driver.last().opts.onOpen('201111111111');
    const res = await fetch(`${base}/sessions/1/messages`, { method: 'POST', headers: h, body: JSON.stringify({ to: '201000000000', text: 'hi' }) });

    assert.equal(res.status, 422);
    assert.equal((await res.json()).error, 'invalid_number');
    server.close();
});

test('DELETE unlinks the pharmacy', async () => {
    const { driver, call, close } = await boot();
    await call('POST', '/sessions/1/start');
    driver.last().opts.onOpen('201111111111');

    const res = await call('DELETE', '/sessions/1');

    assert.equal(res.json.status, 'disconnected');
    assert.equal(driver.last().loggedOut, true);
    close();
});

test('unknown routes and bad ids', async () => {
    const { call, close } = await boot();
    assert.equal((await call('GET', '/nope')).status, 404);
    assert.equal((await call('GET', '/sessions/a..b')).status, 404);
    assert.equal((await call('PUT', '/sessions/1')).status, 405);
    close();
});
