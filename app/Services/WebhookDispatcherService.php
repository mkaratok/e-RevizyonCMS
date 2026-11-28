<?php

namespace App\Services;

use App\Models\Entry;
use App\Models\EntryTranslation;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WebhookDispatcherService
{
    /**
     * Dispatches an ISR invalidation webhook to configured frontend endpoint.
     */
    public function dispatchEntryEvent(string $event, Entry $entry, ?EntryTranslation $translation = null): void
    {
        $webhookUrl = config('cms.headless.webhook_url', env('CMS_HEADLESS_WEBHOOK_URL'));
        $webhookSecret = config('cms.headless.webhook_secret', env('CMS_HEADLESS_WEBHOOK_SECRET', config('app.key')));

        if (!$webhookUrl) {
            Log::info("CMS Webhook skipped (no webhook URL configured): {$event} for entry #{$entry->id}");
            return;
        }

        $translation = $translation ?? $entry->translation();
        $locale = $translation?->locale ?? 'all';
        $slug = $translation?->slug ?? '';

        $paths = ["/{$locale}/{$slug}"];
        if ($slug === '' || $slug === 'home' || $slug === 'anasayfa') {
            $paths = ["/{$locale}", "/"];
        } else {
            $paths[] = "/{$locale}";
        }

        $payload = [
            'event' => $event,
            'entry_id' => $entry->id,
            'type' => $entry->type,
            'locale' => $locale,
            'slug' => $slug,
            'paths' => array_values(array_unique($paths)),
            'timestamp' => now()->toISOString(),
        ];

        $jsonPayload = json_encode($payload);
        $signature = hash_hmac('sha256', $jsonPayload, $webhookSecret);

        try {
            Http::timeout(5)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'X-CMS-Signature' => "sha256={$signature}",
                    'X-CMS-Event' => $event,
                ])
                ->post($webhookUrl, $payload);

            Log::info("CMS Webhook dispatched successfully: {$event} for {$slug} [{$locale}]");
        } catch (\Throwable $e) {
            Log::warning("Failed to dispatch CMS webhook: " . $e->getMessage());
        }
    }
}
