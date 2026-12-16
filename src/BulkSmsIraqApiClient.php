<?php

namespace BulkSMSIraq;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

/**
 * PHP client for the Bulk SMS Iraq v5 API (https://bulksmsiraq.com/docs/).
 *
 * Send verification codes (OTP) on WhatsApp, Telegram and SMS with automatic fallback,
 * verify them, send SMS and approved WhatsApp templates.
 *
 * Every method returns the decoded API response: ['status' => 'success', ...] or
 * ['status' => 'failed', 'error' => ['code' => '1907', 'message' => '...']]. API errors are
 * returned, not thrown, so you can react to error.code. Only network failures throw.
 *
 * Keep the API key on your server. Never put it in a mobile app, browser code or a public repo.
 * More examples: https://github.com/bulksmsiraq/api-examples
 */
class BulkSmsIraqApiClient
{
    /**
     * Default API base URL.
     * @var string
     */
    public const BASE_URI = 'https://api.bulksmsiraq.com/api/v5/';

    /**
     * Previous API address. Still supported for existing integrations.
     * @var string
     */
    public const LEGACY_BASE_URI = 'https://gateway.standingtech.com/api/v5/';

    /**
     * The Guzzle HTTP client instance.
     * @var Client
     */
    private Client $client;

    /**
     * BulkSmsIraqApiClient constructor.
     *
     * @param string $apiKey  Your API key from the Bulk SMS Iraq dashboard.
     * @param string $baseUri Optional API base URL (default: BASE_URI).
     * @param float  $timeout Request timeout in seconds.
     */
    public function __construct(string $apiKey, string $baseUri = self::BASE_URI, float $timeout = 20.0)
    {
        $this->client = new Client([
            'base_uri' => rtrim($baseUri, '/') . '/',
            'timeout' => $timeout,
            'connect_timeout' => 10,
            // API errors (400/402/403/429...) come back as JSON with error.code: return them instead of throwing.
            'http_errors' => false,
            'headers' => [
                'Authorization' => 'Bearer ' . $apiKey,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ],
        ]);
    }

    /**
     * POST a JSON body and return the decoded response.
     *
     * @param string $path Endpoint path, e.g. 'otp/send'.
     * @param array $body Request body.
     * @return array Decoded response.
     * @throws GuzzleException On network failure (timeout, DNS, connection refused).
     */
    private function post(string $path, array $body): array
    {
        $response = $this->client->post($path, ['json' => $body]);
        $data = json_decode((string) $response->getBody(), true);
        if (!is_array($data)) {
            return ['status' => 'failed', 'error' => ['code' => null, 'message' => 'Unexpected response (HTTP ' . $response->getStatusCode() . ')']];
        }
        return $data;
    }

    // --- OTP with fallback ---

    /**
     * Sends a custom OTP message via a primary channel with a fallback.
     *
     * @param string $recipient The recipient's phone number.
     * @param string $senderId The sender ID to be used.
     * @param string $message The OTP code to send or 'auto' for automatic generation.
     * @param string $channel The primary channel ('whatsapp').
     * @param string $fallback The fallback channel ('sms' or 'telegram').
     * @param string $lang Message language: 'en', 'ar', 'ku' (Kurdish Sorani) or 'fa'. WhatsApp codes support 'en' and 'ar' only; 'ku'/'fa' are sent in English on WhatsApp (full text on SMS).
     * @return array The API response as an associative array.
     * @throws GuzzleException If the API request fails.
     */
    private function sendOtpWithFallback(
        string $recipient,
        string $senderId,
        string $message,
        string $channel,
        string $fallback,
        string $lang
    ): array {
        $body = [
            'recipient' => $recipient,
            'sender_id' => $senderId,
            'channel' => $channel,
            'message' => $message,
            'fallback' => $fallback,
            'lang' => $lang,
        ];

        return $this->post('otp/send', $body);
    }

    /**
     * Sends a custom OTP message via WhatsApp with a fallback to SMS.
     *
     * @param string $recipient The recipient's phone number.
     * @param string $senderId The sender ID.
     * @param string $message The custom OTP code to send.
     * @param string $lang Language: 'en', 'ar', 'ku' or 'fa' (on WhatsApp only 'en'/'ar').
     * @return array The API response.
     * @throws GuzzleException
     */
    public function sendCustomOtpWithSmsFallback(string $recipient, string $senderId, string $message, string $lang = 'en'): array
    {
        return $this->sendOtpWithFallback($recipient, $senderId, $message, 'whatsapp', 'sms', $lang);
    }

