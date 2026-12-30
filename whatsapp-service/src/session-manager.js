import fs from 'node:fs/promises';
import path from 'node:path';

/**
 * Error with a stable machine readable code, so the HTTP layer (and Laravel)
 * can tell "number is not on WhatsApp" from "pharmacy is not connected".
 */
export class SessionError extends Error {
    constructor(code, message) {
        super(message ?? code);
        this.name = 'SessionError';
        this.code = code;
    }
}

const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

/**
 * One WhatsApp session per pharmacy (tenant).
 *
 * The WhatsApp library itself is hidden behind a "driver" so this logic does not
 * depend on it (and can be tested without it). A driver is:
 *
 *   driver.connect({ sessionId, authDir, onQr(qr), onOpen(phone), onClose({ loggedOut }) })
 *     -> Promise<{
 *          checkNumber(phone): Promise<string|null>,   // WhatsApp id of the number, null when not on WhatsApp
 *          sendText(jid, text): Promise<{ id }>,
 *          logout(): Promise<void>,                    // unlink the device
 *          end(): void,                                // close the socket only
 *        }>
 *
 * States: disconnected -> connecting -> qr (waiting for the scan) -> connected
 */
export class SessionManager {
    #sessions = new Map();

    constructor({
        driver,
        dataDir,
        logger = console,
        sendDelayMs = [2000, 5000],
        reconnect = { baseMs: 1000, maxMs: 30000 },
        random = Math.random,
        wait = sleep,
        schedule = (fn, ms) => setTimeout(fn, ms),
    }) {
        this.driver = driver;
        this.dataDir = dataDir;
        this.logger = logger;
        this.sendDelayMs = sendDelayMs;
        this.reconnectCfg = reconnect;
        this.random = random;
        this.wait = wait;
        this.schedule = schedule;
    }

    authDir(id) {
        return path.join(this.dataDir, 'sessions', id);
    }

    /**
     * Start again every pharmacy that was linked before the service stopped.
     * Folders where the QR was never scanned are ignored.
     */
    async restoreAll() {
        let entries = [];
        try {
            entries = await fs.readdir(path.join(this.dataDir, 'sessions'), { withFileTypes: true });
        } catch {
            return [];
        }

        const restored = [];

        for (const entry of entries) {
            if (!entry.isDirectory() || !(await this.#isPaired(entry.name))) {
                continue;
            }

            try {
                await this.start(entry.name);
                restored.push(entry.name);
            } catch (error) {
                this.logger.error?.(`[${entry.name}] could not restore session: ${error.message}`);
            }
        }

        return restored;
    }

    status(id) {
        const s = this.#sessions.get(id);

        return {
            status: s?.state ?? 'disconnected',
            qr: s?.state === 'qr' ? s.qr : null,
            phone: s?.state === 'connected' ? s.phone : null,
        };
    }

    /**
     * Open (or keep open) the session of a pharmacy. Safe to call many times.
     */
    async start(id) {
        let s = this.#sessions.get(id);

        if (s && s.state !== 'disconnected') {
            return this.status(id);
        }

        if (!s) {
            s = { id, state: 'disconnected', qr: null, phone: null, conn: null, gen: 0, attempts: 0, timer: null, queue: Promise.resolve() };
            this.#sessions.set(id, s);
        }

        await this.#open(s);

        return this.status(id);
    }

    /**
     * Unlink the pharmacy's WhatsApp and forget its login.
     */
    async logout(id) {
        const s = this.#sessions.get(id);

        if (s) {
            s.gen++; // events of the old socket are ignored from now on
            try {
                await s.conn?.logout();
            } catch (error) {
                this.logger.warn?.(`[${id}] logout: ${error.message}`);
            }
        }

        await this.#wipe(id);

        return this.status(id);
    }

    /**
     * Send a text message. Messages of the same pharmacy are sent one after the other
     * with a random pause between them (sending in bursts is what gets numbers banned).
     */
    async send(id, to, text) {
        const s = this.#sessions.get(id);

        if (!s || s.state !== 'connected' || !s.conn) {
            throw new SessionError('not_connected', 'This pharmacy is not connected to WhatsApp');
        }

        const task = async () => {
            if (s.state !== 'connected' || !s.conn) {
                throw new SessionError('not_connected', 'This pharmacy is not connected to WhatsApp');
            }

            let jid;
            try {
                jid = await s.conn.checkNumber(to);
            } catch (error) {
                throw new SessionError('send_failed', error.message);
            }

            if (!jid) {
                throw new SessionError('invalid_number', 'This number is not on WhatsApp');
            }

            try {
                const result = await s.conn.sendText(jid, text);

                return { id: result?.id ?? null };
            } catch (error) {
                throw new SessionError('send_failed', error.message);
            }
        };

        const run = s.queue.then(task);
        s.queue = run.catch(() => {}).then(() => this.wait(this.#pause()));

        return run;
    }

    /** Close every socket without logging out (service shutdown). */
    shutdown() {
        for (const s of this.#sessions.values()) {
            s.gen++;
            if (s.timer) clearTimeout(s.timer);
            try {
                s.conn?.end();
            } catch {
                // already closed
            }
        }
    }

    // ------------------------------------------------------------------

    #pause() {
        const [min, max] = this.sendDelayMs;

        return Math.round(min + this.random() * (max - min));
    }

    async #isPaired(id) {
        try {
            const creds = JSON.parse(await fs.readFile(path.join(this.authDir(id), 'creds.json'), 'utf8'));

            return Boolean(creds?.me);
        } catch {
            return false;
        }
    }

    async #wipe(id) {
        const s = this.#sessions.get(id);

        if (s?.timer) clearTimeout(s.timer);

        this.#sessions.delete(id);
        await fs.rm(this.authDir(id), { recursive: true, force: true });
    }

