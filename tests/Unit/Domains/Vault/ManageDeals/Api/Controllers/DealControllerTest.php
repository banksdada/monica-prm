<?php

namespace Tests\Unit\Domains\Vault\ManageDeals\Api\Controllers;

use App\Models\Deal;
use App\Models\Vault;
use Tests\ApiTestCase;

class DealControllerTest extends ApiTestCase
{
    /** @test */
    public function it_lists_the_deals_of_a_vault(): void
    {
        $user = $this->createUser(['read']);
        $vault = Vault::factory()->create(['account_id' => $user->account_id]);

        $deal = Deal::create([
            'vault_id' => $vault->id,
            'name' => 'Website redesign',
            'stage' => Deal::STAGE_QUALIFIED,
            'amount' => 1500,
            'currency' => 'GBP',
        ]);

        $response = $this->get('/api/vaults/'.$vault->id.'/deals');

        $response->assertStatus(200);
        $response->assertJsonPath('data.0.id', $deal->id);
        $response->assertJsonPath('data.0.name', 'Website redesign');
        $response->assertJsonPath('data.0.stage', Deal::STAGE_QUALIFIED);
    }

    /** @test */
    public function it_filters_the_deals_by_stage(): void
    {
        $user = $this->createUser(['read']);
        $vault = Vault::factory()->create(['account_id' => $user->account_id]);

        Deal::create(['vault_id' => $vault->id, 'name' => 'Lead deal', 'stage' => Deal::STAGE_LEAD, 'currency' => 'USD']);
        $won = Deal::create(['vault_id' => $vault->id, 'name' => 'Won deal', 'stage' => Deal::STAGE_WON, 'currency' => 'USD']);

        $response = $this->get('/api/vaults/'.$vault->id.'/deals?stage=won');

        $response->assertStatus(200);
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.id', $won->id);
    }

    /** @test */
    public function it_stores_a_deal(): void
    {
        $user = $this->createUser(['write']);
        $vault = Vault::factory()->create(['account_id' => $user->account_id]);
        $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $vault);

        $response = $this->post('/api/vaults/'.$vault->id.'/deals', [
            'name' => 'New retainer',
            'stage' => Deal::STAGE_PROPOSAL,
            'amount' => 2500,
            'currency' => 'GBP',
            'expected_close_date' => '2026-03-15',
        ]);

        $response->assertStatus(201);
        $response->assertJsonPath('data.name', 'New retainer');
        $response->assertJsonPath('data.stage', Deal::STAGE_PROPOSAL);
        $response->assertJsonPath('data.owner.id', $user->id);
        $response->assertJsonPath('data.is_rotting', false);

