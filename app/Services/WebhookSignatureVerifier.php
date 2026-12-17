<?php

namespace App\Services;

use App\Enums\WebhookSource;

class WebhookSignatureVerifier
{
    private const STRIPE_TOLERANCE_SECONDS = 300;

    public function verify(WebhookSource $source, string $body, string $secret, ?string $payops, ?string $stripe): bool
    {
        if ($source === WebhookSource::Stripe && $stripe !== null) {
            return $this->verifyStripe($body, $secret, $stripe);
        }

        $signature = preg_replace('/^sha256=/', '', trim($payops ?? ''));

        return hash_equals(hash_hmac('sha256', $body, $secret), (string) $signature);
    }

    private function verifyStripe(string $body, string $secret, string $header): bool
    {
        $timestamps = $signatures = [];
        foreach (explode(',', $header) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, '');
            if ($key === 't') {
                $timestamps[] = $value;
            } elseif ($key === 'v1') {
                $signatures[] = $value;
            }
        }

        if (count($timestamps) !== 1 || ! ctype_digit($timestamps[0])
            || abs(now()->getTimestamp() - (int) $timestamps[0]) > self::STRIPE_TOLERANCE_SECONDS) {
            return false;
        }

        // Stripe may include multiple v1 signatures during key rotation.
        $expected = hash_hmac('sha256', $timestamps[0].'.'.$body, $secret);
        foreach ($signatures as $signature) {
            if (hash_equals($expected, $signature)) {
                return true;
            }
        }

        return false;
    }
}
