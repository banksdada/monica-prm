<?php

namespace Tests\Unit\Domains\Vault\ManageDeals\Services;

use App\Domains\Vault\ManageDeals\Services\CreateDealTask;
use App\Domains\Vault\ManageDeals\Services\DestroyDealTask;
use App\Domains\Vault\ManageDeals\Services\ToggleDealTask;
use App\Exceptions\NotEnoughPermissionException;
use App\Models\Deal;
use App\Models\Vault;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DealTaskTest extends TestCase
{
    use DatabaseTransactions;

    /** @test */
    public function it_creates_toggles_and_deletes_a_task(): void
    {
        $user = $this->createUser();
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $this->createVault($user->account));
        $deal = Deal::create(['vault_id' => $vault->id, 'name' => 'A deal', 'stage' => Deal::STAGE_LEAD, 'currency' => 'USD']);

        $task = (new CreateDealTask)->execute([
            'account_id' => $user->account_id,
            'author_id' => $user->id,
            'vault_id' => $vault->id,
            'deal_id' => $deal->id,
            'label' => 'Send the proposal',
            'due_at' => '2026-02-01',
        ]);

        $this->assertDatabaseHas('deal_tasks', [
            'id' => $task->id,
            'deal_id' => $deal->id,
            'label' => 'Send the proposal',
            'completed' => false,
        ]);

        $toggled = (new ToggleDealTask)->execute([
            'account_id' => $user->account_id,
            'author_id' => $user->id,
            'vault_id' => $vault->id,
            'deal_id' => $deal->id,
            'deal_task_id' => $task->id,
        ]);

        $this->assertTrue($toggled->completed);
        $this->assertNotNull($toggled->completed_at);

        (new DestroyDealTask)->execute([
            'account_id' => $user->account_id,
            'author_id' => $user->id,
            'vault_id' => $vault->id,
            'deal_id' => $deal->id,
            'deal_task_id' => $task->id,
        ]);

        $this->assertDatabaseMissing('deal_tasks', ['id' => $task->id]);
    }

    /** @test */
    public function it_fails_if_the_user_cant_edit_the_vault(): void
    {
        $this->expectException(NotEnoughPermissionException::class);

        $user = $this->createUser();
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_VIEW, $this->createVault($user->account));
        $deal = Deal::create(['vault_id' => $vault->id, 'name' => 'A deal', 'stage' => Deal::STAGE_LEAD, 'currency' => 'USD']);

        (new CreateDealTask)->execute([
            'account_id' => $user->account_id,
            'author_id' => $user->id,
            'vault_id' => $vault->id,
            'deal_id' => $deal->id,
            'label' => 'A task',
        ]);
    }

    /** @test */
    public function it_fails_if_the_deal_is_not_in_the_vault(): void
    {
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);

        $user = $this->createUser();
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $this->createVault($user->account));
        $otherVault = $this->createVault($user->account);
        $deal = Deal::create(['vault_id' => $otherVault->id, 'name' => 'A deal', 'stage' => Deal::STAGE_LEAD, 'currency' => 'USD']);

        (new CreateDealTask)->execute([
            'account_id' => $user->account_id,
            'author_id' => $user->id,
            'vault_id' => $vault->id,
            'deal_id' => $deal->id,
            'label' => 'A task',
        ]);
    }
}