        $this->assertDatabaseHas('deals', [
            'vault_id' => $vault->id,
            'name' => 'New retainer',
            'stage' => Deal::STAGE_PROPOSAL,
            'currency' => 'GBP',
        ]);
    }

    /** @test */
    public function it_updates_a_deal(): void
    {
        $user = $this->createUser(['write']);
        $vault = Vault::factory()->create(['account_id' => $user->account_id]);
        $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $vault);

        $deal = Deal::create(['vault_id' => $vault->id, 'name' => 'Old name', 'stage' => Deal::STAGE_LEAD, 'currency' => 'USD']);

        $response = $this->put('/api/vaults/'.$vault->id.'/deals/'.$deal->id, [
            'name' => 'New name',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('data.name', 'New name');
        $response->assertJsonPath('data.stage', Deal::STAGE_LEAD);
    }

    /** @test */
    public function it_moves_a_deal_to_another_stage(): void
    {
        $user = $this->createUser(['write']);
        $vault = Vault::factory()->create(['account_id' => $user->account_id]);
        $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $vault);

        $deal = Deal::create(['vault_id' => $vault->id, 'name' => 'A deal', 'stage' => Deal::STAGE_LEAD, 'currency' => 'USD']);

        $response = $this->put('/api/vaults/'.$vault->id.'/deals/'.$deal->id.'/stage', [
            'stage' => Deal::STAGE_WON,
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('data.stage', Deal::STAGE_WON);
    }

    /** @test */
    public function it_deletes_a_deal(): void
    {
        $user = $this->createUser(['write']);
        $vault = Vault::factory()->create(['account_id' => $user->account_id]);
        $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $vault);

        $deal = Deal::create(['vault_id' => $vault->id, 'name' => 'A deal', 'stage' => Deal::STAGE_LEAD, 'currency' => 'USD']);

        $this->delete('/api/vaults/'.$vault->id.'/deals/'.$deal->id)
            ->assertStatus(200);

        $this->assertDatabaseMissing('deals', ['id' => $deal->id]);
    }

    /** @test */
    public function it_lists_and_adds_activities_to_a_deal(): void
    {
        $user = $this->createUser(['read', 'write']);
        $vault = Vault::factory()->create(['account_id' => $user->account_id]);
        $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $vault);
        $deal = Deal::create(['vault_id' => $vault->id, 'name' => 'A deal', 'stage' => Deal::STAGE_LEAD, 'currency' => 'USD']);

        $this->post('/api/vaults/'.$vault->id.'/deals/'.$deal->id.'/activities', ['body' => 'First note'])
            ->assertStatus(201)
            ->assertJsonPath('data.type', 'note')
            ->assertJsonPath('data.body', 'First note');

        $this->get('/api/vaults/'.$vault->id.'/deals/'.$deal->id.'/activities')
            ->assertStatus(200)
            ->assertJsonPath('data.0.body', 'First note')
            ->assertJsonPath('data.0.author.id', $user->id);
    }

    /** @test */
    public function it_deletes_an_activity(): void
    {
        $user = $this->createUser(['read', 'write']);
        $vault = Vault::factory()->create(['account_id' => $user->account_id]);
        $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $vault);
        $deal = Deal::create(['vault_id' => $vault->id, 'name' => 'A deal', 'stage' => Deal::STAGE_LEAD, 'currency' => 'USD']);
        $activity = \App\Models\DealActivity::create([
            'deal_id' => $deal->id,
            'author_id' => $user->id,
            'type' => \App\Models\DealActivity::TYPE_NOTE,
            'body' => 'A note',
        ]);

        $this->delete('/api/vaults/'.$vault->id.'/deals/'.$deal->id.'/activities/'.$activity->id)
            ->assertStatus(200);

        $this->assertDatabaseMissing('deal_activities', ['id' => $activity->id]);
    }

    /** @test */
    public function it_manages_the_tasks_of_a_deal(): void
    {
        $user = $this->createUser(['read', 'write']);
        $vault = Vault::factory()->create(['account_id' => $user->account_id]);
        $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $vault);
        $deal = Deal::create(['vault_id' => $vault->id, 'name' => 'A deal', 'stage' => Deal::STAGE_LEAD, 'currency' => 'USD']);

        $response = $this->post('/api/vaults/'.$vault->id.'/deals/'.$deal->id.'/tasks', ['label' => 'Send proposal']);
        $response->assertStatus(201);
        $taskId = $response->json('data.id');

        $this->get('/api/vaults/'.$vault->id.'/deals/'.$deal->id.'/tasks')
            ->assertStatus(200)
            ->assertJsonPath('data.0.label', 'Send proposal');

        $this->put('/api/vaults/'.$vault->id.'/deals/'.$deal->id.'/tasks/'.$taskId.'/toggle')
            ->assertStatus(200)
            ->assertJsonPath('data.completed', true);

        $this->delete('/api/vaults/'.$vault->id.'/deals/'.$deal->id.'/tasks/'.$taskId)
            ->assertStatus(200);

        $this->assertDatabaseMissing('deal_tasks', ['id' => $taskId]);
    }

    /** @test */
    public function it_manages_the_line_items_of_a_deal(): void
    {
        $user = $this->createUser(['read', 'write']);
        $vault = Vault::factory()->create(['account_id' => $user->account_id]);
        $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $vault);
        $deal = Deal::create(['vault_id' => $vault->id, 'name' => 'A deal', 'stage' => Deal::STAGE_LEAD, 'currency' => 'GBP']);

        $response = $this->post('/api/vaults/'.$vault->id.'/deals/'.$deal->id.'/lineItems', [
            'name' => 'Design work',
            'quantity' => 2,
            'unit_price' => 250,
        ]);
        $response->assertStatus(201);
        $response->assertJsonPath('data.total', 500);
        $itemId = $response->json('data.id');

        $this->get('/api/vaults/'.$vault->id.'/deals/'.$deal->id.'/lineItems')
            ->assertStatus(200)
            ->assertJsonPath('data.0.name', 'Design work');

        $this->delete('/api/vaults/'.$vault->id.'/deals/'.$deal->id.'/lineItems/'.$itemId)
            ->assertStatus(200);

        $this->assertDatabaseMissing('deal_line_items', ['id' => $itemId]);
    }

    /** @test */
    public function it_cant_access_a_vault_of_another_account(): void
    {
        $this->createUser(['read']);
        $vault = Vault::factory()->create();

        $this->get('/api/vaults/'.$vault->id.'/deals')
            ->assertResourceNotFound();
    }

    /** @test */
    public function it_cant_create_a_deal_without_the_write_ability(): void
    {
        $user = $this->createUser(['read']);
        $vault = Vault::factory()->create(['account_id' => $user->account_id]);
        $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $vault);

        $this->post('/api/vaults/'.$vault->id.'/deals', ['name' => 'A deal'])
            ->assertStatus(403);
    }
}
