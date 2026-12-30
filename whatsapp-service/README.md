# WhatsApp service (Baileys)

Small Node service. Laravel calls it over HTTP; it keeps one WhatsApp session per pharmacy (session id = tenant id).
Unofficial library: WhatsApp can ban numbers that send in bursts or to people who did not ask for messages. The service
already pauses 2-5 s between messages of the same pharmacy. Tell pharmacies to send only to their own patients.

## Install (server, Node >= 20.6)

    cd whatsapp-service
    npm install
    cp .env.example .env      # set API_KEY (openssl rand -hex 32)
    npm test                  # 24 tests, no WhatsApp needed
    npm start

Keep it running with pm2 / systemd, e.g. `pm2 start "npm start" --name wa-service && pm2 save`.
**Back up `data/`** (the WhatsApp logins) and keep it private.

## Laravel side

1. `.env`: `WHATSAPP_SERVICE_URL=http://127.0.0.1:3001`, `WHATSAPP_SERVICE_KEY=` (same as API_KEY).
2. `php artisan migrate`
3. Queue worker must run (QUEUE_CONNECTION=database): `php artisan queue:work --tries=4` (supervisor/pm2).
4. Each pharmacy opens the "WhatsApp" page in its dashboard, clicks "Link WhatsApp" and scans the QR from the pharmacy phone.

## API (all need header X-Api-Key, except /health)

- GET /sessions/:id, POST /sessions/:id/start, DELETE /sessions/:id
- POST /sessions/:id/messages  `{ "to": "201064206769", "text": "..." }`
