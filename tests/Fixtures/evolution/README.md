# Evolution API webhook fixtures

`messages.upsert` payloads used by `tests/Feature/WhatsApp/AutoResponderTest.php`.

They follow the Evolution API v2 / Baileys `WAMessage` shape (`key.remoteJid`, `key.participant`,
`key.fromMe`, `pushName`, `message.extendedTextMessage.contextInfo.{mentionedJid, stanzaId, participant}`).

These were written by hand. Replace or extend them with real payloads once a number is connected:

    php artisan whatsapp:export-fixtures --limit=20

The command copies the latest stored webhook events (`whatsapp_webhook_events`) into
`tests/Fixtures/evolution/captured/` with phone numbers masked.
