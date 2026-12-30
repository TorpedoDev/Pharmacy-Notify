import { test } from 'node:test';
import assert from 'node:assert/strict';
import fs from 'node:fs/promises';
import path from 'node:path';
import { SessionManager, SessionError } from '../src/session-manager.js';
import { fakeDriver, silentLogger, tmpDir, writeCreds } from './helpers.js';

async function make(driverOpts = {}) {
    const dataDir = await tmpDir();
    const driver = fakeDriver(driverOpts);
    const waits = [];
    const timers = [];
    const manager = new SessionManager({
        driver,
        dataDir,
        logger: silentLogger,
        sendDelayMs: [1000, 3000],
        random: () => 0.5,
        wait: async (ms) => {
            waits.push(ms);
        },
        schedule: (fn, ms) => {
            timers.push({ fn, ms });

            return 0;
        },
    });

    return { manager, driver, dataDir, waits, timers };
}

test('unknown pharmacy is disconnected', async () => {
    const { manager } = await make();
    assert.deepEqual(manager.status('1'), { status: 'disconnected', qr: null, phone: null });
});

test('start shows the QR, then connected after the scan', async () => {
    const { manager, driver } = await make();

    await manager.start('1');
    assert.equal(manager.status('1').status, 'connecting');

    driver.last().opts.onQr('QR-1');
    assert.deepEqual(manager.status('1'), { status: 'qr', qr: 'QR-1', phone: null });

    driver.last().opts.onOpen('201000000000');
    assert.deepEqual(manager.status('1'), { status: 'connected', qr: null, phone: '201000000000' });
});

test('start is idempotent while a session is open', async () => {
    const { manager, driver } = await make();
    await manager.start('1');
    await manager.start('1');
    assert.equal(driver.sockets.length, 1);
});

test('send fails when not connected', async () => {
    const { manager } = await make();
    await assert.rejects(manager.send('1', '201000000000', 'hi'), (e) => e instanceof SessionError && e.code === 'not_connected');
});

test('send delivers to the WhatsApp id of the number', async () => {
    const { manager, driver } = await make();
    await manager.start('1');
    driver.last().opts.onOpen('201111111111');

    const result = await manager.send('1', '201000000000', 'hello');

    assert.equal(result.id, 'msg-1');
    assert.equal(driver.sent[0].jid, '201000000000@s.whatsapp.net');
    assert.equal(driver.sent[0].text, 'hello');
});

test('send rejects a number that is not on WhatsApp', async () => {
    const { manager, driver } = await make({ onWhatsApp: () => null });
    await manager.start('1');
    driver.last().opts.onOpen('201111111111');

    await assert.rejects(manager.send('1', '201000000000', 'hi'), (e) => e.code === 'invalid_number');
    assert.equal(driver.sent.length, 0);
});

test('a failing send becomes send_failed', async () => {
    const { manager, driver } = await make({ failSend: true });
    await manager.start('1');
    driver.last().opts.onOpen('201111111111');

    await assert.rejects(manager.send('1', '201000000000', 'hi'), (e) => e.code === 'send_failed');
});

test('messages of one pharmacy go one by one with a pause between them', async () => {
    const { manager, driver, waits } = await make();
    await manager.start('1');
    driver.last().opts.onOpen('201111111111');

    await Promise.all([
        manager.send('1', '201000000001', 'a'),
        manager.send('1', '201000000002', 'b'),
        manager.send('1', '201000000003', 'c'),
    ]);
    await new Promise((r) => setImmediate(r));

    assert.deepEqual(driver.sent.map((m) => m.text), ['a', 'b', 'c']);
    assert.equal(waits.length >= 2, true);
    assert.equal(waits[0], 2000); // 1000 + 0.5 * 2000
});

