<?php

namespace Tests\Unit\Domains\Vault\ManageWebhooks\Jobs;

use App\Domains\Vault\ManageWebhooks\Jobs\SendWebhook;
use App\Models\Vault;
use App\Models\Webhook;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SendWebhookTest extends TestCase
{
    use DatabaseTransactions;

    /** @test */
    public function it_posts_the_payload_with_a_signature(): void
    {
        Http::fake();

        $vault = Vault::factory()->create();
        $webhook = Webhook::create([
            'vault_id' => $vault->id,
            'name' => 'My website',
            'url' => 'https://example.com/hooks/crm',
            'secret' => 'a-secret',
        ]);

        $payload = ['event' => Webhook::EVENT_DEAL_CREATED, 'data' => ['id' => 1]];

        (new SendWebhook($webhook->id, Webhook::EVENT_DEAL_CREATED, $payload))->handle();

        Http::assertSent(function ($request) use ($webhook, $payload) {
            $expected = 'sha256='.hash_hmac('sha256', json_encode($payload), $webhook->secret);

            return $request->url() === 'https://example.com/hooks/crm'
                && $request->method() === 'POST'
                && $request->header('X-Monica-Event')[0] === Webhook::EVENT_DEAL_CREATED
                && $request->header('X-Monica-Signature')[0] === $expected
                && $request->body() === json_encode($payload);
        });
    }

    /** @test */
    public function it_does_nothing_when_the_webhook_is_deleted(): void
    {
        Http::fake();

        (new SendWebhook(999999, Webhook::EVENT_DEAL_CREATED, ['event' => Webhook::EVENT_DEAL_CREATED]))->handle();

        Http::assertNothingSent();
    }

    /** @test */
    public function it_does_nothing_when_the_webhook_does_not_listen_to_the_event(): void
    {
        Http::fake();

        $vault = Vault::factory()->create();
        $webhook = Webhook::create([
            'vault_id' => $vault->id,
            'name' => 'My website',
            'url' => 'https://example.com/hooks/crm',
            'secret' => 'a-secret',
            'events' => [Webhook::EVENT_DEAL_DELETED],
        ]);

        (new SendWebhook($webhook->id, Webhook::EVENT_DEAL_CREATED, ['event' => Webhook::EVENT_DEAL_CREATED]))->handle();

        Http::assertNothingSent();
    }
}
