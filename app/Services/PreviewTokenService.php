<?php

namespace App\Services;

class PreviewTokenService
{
    /**
     * Generate a signed preview token.
     * Valid for 1 hour by default.
     */
    public function generateToken(int $entryId, string $locale, string $slug, int $ttlMinutes = 60): string
    {
        $payload = [
            'entry_id' => $entryId,
            'locale' => $locale,
            'slug' => $slug,
            'exp' => time() + ($ttlMinutes * 60),
            'iat' => time(),
            'nonce' => bin2hex(random_bytes(8)),
        ];

        $encodedPayload = base64_encode(json_encode($payload));
        $signature = hash_hmac('sha256', $encodedPayload, config('app.key'));

        return $encodedPayload . '.' . $signature;
    }

    /**
     * Verifies the preview token and returns decoded payload if valid.
     */
    public function verifyToken(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 2) {
            return null;
        }

        [$encodedPayload, $signature] = $parts;

        $expectedSig = hash_hmac('sha256', $encodedPayload, config('app.key'));
        if (!hash_equals($expectedSig, $signature)) {
            return null;
        }

        $json = base64_decode($encodedPayload, true);
        if (!$json) {
            return null;
        }

        $payload = json_decode($json, true);
        if (!is_array($payload) || !isset($payload['exp']) || $payload['exp'] < time()) {
            return null; // Expired or malformed
        }

        return $payload;
    }

    /**
     * Builds full preview URL for frontend / headless application.
     */
    public function buildPreviewUrl(string $frontendUrl, int $entryId, string $locale, string $slug): string
    {
        $token = $this->generateToken($entryId, $locale, $slug);
        $cleanUrl = rtrim($frontendUrl, '/');

        return "{$cleanUrl}/api/preview?token={$token}&slug={$slug}&locale={$locale}";
    }
}
