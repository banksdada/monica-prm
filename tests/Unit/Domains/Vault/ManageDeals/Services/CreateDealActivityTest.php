<?php

namespace Tests\Unit\Domains\Vault\ManageDeals\Services;

use App\Domains\Vault\ManageDeals\Services\CreateDealActivity;
use App\Exceptions\NotEnoughPermissionException;
use App\Models\Deal;
use App\Models\DealActivity;
use App\Models\Vault;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CreateDealActivityTest extends TestCase
{
    use DatabaseTransactions;

    /** @test */
    public function it_adds_a_note_to_a_deal(): void
    {
        $user = $this->createUser();
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $this->createVault($user->account));
        $deal = Deal::create(['vault_id' => $vault->id, 'name' => 'A deal', 'stage' => Deal::STAGE_LEAD, 'currency' => 'USD']);

        $activity = (new CreateDealActivity)->execute([
            'account_id' => $user->account_id,
            'author_id' => $user->id,
            'vault_id' => $vault->id,
            'deal_id' => $deal->id,
            'body' => 'Called the client, they want a proposal.',
        ]);

        $this->assertDatabaseHas('deal_activities', [
            'id' => $activity->id,
            'deal_id' => $deal->id,
            'author_id' => $user->id,
            'type' => DealActivity::TYPE_NOTE,
            'body' => 'Called the client, they want a proposal.',
        ]);
    }

    /** @test */
    public function it_fails_if_the_user_cant_edit_the_vault(): void
    {
        $this->expectException(NotEnoughPermissionException::class);

        $user = $this->createUser();
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_VIEW, $this->createVault($user->account));
        $deal = Deal::create(['vault_id' => $vault->id, 'name' => 'A deal', 'stage' => Deal::STAGE_LEAD, 'currency' => 'USD']);

        (new CreateDealActivity)->execute([
            'account_id' => $user->account_id,
            'author_id' => $user->id,
            'vault_id' => $vault->id,
            'deal_id' => $deal->id,
            'body' => 'A note',
        ]);
    }
}
