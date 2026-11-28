<?php

namespace App\Observers;

use App\Models\Entry;
use App\Services\WebhookDispatcherService;

class EntryObserver
{
    public function __construct(
        protected WebhookDispatcherService $webhookDispatcher
    ) {}

    public function created(Entry $entry): void
    {
        $this->webhookDispatcher->dispatchEntryEvent('entry.created', $entry);
    }

    public function updated(Entry $entry): void
    {
        $event = $entry->wasChanged('status') && $entry->status === 'published'
            ? 'entry.published'
            : 'entry.updated';

        $this->webhookDispatcher->dispatchEntryEvent($event, $entry);
    }

    public function deleted(Entry $entry): void
    {
        $this->webhookDispatcher->dispatchEntryEvent('entry.deleted', $entry);
    }
}
