<?php

namespace App\Domains\Vault\ManageWebhooks\Services;

use App\Domains\Vault\ManageWebhooks\Jobs\SendWebhook;
use App\Models\Deal;
use App\Models\Vault;
use App\Models\Webhook;

/**
 * Sends an event to every active webhook of a vault that listens to it.
 */
class DispatchWebhookEvent
{
    public function execute(Vault $vault, string $event, array $data): void
    {
        $vault->webhooks()
            ->where('active', true)
            ->get()
            ->filter(fn (Webhook $webhook) => $webhook->wantsEvent($event))
            ->each(fn (Webhook $webhook) => SendWebhook::dispatch($webhook->id, $event, [
                'event' => $event,
                'vault_id' => $vault->id,
                'occurred_at' => now()->toIso8601String(),
                'data' => $data,
            ]));
    }

    /**
     * The part of a deal that is exposed in webhook payloads.
     */
    public static function dealPayload(Deal $deal): array
    {
        return [
            'id' => $deal->id,
            'name' => $deal->name,
            'stage' => $deal->stage,
            'amount' => $deal->amount !== null ? (float) $deal->amount : null,
            'currency' => $deal->currency,
            'owner_id' => $deal->owner_id,
            'contact_id' => $deal->contact_id,
            'company_id' => $deal->company_id,
            'expected_close_date' => $deal->expected_close_date?->format('Y-m-d'),
            'closed_at' => $deal->closed_at?->toIso8601String(),
            'updated_at' => $deal->updated_at?->toIso8601String(),
        ];
    }
}