    /**
     * Sends an automatically generated OTP via WhatsApp with a fallback to SMS.
     *
     * @param string $recipient The recipient's phone number.
     * @param string $senderId The sender ID.
     * @param string $lang Language: 'en', 'ar', 'ku' or 'fa' (on WhatsApp only 'en'/'ar').
     * @return array The API response.
     * @throws GuzzleException
     */
    public function sendAutoOtpWithSmsFallback(string $recipient, string $senderId, string $lang = 'en'): array
    {
        return $this->sendOtpWithFallback($recipient, $senderId, 'auto', 'whatsapp', 'sms', $lang);
    }

    /**
     * Sends a custom OTP message via WhatsApp with a fallback to Telegram.
     *
     * @param string $recipient The recipient's phone number.
     * @param string $senderId The sender ID.
     * @param string $message The custom OTP code to send.
     * @param string $lang Language: 'en', 'ar', 'ku' or 'fa' (on WhatsApp only 'en'/'ar').
     * @return array The API response.
     * @throws GuzzleException
     */
    public function sendCustomOtpWithTelegramFallback(string $recipient, string $senderId, string $message, string $lang = 'en'): array
    {
        return $this->sendOtpWithFallback($recipient, $senderId, $message, 'whatsapp', 'telegram', $lang);
    }

    /**
     * Sends an automatically generated OTP via WhatsApp with a fallback to Telegram.
     *
     * @param string $recipient The recipient's phone number.
     * @param string $senderId The sender ID.
     * @param string $lang Language: 'en', 'ar', 'ku' or 'fa' (on WhatsApp only 'en'/'ar').
     * @return array The API response.
     * @throws GuzzleException
     */
    public function sendAutoOtpWithTelegramFallback(string $recipient, string $senderId, string $lang = 'en'): array
    {
        return $this->sendOtpWithFallback($recipient, $senderId, 'auto', 'whatsapp', 'telegram', $lang);
    }


    // --- OTP without fallback ---

    /**
     * Internal method to handle the OTP send logic for no fallback channels.
     *
     * @param string $recipient The recipient's phone number.
     * @param string $senderId The sender ID.
     * @param string $message The OTP code to send.
     * @param string $channel The channel to use ('whatsapp', 'sms', or 'telegram').
     * @param string $lang The language code.
     * @return array The API response as an associative array.
     * @throws GuzzleException
     */
    private function sendOtpWithoutFallbackInternal(string $recipient, string $senderId, string $message, string $channel, string $lang): array
    {
        $body = [
            'recipient' => $recipient,
            'sender_id' => $senderId,
            'channel' => $channel,
            'message' => $message,
            'fallback' => 'none',
            'lang' => $lang,
        ];

        return $this->post('otp/send', $body);
    }
    
    /**
     * Sends an OTP message via WhatsApp with no fallback.
     *
     * @param string $recipient The recipient's phone number.
     * @param string $senderId The sender ID.
     * @param string $message The OTP code to send.
     * @param string $lang Language: 'en', 'ar', 'ku' or 'fa' (on WhatsApp only 'en'/'ar').
     * @return array The API response.
     * @throws GuzzleException
     */
    public function sendOtpWhatsAppWithoutFallback(string $recipient, string $senderId, string $message, string $lang = 'en'): array
    {
        return $this->sendOtpWithoutFallbackInternal($recipient, $senderId, $message, 'whatsapp', $lang);
    }
    
    /**
     * Sends an OTP message via SMS with no fallback.
     *
     * @param string $recipient The recipient's phone number.
     * @param string $senderId The sender ID.
     * @param string $message The OTP code to send.
     * @param string $lang Language: 'en', 'ar', 'ku' or 'fa' (on WhatsApp only 'en'/'ar').
     * @return array The API response.
     * @throws GuzzleException
     */
    public function sendOtpSmsWithoutFallback(string $recipient, string $senderId, string $message, string $lang = 'en'): array
    {
        return $this->sendOtpWithoutFallbackInternal($recipient, $senderId, $message, 'sms', $lang);
    }
    
    /**
     * Sends an OTP message via Telegram with no fallback.
     *
     * @param string $recipient The recipient's phone number.
     * @param string $senderId The sender ID.
     * @param string $message The OTP code to send.
     * @param string $lang Language: 'en', 'ar', 'ku' or 'fa' (on WhatsApp only 'en'/'ar').
     * @return array The API response.
     * @throws GuzzleException
     */
    public function sendOtpTelegramWithoutFallback(string $recipient, string $senderId, string $message, string $lang = 'en'): array
    {
        return $this->sendOtpWithoutFallbackInternal($recipient, $senderId, $message, 'telegram', $lang);
    }


    // --- OTP verification ---

