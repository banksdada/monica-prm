<?php

namespace Tests\Unit\Domains\Vault\ManageVaultSettings\Web\Controllers;

use App\Models\Vault;
use App\Models\Webhook;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class VaultSettingsWebhookControllerTest extends TestCase
{
    use DatabaseTransactions;

    /** @test */
    public function it_creates_pauses_and_deletes_a_webhook_from_the_settings_page(): void
    {
        $user = $this->createUser();
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_MANAGE, $this->createVault($user->account));

        $response = $this->actingAs($user)
            ->post('/vaults/'.$vault->id.'/settings/webhooks', [
                'name' => 'My website',
                'url' => 'https://example.com/hooks/crm',
                'events' => [Webhook::EVENT_DEAL_CREATED],
            ]);

        $response->assertStatus(201);
        $webhook = Webhook::latest()->first();
        $this->assertEquals($vault->id, $webhook->vault_id);
        $this->assertEquals([Webhook::EVENT_DEAL_CREATED], $webhook->events);

        $this->actingAs($user)
            ->put('/vaults/'.$vault->id.'/settings/webhooks/'.$webhook->id, ['active' => false])
            ->assertStatus(200);

        $this->assertEquals(false, $webhook->fresh()->active);

        $this->actingAs($user)
            ->delete('/vaults/'.$vault->id.'/settings/webhooks/'.$webhook->id)
            ->assertStatus(200);

        $this->assertDatabaseMissing('webhooks', ['id' => $webhook->id]);
    }

    /** @test */
    public function it_fails_if_the_user_is_not_a_manager(): void
    {
        $user = $this->createUser();
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_VIEW, $this->createVault($user->account));

        $this->actingAs($user)
            ->post('/vaults/'.$vault->id.'/settings/webhooks', [
                'name' => 'My website',
                'url' => 'https://example.com/hooks/crm',
            ])
            ->assertStatus(403);
    }
}
