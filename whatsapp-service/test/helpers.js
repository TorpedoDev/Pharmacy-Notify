import fs from 'node:fs/promises';
import os from 'node:os';
import path from 'node:path';

/**
 * A fake "driver" that behaves like the Baileys one but is fully controlled by the test.
 * `driver.sockets` holds one entry per connect() call with the callbacks the manager gave it.
 */
export function fakeDriver({ onWhatsApp = (phone) => `${phone}@s.whatsapp.net`, failSend = false } = {}) {
    const driver = {
        sockets: [],
        sent: [],
        async connect(opts) {
            const entry = { opts, loggedOut: false, ended: false };
            entry.conn = {
                checkNumber: async (phone) => onWhatsApp(phone),
                sendText: async (jid, text) => {
                    if (failSend) throw new Error('boom');
                    driver.sent.push({ jid, text, at: Date.now() });

                    return { id: `msg-${driver.sent.length}` };
                },
                logout: async () => {
                    entry.loggedOut = true;
                },
                end: () => {
                    entry.ended = true;
                },
            };
            driver.sockets.push(entry);

            return entry.conn;
        },
        last: () => driver.sockets[driver.sockets.length - 1],
    };

    return driver;
}

export const silentLogger = { info() {}, warn() {}, error() {} };

export async function tmpDir() {
    return fs.mkdtemp(path.join(os.tmpdir(), 'wa-test-'));
}

/** Pretend the QR was scanned: writes the creds file Baileys would write. */
export async function writeCreds(dataDir, id) {
    const dir = path.join(dataDir, 'sessions', id);
    await fs.mkdir(dir, { recursive: true });
    await fs.writeFile(path.join(dir, 'creds.json'), JSON.stringify({ me: { id: '201000000000:1@s.whatsapp.net' } }));
}
