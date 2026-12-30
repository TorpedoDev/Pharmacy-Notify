import makeWASocket, {
    DisconnectReason,
    fetchLatestBaileysVersion,
    useMultiFileAuthState,
    Browsers,
} from '@whiskeysockets/baileys';
import pino from 'pino';

/**
 * The only file that touches the Baileys library.
 * It turns Baileys' socket into the small "driver" interface SessionManager expects.
 *
 * NOTE: written against Baileys 6.x. If a newer major version changes names, this is the only file to adapt.
 */
export function createBaileysDriver({ logLevel = 'warn' } = {}) {
    const logger = pino({ level: logLevel });

    return {
        async connect({ authDir, onQr, onOpen, onClose }) {
            const { state, saveCreds } = await useMultiFileAuthState(authDir);

            let version;
            try {
                ({ version } = await fetchLatestBaileysVersion());
            } catch {
                version = undefined; // fall back to the version bundled in the library
            }

            const sock = makeWASocket({
                version,
                auth: state,
                logger,
                printQRInTerminal: false,
                browser: Browsers.ubuntu('Pharmacy Notify'),
                markOnlineOnConnect: false,
                syncFullHistory: false,
            });

            sock.ev.on('creds.update', saveCreds);

            sock.ev.on('connection.update', (update) => {
                const { connection, lastDisconnect, qr } = update;

                if (qr) onQr(qr);

                if (connection === 'open') {
                    const phone = (sock.user?.id ?? '').split(':')[0].split('@')[0] || null;
                    onOpen(phone);
                }

                if (connection === 'close') {
                    const code = lastDisconnect?.error?.output?.statusCode;

                    onClose({
                        loggedOut: code === DisconnectReason.loggedOut,
                        reason: code ?? lastDisconnect?.error?.message,
                    });
                }
            });

            return {
                async checkNumber(phone) {
                    const result = await sock.onWhatsApp(phone);
                    const hit = Array.isArray(result) ? result[0] : null;

                    return hit?.exists ? hit.jid : null;
                },

                async sendText(jid, text) {
                    const sent = await sock.sendMessage(jid, { text });

                    return { id: sent?.key?.id ?? null };
                },

                async logout() {
                    await sock.logout();
                },

                end() {
                    sock.end(undefined);
                },
            };
        },
    };
}
