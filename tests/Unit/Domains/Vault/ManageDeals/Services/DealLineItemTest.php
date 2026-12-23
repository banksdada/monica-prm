<?php

namespace Tests\Unit\Domains\Vault\ManageDeals\Services;

use App\Domains\Vault\ManageDeals\Services\CreateDealLineItem;
use App\Domains\Vault\ManageDeals\Services\DestroyDealLineItem;
use App\Domains\Vault\ManageDeals\Services\UpdateDealLineItem;
use App\Exceptions\NotEnoughPermissionException;
use App\Models\Deal;
use App\Models\Vault;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DealLineItemTest extends TestCase
{
    use DatabaseTransactions;

    /** @test */
    public function it_creates_updates_and_deletes_a_line_item(): void
    {
        $user = $this->createUser();
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $this->createVault($user->account));
        $deal = Deal::create(['vault_id' => $vault->id, 'name' => 'A deal', 'stage' => Deal::STAGE_LEAD, 'currency' => 'GBP']);

        $item = (new CreateDealLineItem)->execute([
            'account_id' => $user->account_id,
            'author_id' => $user->id,
            'vault_id' => $vault->id,
            'deal_id' => $deal->id,
            'name' => 'Design work',
            'quantity' => 2,
            'unit_price' => 250,
        ]);

        $this->assertDatabaseHas('deal_line_items', [
            'id' => $item->id,
            'deal_id' => $deal->id,
            'name' => 'Design work',
        ]);
        $this->assertEquals(500.0, $item->total());

        $updated = (new UpdateDealLineItem)->execute([
            'account_id' => $user->account_id,
            'author_id' => $user->id,
            'vault_id' => $vault->id,
            'deal_id' => $deal->id,
            'deal_line_item_id' => $item->id,
            'name' => 'Design work',
            'quantity' => 3,
            'unit_price' => 100,
        ]);

        $this->assertEquals(300.0, $updated->total());

        (new DestroyDealLineItem)->execute([
            'account_id' => $user->account_id,
            'author_id' => $user->id,
            'vault_id' => $vault->id,
            'deal_id' => $deal->id,
            'deal_line_item_id' => $item->id,
        ]);

        $this->assertDatabaseMissing('deal_line_items', ['id' => $item->id]);
    }

    /** @test */
    public function it_fails_if_the_user_cant_edit_the_vault(): void
    {
        $this->expectException(NotEnoughPermissionException::class);

        $user = $this->createUser();
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_VIEW, $this->createVault($user->account));
        $deal = Deal::create(['vault_id' => $vault->id, 'name' => 'A deal', 'stage' => Deal::STAGE_LEAD, 'currency' => 'GBP']);

        (new CreateDealLineItem)->execute([
            'account_id' => $user->account_id,
            'author_id' => $user->id,
            'vault_id' => $vault->id,
            'deal_id' => $deal->id,
            'name' => 'Design work',
        ]);
    }
}
