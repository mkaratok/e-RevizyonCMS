<?php

namespace App\Observers;

use App\Models\EntryTranslation;
use App\Services\WebhookDispatcherService;

class EntryTranslationObserver
{
    public function __construct(
        protected WebhookDispatcherService $webhookDispatcher
    ) {}

    public function saved(EntryTranslation $translation): void
    {
        if ($translation->entry) {
            $this->webhookDispatcher->dispatchEntryEvent('entry.translation_updated', $translation->entry, $translation);
        }
    }

    public function deleted(EntryTranslation $translation): void
    {
        if ($translation->entry) {
            $this->webhookDispatcher->dispatchEntryEvent('entry.translation_deleted', $translation->entry, $translation);
        }
    }
}
