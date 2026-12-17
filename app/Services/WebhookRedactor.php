<?php

namespace App\Services;

class WebhookRedactor
{
    private const SENSITIVE = [
        'authorization', 'password', 'secret', 'token', 'apikey', 'pin',
        'cardnumber', 'cardno', 'pan', 'cvv', 'cvc', 'signature', 'cookie', 'verifysign',
        'accountnumber', 'accountno', 'storepasswd', 'otp', 'privatekey',
    ];

    /**
     * @param  array<array-key, mixed>  $payload
     * @return array<array-key, mixed>
     */
    public function redact(array $payload): array
    {
        foreach ($payload as $key => $value) {
            $name = strtolower(str_replace(['-', '_'], '', (string) $key));
            if ($name === 'card' && is_array($value) && isset($value['number'])) {
                $value['number'] = '[redacted]';
            }
            if (str($name)->endsWith(self::SENSITIVE)) {
                $payload[$key] = '[redacted]';
            } elseif (is_array($value)) {
                $payload[$key] = $this->redact($value);
            }
        }

        return $payload;
    }
}
