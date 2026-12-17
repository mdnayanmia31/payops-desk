<?php

namespace App\Services;

class WebhookRedactor
{
    private const SENSITIVE = [
        'authorization', 'password', 'secret', 'token', 'apikey', 'pin',
        'cardnumber', 'pan', 'cvv', 'cvc', 'signature', 'cookie', 'verifysign',
    ];

    /**
     * @param  array<array-key, mixed>  $payload
     * @return array<array-key, mixed>
     */
    public function redact(array $payload): array
    {
        foreach ($payload as $key => $value) {
            $name = strtolower(str_replace(['-', '_'], '', (string) $key));
            if (str($name)->endsWith(self::SENSITIVE)) {
                $payload[$key] = '[redacted]';
            } elseif (is_array($value)) {
                $payload[$key] = $this->redact($value);
            }
        }

        return $payload;
    }
}