    /**
     * Verifies an OTP code.
     *
     * Expiry is always enforced by default (WhatsApp messages tell users 3 minutes; the API accepts a code
     * for up to 30 minutes). A code is single-use and locks after 5 wrong attempts.
     *
     * @param string $recipient     The SAME phone number the code was sent to (required by the API).
     * @param string $code          The code the user typed.
     * @param string $id            The id returned by the send call.
     * @param bool   $expire        Kept for backward compatibility; expiry is enforced either way.
     * @param bool   $disableExpiry Set true only if you handle expiry yourself (sends expire: "no").
     * @return array ['status' => 'success'] when correct; error 1512 = wrong code, 1507 = expired or locked.
     * @throws GuzzleException On network failure.
     */
    public function verifyOtp(string $recipient, string $code, string $id, bool $expire = true, bool $disableExpiry = false): array
    {
        $body = [
            'recipient' => $recipient,
            'code' => $code,
            'id' => $id,
        ];

        if ($disableExpiry) {
            $body['expire'] = 'no';
        }

        return $this->post('otp/verify', $body);
    }

    // --- SMS and WhatsApp templates ---

    /**
     * Sends a general SMS message.
     *
     * @param string $recipient The recipient's phone number.
     * @param string $senderId The sender ID.
     * @param string $message The message content.
     * @return array The API response.
     * @throws GuzzleException
     */
    public function sendSms(string $recipient, string $senderId, string $message): array
    {
        $body = [
            'recipient' => $recipient,
            'sender_id' => $senderId,
            'message' => $message,
        ];

        return $this->post('sms/send', $body);
    }

    /**
     * Sends a WhatsApp message using a pre-approved template.
     *
     * NOTE: This API requires a pre-approved template name and parameters.
     * The message should be formatted like (template)(param1)(param2).
     * Still supported; for new code sendTemplate() with a list of values is simpler.
     *
     * @param string $recipient The recipient's phone number.
     * @param string $senderId The sender ID.
     * @param string $message The formatted template message, e.g. '(order_shipped)(Ahmed)(578687237)'.
     * @param string $lang    Template language: 'en' or 'ar' (must exist for the template).
     * @return array The API response. 1215 = template not set up for this sender, 1200 = missing parameter.
     * @throws GuzzleException
     */
    public function sendWhatsAppTemplate(string $recipient, string $senderId, string $message, string $lang = 'en'): array
    {
        $body = [
            'recipient' => $recipient,
            'sender_id' => $senderId,
            'message' => $message,
            'lang' => $lang,
        ];

        return $this->post('whatsapp/send', $body);
    }

    /**
     * Sends a pre-approved WhatsApp template with its values as a list (recommended).
     * The values go out as param1, param2, ... in the template's order (round brackets inside a value are sent as [ ]).
     * Your template names and how many values each needs: portal > Templates > My templates.
     *
     * Example: sendTemplate('9647701234567', 'YourBrand', 'order_shipped', ['Ahmed', '578687237'], 'ar')
     *
     * @param string $recipient The recipient's phone number.
     * @param string $senderId  The sender ID.
     * @param string $template  The template name, e.g. 'order_shipped'.
     * @param array  $params    The template values in order, e.g. ['Ahmed', '578687237'].
     * @param string $lang      Template language: 'en' or 'ar' (must exist for the template).
     * @return array The API response. 1215 = template not set up for this sender, 1200 = a value is missing.
     * @throws GuzzleException
     */
    public function sendTemplate(string $recipient, string $senderId, string $template, array $params = [], string $lang = 'en'): array
    {
        $body = [
            'recipient' => $recipient,
            'sender_id' => $senderId,
            'template' => $template,
            'lang' => $lang,
        ];
        foreach (array_values($params) as $i => $value) {
            $body['param' . ($i + 1)] = (string) $value;
        }

        return $this->post('whatsapp/send', $body);
    }

    // --- Account ---

    /**
     * Returns your current balance (in US dollars), with the same API key.
     * Use it to warn your team before the balance runs out.
     *
     * Calls POST /api/getbalance (one level above the v5 base URL), so it works with BASE_URI and LEGACY_BASE_URI.
     *
     * @return array ['userid' => 1234, 'balance' => 25.4318] on success, or
     *               ['status' => 'failed', 'error' => ['code' => '1103', ...]] (1103 = wrong key, 1108 = IP not allowed).
     * @throws GuzzleException On network failure.
     */
    public function getBalance(): array
    {
        $response = $this->client->post('../getbalance', ['json' => new \stdClass()]);
        $data = json_decode((string) $response->getBody(), true);
        if (!is_array($data)) {
            return ['status' => 'failed', 'error' => ['code' => null, 'message' => 'Unexpected response (HTTP ' . $response->getStatusCode() . ')']];
        }
        return $data;
    }
}
