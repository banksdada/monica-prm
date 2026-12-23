<?php

namespace App\Domains\Vault\ManageDeals\Services;

use App\Models\Deal;
use App\Models\DealActivity;
use App\Models\User;

/**
 * Internal helper used by the other deal services to keep a history of
 * what happened on a deal. It doesn't check permissions itself: callers
 * have already done it.
 */
class RecordDealActivity
{
    public function execute(Deal $deal, ?User $author, string $type, ?string $body = null, array $metadata = []): DealActivity
    {
        return DealActivity::create([
            'deal_id' => $deal->id,
            'author_id' => $author?->id,
            'type' => $type,
            'body' => $body,
            'metadata' => $metadata === [] ? null : $metadata,
        ]);
    }
}
