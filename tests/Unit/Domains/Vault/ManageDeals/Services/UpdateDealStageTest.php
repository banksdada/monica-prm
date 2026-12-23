<?php

namespace Tests\Unit\Domains\Vault\ManageDeals\Services;

use App\Domains\Vault\ManageDeals\Services\UpdateDealStage;
use App\Exceptions\NotEnoughPermissionException;
use App\Models\Deal;
use App\Models\Vault;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class UpdateDealStageTest extends TestCase
{
    use DatabaseTransactions;

    /** @test */
    public function it_moves_a_deal_to_another_stage(): void
    {
        $user = $this->createUser();
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $this->createVault($user->account));

        $deal = Deal::create([
            'vault_id' => $vault->id,
            'name' => 'A deal',
            'stage' => Deal::STAGE_LEAD,
            'currency' => 'USD',
        ]);

        $updated = (new UpdateDealStage)->execute([
            'account_id' => $user->account_id,
            'author_id' => $user->id,
            'vault_id' => $vault->id,
            'deal_id' => $deal->id,
            'stage' => Deal::STAGE_WON,
        ]);

        $this->assertEquals(Deal::STAGE_WON, $updated->stage);
        $this->assertNotNull($updated->closed_at);

        $activity = \App\Models\DealActivity::where('deal_id', $deal->id)
            ->where('type', \App\Models\DealActivity::TYPE_STAGE_CHANGED)
            ->firstOrFail();
        $this->assertEquals(['from' => Deal::STAGE_LEAD, 'to' => Deal::STAGE_WON], $activity->metadata);
    }

    /** @test */
    public function it_reopens_a_deal_when_moved_back_to_an_open_stage(): void
    {
        $user = $this->createUser();
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $this->createVault($user->account));

        $deal = Deal::create([
            'vault_id' => $vault->id,
            'name' => 'A deal',
            'stage' => Deal::STAGE_LOST,
            'currency' => 'USD',
            'closed_at' => now(),
        ]);

        $updated = (new UpdateDealStage)->execute([
            'account_id' => $user->account_id,
            'author_id' => $user->id,
            'vault_id' => $vault->id,
            'deal_id' => $deal->id,
            'stage' => Deal::STAGE_NEGOTIATION,
        ]);

        $this->assertEquals(Deal::STAGE_NEGOTIATION, $updated->stage);
        $this->assertNull($updated->closed_at);
    }

    /** @test */
    public function it_dispatches_a_webhook_when_the_stage_changes(): void
    {
        \Illuminate\Support\Facades\Queue::fake();

        $user = $this->createUser();
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $this->createVault($user->account));
        $deal = Deal::create(['vault_id' => $vault->id, 'name' => 'A deal', 'stage' => Deal::STAGE_LEAD, 'currency' => 'USD']);

        \App\Models\Webhook::create([
            'vault_id' => $vault->id,
            'name' => 'My website',
            'url' => 'https://example.com/hooks/crm',
            'secret' => 'a-secret',
        ]);

        (new UpdateDealStage)->execute([
            'account_id' => $user->account_id,
            'author_id' => $user->id,
            'vault_id' => $vault->id,
            'deal_id' => $deal->id,
            'stage' => Deal::STAGE_WON,
        ]);

        \Illuminate\Support\Facades\Queue::assertPushed(\App\Domains\Vault\ManageWebhooks\Jobs\SendWebhook::class, function ($job) {
            return $job->event === \App\Models\Webhook::EVENT_DEAL_STAGE_CHANGED
                && $job->payload['data']['previous_stage'] === Deal::STAGE_LEAD;
        });
    }

    /** @test */
    public function it_fails_if_the_user_cant_edit_the_vault(): void
    {
        $this->expectException(NotEnoughPermissionException::class);

        $user = $this->createUser();
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_VIEW, $this->createVault($user->account));
        $deal = Deal::create([
            'vault_id' => $vault->id,
            'name' => 'A deal',
            'stage' => Deal::STAGE_LEAD,
            'currency' => 'USD',
        ]);

        (new UpdateDealStage)->execute([
            'account_id' => $user->account_id,
            'author_id' => $user->id,
            'vault_id' => $vault->id,
            'deal_id' => $deal->id,
            'stage' => Deal::STAGE_WON,
        ]);
    }
}
