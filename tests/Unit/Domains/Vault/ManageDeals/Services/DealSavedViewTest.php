<?php

namespace Tests\Unit\Domains\Vault\ManageDeals\Services;

use App\Domains\Vault\ManageDeals\Services\CreateDealSavedView;
use App\Domains\Vault\ManageDeals\Services\DestroyDealSavedView;
use App\Models\DealSavedView;
use App\Models\Vault;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DealSavedViewTest extends TestCase
{
    use DatabaseTransactions;

    /** @test */
    public function it_saves_and_deletes_a_view(): void
    {
        $user = $this->createUser();
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_VIEW, $this->createVault($user->account));

        $view = (new CreateDealSavedView)->execute([
            'account_id' => $user->account_id,
            'author_id' => $user->id,
            'vault_id' => $vault->id,
            'name' => 'My open deals',
            'filters' => ['status' => 'open', 'owner_id' => $user->id],
        ]);

        $this->assertDatabaseHas('deal_saved_views', [
            'id' => $view->id,
            'vault_id' => $vault->id,
            'user_id' => $user->id,
            'name' => 'My open deals',
        ]);
        $this->assertEquals(['status' => 'open', 'owner_id' => $user->id], $view->filters);

        (new DestroyDealSavedView)->execute([
            'account_id' => $user->account_id,
            'author_id' => $user->id,
            'vault_id' => $vault->id,
            'deal_saved_view_id' => $view->id,
        ]);

        $this->assertDatabaseMissing('deal_saved_views', ['id' => $view->id]);
    }

    /** @test */
    public function it_cant_delete_a_view_of_another_user(): void
    {
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);

        $user = $this->createUser();
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_VIEW, $this->createVault($user->account));
        $other = \App\Models\User::factory()->create(['account_id' => $user->account_id]);
        $this->setPermissionInVault($other, Vault::PERMISSION_VIEW, $vault);

        $view = DealSavedView::create([
            'vault_id' => $vault->id,
            'user_id' => $other->id,
            'name' => 'Their view',
        ]);

        (new DestroyDealSavedView)->execute([
            'account_id' => $user->account_id,
            'author_id' => $user->id,
            'vault_id' => $vault->id,
            'deal_saved_view_id' => $view->id,
        ]);
    }
}
