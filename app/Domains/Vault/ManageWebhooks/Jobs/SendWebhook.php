<?php

namespace App\Domains\Vault\ManageWebhooks\Jobs;

use App\Models\Webhook;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Http;

class SendWebhook implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    public int $timeout = 20;

    public function __construct(
        public int $webhookId,
        public string $event,
        public array $payload,
    ) {}

    public function handle(): void
    {
        $webhook = Webhook::find($this->webhookId);

        if ($webhook === null || ! $webhook->wantsEvent($this->event)) {
            return;
        }

        $body = json_encode($this->payload);
        $signature = hash_hmac('sha256', $body, $webhook->secret);

        Http::withHeaders([
            'Content-Type' => 'application/json',
            'X-Monica-Event' => $this->event,
            'X-Monica-Signature' => 'sha256='.$signature,
        ])
            ->timeout(10)
            ->withBody($body, 'application/json')
            ->post($webhook->url);
    }
}
