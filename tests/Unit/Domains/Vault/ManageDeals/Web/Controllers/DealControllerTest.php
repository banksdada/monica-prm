<?php

namespace Tests\Unit\Domains\Vault\ManageDeals\Web\Controllers;

use App\Models\Deal;
use App\Models\Vault;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DealControllerTest extends TestCase
{
    use DatabaseTransactions;

    /** @test */
    public function it_displays_the_deals_pipeline(): void
    {
        $user = $this->createUser();
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_VIEW, $this->createVault($user->account));

        Deal::create([
            'vault_id' => $vault->id,
            'name' => 'Website redesign',
            'stage' => Deal::STAGE_PROPOSAL,
            'amount' => 1500,
            'currency' => 'GBP',
        ]);

        $this->actingAs($user)
            ->get('/vaults/'.$vault->id.'/deals')
            ->assertStatus(200);
    }

    /** @test */
    public function it_displays_a_deal(): void
    {
        $user = $this->createUser();
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_VIEW, $this->createVault($user->account));
        $deal = Deal::create([
            'vault_id' => $vault->id,
            'name' => 'Website redesign',
            'stage' => Deal::STAGE_PROPOSAL,
            'currency' => 'GBP',
        ]);

        $this->actingAs($user)
            ->get('/vaults/'.$vault->id.'/deals/'.$deal->id)
            ->assertStatus(200);
    }

    /** @test */
    public function it_displays_the_quote_of_a_deal(): void
    {
        $user = $this->createUser();
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_VIEW, $this->createVault($user->account));
        $deal = Deal::create([
            'vault_id' => $vault->id,
            'name' => 'Website redesign',
            'stage' => Deal::STAGE_PROPOSAL,
            'currency' => 'GBP',
        ]);
        $deal->lineItems()->create(['name' => 'Design work', 'quantity' => 2, 'unit_price' => 250]);

        $this->actingAs($user)
            ->get('/vaults/'.$vault->id.'/deals/'.$deal->id.'/quote')
            ->assertStatus(200)
            ->assertSee('Website redesign')
            ->assertSee('Design work')
            ->assertSee('GBP 500.00');
    }

    /** @test */
    public function it_cant_display_a_deal_from_another_vault(): void
    {
        $user = $this->createUser();
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_VIEW, $this->createVault($user->account));
        $otherVault = $this->createVault($user->account);
        $deal = Deal::create([
            'vault_id' => $otherVault->id,
            'name' => 'Not mine',
            'stage' => Deal::STAGE_LEAD,
            'currency' => 'GBP',
        ]);

        $this->actingAs($user)
            ->get('/vaults/'.$vault->id.'/deals/'.$deal->id)
            ->assertStatus(404);
    }
}