    async #open(s) {
        const gen = ++s.gen;
        const alive = () => s.gen === gen;

        s.state = 'connecting';
        s.qr = null;

        try {
            s.conn = await this.driver.connect({
                sessionId: s.id,
                authDir: this.authDir(s.id),

                onQr: (qr) => {
                    if (!alive()) return;
                    s.state = 'qr';
                    s.qr = qr;
                },

                onOpen: (phone) => {
                    if (!alive()) return;
                    s.state = 'connected';
                    s.qr = null;
                    s.phone = phone ?? null;
                    s.attempts = 0;
                    this.logger.info?.(`[${s.id}] connected`);
                },

                onClose: async ({ loggedOut = false, reason } = {}) => {
                    if (!alive()) return;

                    s.conn = null;
                    s.qr = null;
                    this.logger.warn?.(`[${s.id}] closed (reason: ${reason ?? 'unknown'}, loggedOut: ${loggedOut})`);

                    // The phone removed the linked device, the login is useless now.
                    if (loggedOut) {
                        s.gen++;
                        await this.#wipe(s.id);
                        return;
                    }

                    // The QR was never scanned (it expired): do not keep retrying for nobody.
                    if (!(await this.#isPaired(s.id))) {
                        s.gen++;
                        await this.#wipe(s.id);
                        return;
                    }

                    // A linked pharmacy lost its connection: come back with a growing pause.
                    // (WhatsApp also closes the socket once right after the QR scan: that lands here too.)
                    const { baseMs, maxMs } = this.reconnectCfg;
                    const delay = Math.min(maxMs, baseMs * 2 ** s.attempts);
                    s.attempts++;
                    s.state = 'connecting';

                    s.timer = this.schedule(() => {
                        if (!alive()) return;
                        this.#open(s).catch((error) => {
                            this.logger.error?.(`[${s.id}] reconnect failed: ${error.message}`);
                            if (alive()) {
                                s.conn = null;
                                this.#scheduleRetry(s, gen);
                            }
                        });
                    }, delay);
                },
            });
        } catch (error) {
            s.state = 'disconnected';
            s.conn = null;
            throw new SessionError('start_failed', error.message);
        }
    }

    #scheduleRetry(s, gen) {
        const { baseMs, maxMs } = this.reconnectCfg;
        const delay = Math.min(maxMs, baseMs * 2 ** s.attempts);
        s.attempts++;
        s.state = 'connecting';

        s.timer = this.schedule(() => {
            if (s.gen !== gen) return;
            this.#open(s).catch(() => this.#scheduleRetry(s, s.gen));
        }, delay);
    }
}
