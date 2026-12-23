<?php

namespace Tests\Unit\Domains\Vault\ManageWebhooks\Api\Controllers;

use App\Models\Vault;
use App\Models\Webhook;
use Tests\ApiTestCase;

class WebhookControllerTest extends ApiTestCase
{
    /** @test */
    public function it_creates_updates_lists_and_deletes_a_webhook(): void
    {
        $user = $this->createUser(['read', 'write']);
        $vault = Vault::factory()->create(['account_id' => $user->account_id]);
        $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $vault);

        $response = $this->post('/api/vaults/'.$vault->id.'/webhooks', [
            'name' => 'My website',
            'url' => 'https://example.com/hooks/crm',
            'events' => [Webhook::EVENT_DEAL_STAGE_CHANGED],
        ]);

        $response->assertStatus(201);
        $response->assertJsonPath('data.name', 'My website');
        $response->assertJsonPath('data.events.0', Webhook::EVENT_DEAL_STAGE_CHANGED);
        $this->assertNotEmpty($response->json('data.secret'));

        $webhook = Webhook::latest()->first();

        $this->get('/api/vaults/'.$vault->id.'/webhooks')
            ->assertStatus(200)
            ->assertJsonPath('data.0.id', $webhook->id);

        $this->put('/api/vaults/'.$vault->id.'/webhooks/'.$webhook->id, ['active' => false])
            ->assertStatus(200)
            ->assertJsonPath('data.active', false);

        $this->delete('/api/vaults/'.$vault->id.'/webhooks/'.$webhook->id)
            ->assertStatus(200);

        $this->assertDatabaseMissing('webhooks', ['id' => $webhook->id]);
    }

    /** @test */
    public function it_cant_access_a_webhook_of_another_account(): void
    {
        $this->createUser(['read']);
        $vault = Vault::factory()->create();
        $webhook = Webhook::create([
            'vault_id' => $vault->id,
            'name' => 'Other',
            'url' => 'https://example.com/hook',
            'secret' => 'secret',
        ]);

        $this->get('/api/vaults/'.$vault->id.'/webhooks/'.$webhook->id)
            ->assertResourceNotFound();
    }
}
