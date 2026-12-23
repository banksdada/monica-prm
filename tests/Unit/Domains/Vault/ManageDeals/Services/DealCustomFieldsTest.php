<?php

namespace Tests\Unit\Domains\Vault\ManageDeals\Services;

use App\Domains\Vault\ManageDeals\Services\CreateDeal;
use App\Domains\Vault\ManageDeals\Services\CreateDealFieldDefinition;
use App\Domains\Vault\ManageDeals\Services\DestroyDealFieldDefinition;
use App\Domains\Vault\ManageDeals\Services\UpdateDeal;
use App\Exceptions\NotEnoughPermissionException;
use App\Models\Deal;
use App\Models\DealFieldDefinition;
use App\Models\Vault;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DealCustomFieldsTest extends TestCase
{
    use DatabaseTransactions;

    /** @test */
    public function it_creates_updates_and_destroys_a_field_definition(): void
    {
        $user = $this->createUser();
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $this->createVault($user->account));

        $definition = (new CreateDealFieldDefinition)->execute([
            'account_id' => $user->account_id,
            'author_id' => $user->id,
            'vault_id' => $vault->id,
            'name' => 'Source',
            'type' => DealFieldDefinition::TYPE_SELECT,
            'options' => ['Website', 'Referral'],
        ]);

        $this->assertDatabaseHas('deal_field_definitions', [
            'id' => $definition->id,
            'vault_id' => $vault->id,
            'name' => 'Source',
            'type' => 'select',
        ]);
        $this->assertEquals(['Website', 'Referral'], $definition->options);

        (new DestroyDealFieldDefinition)->execute([
            'account_id' => $user->account_id,
            'author_id' => $user->id,
            'vault_id' => $vault->id,
            'deal_field_definition_id' => $definition->id,
        ]);

        $this->assertDatabaseMissing('deal_field_definitions', ['id' => $definition->id]);
    }

    /** @test */
    public function it_fails_if_the_user_cant_edit_the_vault(): void
    {
        $this->expectException(NotEnoughPermissionException::class);

        $user = $this->createUser();
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_VIEW, $this->createVault($user->account));

        (new CreateDealFieldDefinition)->execute([
            'account_id' => $user->account_id,
            'author_id' => $user->id,
            'vault_id' => $vault->id,
            'name' => 'Source',
            'type' => DealFieldDefinition::TYPE_TEXT,
        ]);
    }

    /** @test */
    public function it_saves_updates_and_clears_the_values_of_a_deal(): void
    {
        $user = $this->createUser();
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $this->createVault($user->account));
        $definition = DealFieldDefinition::create([
            'vault_id' => $vault->id,
            'name' => 'Source',
            'type' => DealFieldDefinition::TYPE_TEXT,
        ]);

        $deal = (new CreateDeal)->execute([
            'account_id' => $user->account_id,
            'author_id' => $user->id,
            'vault_id' => $vault->id,
            'name' => 'A deal',
            'custom_fields' => [$definition->id => 'Website'],
        ]);

        $this->assertDatabaseHas('deal_field_values', [
            'deal_id' => $deal->id,
            'deal_field_definition_id' => $definition->id,
            'value' => 'Website',
        ]);

        (new UpdateDeal)->execute([
            'account_id' => $user->account_id,
            'author_id' => $user->id,
            'vault_id' => $vault->id,
            'deal_id' => $deal->id,
            'name' => 'A deal',
            'stage' => Deal::STAGE_LEAD,
            'currency' => 'USD',
            'custom_fields' => [$definition->id => 'Referral'],
        ]);

        $this->assertDatabaseHas('deal_field_values', [
            'deal_id' => $deal->id,
            'deal_field_definition_id' => $definition->id,
            'value' => 'Referral',
        ]);

        (new UpdateDeal)->execute([
            'account_id' => $user->account_id,
            'author_id' => $user->id,
            'vault_id' => $vault->id,
            'deal_id' => $deal->id,
            'name' => 'A deal',
            'stage' => Deal::STAGE_LEAD,
            'currency' => 'USD',
            'custom_fields' => [$definition->id => ''],
        ]);

        $this->assertDatabaseMissing('deal_field_values', [
            'deal_id' => $deal->id,
            'deal_field_definition_id' => $definition->id,
        ]);
    }

    /** @test */
    public function it_ignores_a_definition_from_another_vault(): void
    {
        $user = $this->createUser();
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $this->createVault($user->account));
        $otherVault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $this->createVault($user->account));

        $otherDefinition = DealFieldDefinition::create([
            'vault_id' => $otherVault->id,
            'name' => 'Other',
            'type' => DealFieldDefinition::TYPE_TEXT,
        ]);

        $deal = (new CreateDeal)->execute([
            'account_id' => $user->account_id,
            'author_id' => $user->id,
            'vault_id' => $vault->id,
            'name' => 'A deal',
            'custom_fields' => [$otherDefinition->id => 'Should not be saved'],
        ]);

        $this->assertDatabaseMissing('deal_field_values', [
            'deal_id' => $deal->id,
            'deal_field_definition_id' => $otherDefinition->id,
        ]);
    }
}
