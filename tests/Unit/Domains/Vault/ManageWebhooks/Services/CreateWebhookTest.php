<?php

namespace Tests\Unit\Domains\Vault\ManageWebhooks\Services;

use App\Domains\Vault\ManageWebhooks\Services\CreateWebhook;
use App\Exceptions\NotEnoughPermissionException;
use App\Models\Vault;
use App\Models\Webhook;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CreateWebhookTest extends TestCase
{
    use DatabaseTransactions;

    /** @test */
    public function it_creates_a_webhook(): void
    {
        $user = $this->createUser();
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $this->createVault($user->account));

        $webhook = (new CreateWebhook)->execute([
            'account_id' => $user->account_id,
            'author_id' => $user->id,
            'vault_id' => $vault->id,
            'name' => 'My website',
            'url' => 'https://example.com/hooks/crm',
            'events' => [Webhook::EVENT_DEAL_STAGE_CHANGED],
        ]);

        $this->assertDatabaseHas('webhooks', [
            'id' => $webhook->id,
            'vault_id' => $vault->id,
            'name' => 'My website',
            'url' => 'https://example.com/hooks/crm',
            'active' => true,
        ]);
        $this->assertNotEmpty($webhook->secret);
        $this->assertEquals([Webhook::EVENT_DEAL_STAGE_CHANGED], $webhook->events);
        $this->assertTrue($webhook->wantsEvent(Webhook::EVENT_DEAL_STAGE_CHANGED));
        $this->assertFalse($webhook->wantsEvent(Webhook::EVENT_DEAL_CREATED));
    }

    /** @test */
    public function it_subscribes_to_every_event_when_no_event_is_given(): void
    {
        $user = $this->createUser();
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $this->createVault($user->account));

        $webhook = (new CreateWebhook)->execute([
            'account_id' => $user->account_id,
            'author_id' => $user->id,
            'vault_id' => $vault->id,
            'name' => 'Everything',
            'url' => 'https://example.com/hooks/all',
        ]);

        $this->assertTrue($webhook->wantsEvent(Webhook::EVENT_DEAL_CREATED));
        $this->assertTrue($webhook->wantsEvent(Webhook::EVENT_DEAL_DELETED));
    }

    /** @test */
    public function it_fails_if_the_user_cant_edit_the_vault(): void
    {
        $this->expectException(NotEnoughPermissionException::class);

        $user = $this->createUser();
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_VIEW, $this->createVault($user->account));

        (new CreateWebhook)->execute([
            'account_id' => $user->account_id,
            'author_id' => $user->id,
            'vault_id' => $vault->id,
            'name' => 'My website',
            'url' => 'https://example.com/hooks/crm',
        ]);
    }
}
