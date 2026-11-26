<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Calls the official OpenAI Responses API.
 * The API key stays on the server and is never sent to the browser.
 *
 * @see https://developers.openai.com/api/reference/resources/responses/methods/create
 */
final class OpenAIService implements AiProviderInterface
{
    public function isConfigured(): bool
    {
        return openai_configured();
    }

    public function complete(array $input, string $instructions): array
    {
        $key = trim((string) config('openai.api_key'));
        if ($key === '') {
            return $this->failure('missing_key', 'The assistant is not available until an OpenAI API key is configured.');
        }

        if (!function_exists('curl_init')) {
            app_log('error', 'PHP cURL extension is not available');

            return $this->failure('curl_missing', 'The server cannot reach the AI service because cURL is not enabled.');
        }

        $model = (string) config('openai.model');
        if (!preg_match('/^[A-Za-z0-9._-]{2,80}$/', $model)) {
            $model = 'gpt-4o-mini';
        }

        $payload = [
            'model' => $model,
            'store' => false,
            'instructions' => $instructions,
            'input' => $input,
            'max_output_tokens' => 700,
            'temperature' => 0.2,
            'text' => [
                'format' => [
                    'type' => 'json_schema',
                    'name' => 'support_reply',
                    'strict' => true,
                    'schema' => [
                        'type' => 'object',
                        'additionalProperties' => false,
                        'properties' => [
                            'answer' => ['type' => 'string'],
                            'supported' => ['type' => 'boolean'],
                            'suggest_human' => ['type' => 'boolean'],
                        ],
                        'required' => ['answer', 'supported', 'suggest_human'],
                    ],
                ],
            ],
        ];

        $result = $this->request($payload, $key);
        if (!$result['ok'] && $result['status'] === 400) {
            $blob = strtolower($result['raw']);
            $retry = false;
            if (str_contains($blob, 'temperature')) {
                unset($payload['temperature']);
                $retry = true;
            }
            if (str_contains($blob, 'json_schema') || str_contains($blob, 'text.format') || str_contains($blob, 'response_format')) {
                $payload['text'] = ['format' => ['type' => 'json_object']];
                $retry = true;
            }
            if ($retry) {
                $result = $this->request($payload, $key);
            }
        }

        if (!$result['ok']) {
            return $this->failure($result['error_code'], $result['public_message']);
        }

        $text = self::extractOutputText($result['payload']);
        if ($text === '') {
            app_log('error', 'OpenAI response did not include output text');

            return $this->failure('empty_output', 'The assistant returned an empty reply. Please try again.');
        }

        return [
            'ok' => true,
            'content' => $text,
            'error_code' => null,
            'public_message' => null,
        ];
    }

    public static function extractOutputText(array $payload): string
    {
        if (isset($payload['output_text']) && is_string($payload['output_text']) && trim($payload['output_text']) !== '') {
            return trim($payload['output_text']);
        }

        $chunks = [];
        foreach ($payload['output'] ?? [] as $item) {
            if (!is_array($item) || ($item['type'] ?? '') !== 'message') {
                continue;
            }
            foreach ($item['content'] ?? [] as $part) {
                if (is_array($part) && ($part['type'] ?? '') === 'output_text' && isset($part['text']) && is_string($part['text'])) {
                    $chunks[] = $part['text'];
                }
            }
        }

        return trim(implode("\n", $chunks));
    }

    private function request(array $payload, string $key): array
    {
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE);
        if ($body === false) {
            return [
                'ok' => false,
                'status' => 0,
                'raw' => '',
                'payload' => [],
                'error_code' => 'encode_failed',
                'public_message' => 'The assistant could not prepare that request.',
            ];
        }

        $ch = curl_init((string) config('openai.endpoint'));
        if ($ch === false) {
            return [
                'ok' => false,
                'status' => 0,
                'raw' => '',
                'payload' => [],
                'error_code' => 'curl_init',
                'public_message' => 'The assistant could not start a request. Please try again.',
            ];
        }

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $key,
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => (int) config('openai.timeout'),
            CURLOPT_CONNECTTIMEOUT => (int) config('openai.connect_timeout'),
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        ]);

        $raw = curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        if ($raw === false || $errno !== 0) {
            $timedOut = $errno === CURLE_OPERATION_TIMEDOUT;
            $ssl = in_array($errno, [CURLE_SSL_CONNECT_ERROR, CURLE_SSL_CERTPROBLEM, CURLE_SSL_CACERT], true);
            app_log('error', 'OpenAI request failed', ['curl' => $errno, 'detail' => $error]);

            $message = 'The assistant could not reach the AI service. Please try again.';
            if ($timedOut) {
                $message = 'The AI service took too long to respond. Please try again.';
            } elseif ($ssl) {
                $message = 'The server could not open a secure connection to OpenAI. Check the PHP SSL certificate bundle.';
            }

            return [
                'ok' => false,
                'status' => $status,
                'raw' => '',
                'payload' => [],
                'error_code' => 'curl_' . $errno,
                'public_message' => $message,
            ];
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            app_log('error', 'OpenAI returned a non-JSON response', ['status' => (string) $status]);

            return [
                'ok' => false,
                'status' => $status,
                'raw' => redact($raw),
                'payload' => [],
                'error_code' => 'bad_json',
                'public_message' => 'The assistant received an unexpected response. Please try again.',
            ];
        }

        if ($status < 200 || $status >= 300 || isset($decoded['error'])) {
            $apiMessage = '';
            if (isset($decoded['error']['message']) && is_string($decoded['error']['message'])) {
                $apiMessage = $decoded['error']['message'];
            }
            app_log('error', 'OpenAI returned an error', [
                'status' => (string) $status,
                'detail' => mb_substr($apiMessage, 0, 300),
            ]);

            return [
                'ok' => false,
                'status' => $status,
                'raw' => redact($raw),
                'payload' => $decoded,
                'error_code' => 'http_' . $status,
                'public_message' => $this->publicHttpMessage($status),
            ];
        }

        return [
            'ok' => true,
            'status' => $status,
            'raw' => '',
            'payload' => $decoded,
            'error_code' => null,
            'public_message' => null,
        ];
    }

    private function publicHttpMessage(int $status): string
    {
        return match (true) {
            $status === 401 || $status === 403 => 'OpenAI rejected the API key. Check OPENAI_API_KEY in the environment file.',
            $status === 429 => 'The AI service is busy right now. Please wait a moment and try again.',
            $status === 404 => 'The configured model or API endpoint was not found. Check OPENAI_MODEL.',
            default => 'The assistant could not answer just now. Please try again or contact support.',
        };
    }

    private function failure(string $code, string $message): array
    {
        return [
            'ok' => false,
            'content' => '',
            'error_code' => $code,
            'public_message' => $message,
        ];
    }
}
