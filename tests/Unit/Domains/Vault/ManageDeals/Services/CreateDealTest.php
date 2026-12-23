<?php

namespace Tests\Unit\Domains\Vault\ManageDeals\Services;

use App\Domains\Vault\ManageDeals\Services\CreateDeal;
use App\Exceptions\NotEnoughPermissionException;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\Vault;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CreateDealTest extends TestCase
{
    use DatabaseTransactions;

    /** @test */
    public function it_creates_a_deal(): void
    {
        $user = $this->createUser();
        $vault = $this->createVault($user->account);
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $vault);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);

        $deal = (new CreateDeal)->execute([
            'account_id' => $user->account_id,
            'author_id' => $user->id,
            'vault_id' => $vault->id,
            'contact_id' => $contact->id,
            'name' => 'Website redesign',
            'description' => 'A full redesign of the website',
            'stage' => Deal::STAGE_QUALIFIED,
            'amount' => 1500,
            'currency' => 'GBP',
            'expected_close_date' => '2026-02-01',
        ]);

        $this->assertDatabaseHas('deals', [
            'id' => $deal->id,
            'vault_id' => $vault->id,
            'contact_id' => $contact->id,
            'name' => 'Website redesign',
            'stage' => Deal::STAGE_QUALIFIED,
            'currency' => 'GBP',
        ]);
        $this->assertEquals('1500.00', $deal->amount);
        $this->assertEquals('2026-02-01', $deal->expected_close_date->format('Y-m-d'));
        $this->assertNull($deal->closed_at);
        $this->assertEquals(1, $deal->position);
        $this->assertEquals($user->id, $deal->owner_id);
    }

    /** @test */
    public function it_assigns_another_owner_from_the_account(): void
    {
        $user = $this->createUser();
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $this->createVault($user->account));
        $owner = \App\Models\User::factory()->create(['account_id' => $user->account_id]);

        $deal = (new CreateDeal)->execute([
            'account_id' => $user->account_id,
            'author_id' => $user->id,
            'vault_id' => $vault->id,
            'owner_id' => $owner->id,
            'name' => 'A deal',
        ]);

        $this->assertEquals($owner->id, $deal->owner_id);
    }

    /** @test */
    public function it_fails_if_the_owner_doesnt_belong_to_the_account(): void
    {
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);

        $user = $this->createUser();
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $this->createVault($user->account));
        $owner = \App\Models\User::factory()->create();

        (new CreateDeal)->execute([
            'account_id' => $user->account_id,
            'author_id' => $user->id,
            'vault_id' => $vault->id,
            'owner_id' => $owner->id,
            'name' => 'A deal',
        ]);
    }

    /** @test */
    public function it_marks_a_deal_as_closed_when_created_in_a_closed_stage(): void
    {
        $user = $this->createUser();
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $this->createVault($user->account));

        $deal = (new CreateDeal)->execute([
            'account_id' => $user->account_id,
            'author_id' => $user->id,
            'vault_id' => $vault->id,
            'name' => 'Signed retainer',
            'stage' => Deal::STAGE_WON,
        ]);

        $this->assertNotNull($deal->closed_at);
        $this->assertEquals('USD', $deal->currency);
    }

    /** @test */
    public function it_fails_if_the_user_cant_edit_the_vault(): void
    {
        $this->expectException(NotEnoughPermissionException::class);

        $user = $this->createUser();
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_VIEW, $this->createVault($user->account));

        (new CreateDeal)->execute([
            'account_id' => $user->account_id,
            'author_id' => $user->id,
            'vault_id' => $vault->id,
            'name' => 'A deal',
        ]);
    }

    /** @test */
    public function it_fails_if_the_contact_is_not_in_the_vault(): void
    {
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);

        $user = $this->createUser();
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $this->createVault($user->account));
        $contact = Contact::factory()->create();

        (new CreateDeal)->execute([
            'account_id' => $user->account_id,
            'author_id' => $user->id,
            'vault_id' => $vault->id,
            'contact_id' => $contact->id,
            'name' => 'A deal',
        ]);
    }

    /** @test */
    public function it_fails_if_the_stage_is_unknown(): void
    {
        $this->expectException(ValidationException::class);

        $user = $this->createUser();
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $this->createVault($user->account));

        (new CreateDeal)->execute([
            'account_id' => $user->account_id,
            'author_id' => $user->id,
            'vault_id' => $vault->id,
            'name' => 'A deal',
            'stage' => 'not-a-stage',
        ]);
    }
}
