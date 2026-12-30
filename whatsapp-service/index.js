import path from 'node:path';
import QRCode from 'qrcode';
import { createBaileysDriver } from './src/baileys-driver.js';
import { SessionManager } from './src/session-manager.js';
import { createServer } from './src/server.js';

const env = process.env;

const apiKey = env.API_KEY;
if (!apiKey) {
    console.error('API_KEY is missing. Copy .env.example to .env and set it (node --env-file=.env index.js).');
    process.exit(1);
}

const manager = new SessionManager({
    driver: createBaileysDriver({ logLevel: env.LOG_LEVEL ?? 'warn' }),
    dataDir: path.resolve(env.DATA_DIR ?? './data'),
    sendDelayMs: [Number(env.SEND_DELAY_MIN_MS ?? 2000), Number(env.SEND_DELAY_MAX_MS ?? 5000)],
});

const server = createServer({
    manager,
    apiKey,
    qrToImage: (qr) => QRCode.toDataURL(qr, { margin: 1, width: 300 }),
});

const port = Number(env.PORT ?? 3001);
const host = env.HOST ?? '127.0.0.1';

server.listen(port, host, async () => {
    console.log(`WhatsApp service listening on http://${host}:${port}`);
    const restored = await manager.restoreAll();
    console.log(`Restored ${restored.length} session(s)`);
});

const stop = () => {
    manager.shutdown();
    server.close(() => process.exit(0));
};
process.on('SIGINT', stop);
process.on('SIGTERM', stop);
