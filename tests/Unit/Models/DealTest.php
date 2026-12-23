<?php

namespace Tests\Unit\Models;

use App\Models\Deal;
use App\Models\Vault;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DealTest extends TestCase
{
    use DatabaseTransactions;

    /** @test */
    public function it_flags_an_open_deal_without_activity_as_rotting(): void
    {
        $deal = $this->createDeal(Deal::STAGE_PROPOSAL);
        Deal::where('id', $deal->id)->update(['updated_at' => now()->subDays(30)]);
        $deal->refresh();

        $this->assertTrue($deal->isRotting());
    }

    /** @test */
    public function it_does_not_flag_a_recent_deal(): void
    {
        $this->assertFalse($this->createDeal(Deal::STAGE_PROPOSAL)->isRotting());
    }

    /** @test */
    public function it_does_not_flag_a_closed_deal(): void
    {
        $deal = $this->createDeal(Deal::STAGE_WON);
        Deal::where('id', $deal->id)->update(['updated_at' => now()->subDays(30)]);
        $deal->refresh();

        $this->assertFalse($deal->isRotting());
    }

    /** @test */
    public function it_returns_the_probability_of_each_stage(): void
    {
        $this->assertEquals(10, Deal::probability(Deal::STAGE_LEAD));
        $this->assertEquals(50, Deal::probability(Deal::STAGE_PROPOSAL));
        $this->assertEquals(100, Deal::probability(Deal::STAGE_WON));
        $this->assertEquals(0, Deal::probability(Deal::STAGE_LOST));
        $this->assertEquals(0, Deal::probability('unknown'));
    }

    private function createDeal(string $stage): Deal
    {
        $vault = Vault::factory()->create();

        return Deal::create([
            'vault_id' => $vault->id,
            'name' => 'A deal',
            'stage' => $stage,
            'currency' => 'USD',
        ]);
    }
}