test('sessions of different pharmacies are independent', async () => {
    const { manager, driver } = await make();
    await manager.start('1');
    driver.sockets[0].opts.onOpen('201111111111');
    await manager.start('2');

    assert.equal(manager.status('1').status, 'connected');
    assert.equal(manager.status('2').status, 'connecting');
    await assert.rejects(manager.send('2', '201000000000', 'x'), (e) => e.code === 'not_connected');
});

test('logout unlinks the device and deletes the saved login', async () => {
    const { manager, driver, dataDir } = await make();
    await writeCreds(dataDir, '1');
    await manager.start('1');
    driver.last().opts.onOpen('201111111111');

    await manager.logout('1');

    assert.equal(driver.last().loggedOut, true);
    assert.equal(manager.status('1').status, 'disconnected');
    await assert.rejects(fs.access(path.join(dataDir, 'sessions', '1')));
});

test('when the phone removes the device the login is wiped and no reconnect is tried', async () => {
    const { manager, driver, dataDir, timers } = await make();
    await writeCreds(dataDir, '1');
    await manager.start('1');
    driver.last().opts.onOpen('201111111111');

    await driver.last().opts.onClose({ loggedOut: true });

    assert.equal(manager.status('1').status, 'disconnected');
    assert.equal(timers.length, 0);
    await assert.rejects(fs.access(path.join(dataDir, 'sessions', '1')));
});

test('a linked pharmacy that loses the connection reconnects with growing delays', async () => {
    const { manager, driver, dataDir, timers } = await make();
    await writeCreds(dataDir, '1');
    await manager.start('1');
    driver.last().opts.onOpen('201111111111');

    await driver.sockets[0].opts.onClose({ reason: 428 });
    assert.equal(manager.status('1').status, 'connecting');
    assert.equal(timers[0].ms, 1000);

    timers[0].fn();
    await new Promise((r) => setImmediate(r));
    assert.equal(driver.sockets.length, 2);

    await driver.sockets[1].opts.onClose({ reason: 428 });
    assert.equal(timers[1].ms, 2000);

    timers[1].fn();
    await new Promise((r) => setImmediate(r));
    driver.last().opts.onOpen('201111111111');
    assert.equal(manager.status('1').status, 'connected');

    await driver.last().opts.onClose({ reason: 428 });
    assert.equal(timers[2].ms, 1000, 'attempts reset after a successful connection');
});

test('an expired QR (never scanned) does not reconnect forever', async () => {
    const { manager, driver, timers } = await make();
    await manager.start('1');
    driver.last().opts.onQr('QR');

    await driver.last().opts.onClose({ reason: 408 });

    assert.equal(manager.status('1').status, 'disconnected');
    assert.equal(timers.length, 0);
});

test('events of an old socket are ignored after logout', async () => {
    const { manager, driver } = await make();
    await manager.start('1');
    const old = driver.last().opts;

    await manager.logout('1');
    old.onOpen('201111111111');

    assert.equal(manager.status('1').status, 'disconnected');
});

test('restoreAll only restarts pharmacies that were linked', async () => {
    const { manager, driver, dataDir } = await make();
    await writeCreds(dataDir, '7');
    await fs.mkdir(path.join(dataDir, 'sessions', '8'), { recursive: true }); // QR never scanned

    const restored = await manager.restoreAll();

    assert.deepEqual(restored, ['7']);
    assert.equal(driver.sockets.length, 1);
});

test('restoreAll with no data folder returns an empty list', async () => {
    const { manager } = await make();
    assert.deepEqual(await manager.restoreAll(), []);
});

test('a driver that cannot connect gives start_failed and the pharmacy can retry', async () => {
    const { manager, driver } = await make();
    const original = driver.connect;
    driver.connect = async () => {
        throw new Error('no network');
    };

    await assert.rejects(manager.start('1'), (e) => e.code === 'start_failed');
    assert.equal(manager.status('1').status, 'disconnected');

    driver.connect = original;
    await manager.start('1');
    assert.equal(manager.status('1').status, 'connecting');
});
