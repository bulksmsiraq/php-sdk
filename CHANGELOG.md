# Changelog

## v1.4.0 (2026-12-16)
- New `sendTemplate($recipient, $senderId, $template, $params, $lang)`: send a WhatsApp template with its values as a list. They go out as `param1`, `param2`, ... in the template's order.
- `sendWhatsAppTemplate()` with the `(template)(param1)(param2)` string is unchanged and still supported.

## v1.3.0 (2026-12-06)
- New `getBalance()`: your balance in US dollars (`POST /api/getbalance`, same API key). Works with the default and the legacy address.
- README: correct per-number limits (10 per hour, 15 per day), Telegram codes expire after 2 minutes, codes are not single-use.

## v1.2.0 (2026-12-06)
- Default API address is now **https://api.bulksmsiraq.com/api/v5/**. The previous address `https://gateway.standingtech.com/api/v5/` still works (`BulkSmsIraqApiClient::LEGACY_BASE_URI`).

## v1.1.1 (2026-12-06)
- Package moved to the Bulk SMS Iraq organization: **`composer require bulksmsiraq/php-sdk`** (was `akamomer/bulksmsiraq-sdk-v5`). Code and namespace unchanged.

## v1.1.0 (2026-12-06)
- API errors (wrong number, rate limits, low balance…) are now **returned** as `['status' => 'failed', 'error' => ['code' => …]]` instead of throwing. Only network failures throw `GuzzleException`.
- `verifyOtp()`: expiry is always enforced (it already was by the API). New 5th argument `$disableExpiry` sends `expire: "no"` if you handle expiry yourself. Existing calls work unchanged.
- `sendWhatsAppTemplate()`: new optional `$lang` argument (`en` / `ar`).
- Constructor: optional base URL and timeout (default 20 s). No more requests that can hang forever.
- Docs: language notes (WhatsApp codes in English/Arabic only; Kurdish and Persian on SMS), code expiry (WhatsApp 3 min, SMS 30 min), links to bulksmsiraq.com.

## v1.0.1
- First public version.
