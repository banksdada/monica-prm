<?php

namespace App\Domains\Vault\ManageDeals\Services;

use App\Models\Deal;
use App\Models\DealFieldDefinition;
use App\Models\DealFieldValue;

/**
 * Stores the custom field values of a deal.
 *
 * Only definitions that belong to the vault of the deal are accepted.
 * An empty value removes the stored value.
 */
class SaveDealFieldValues
{
    public function execute(Deal $deal, array $customFields): void
    {
        $definitions = DealFieldDefinition::where('vault_id', $deal->vault_id)
            ->pluck('id');

        foreach ($customFields as $definitionId => $value) {
            if (! $definitions->contains((int) $definitionId)) {
                continue;
            }

            if ($value === null || $value === '') {
                DealFieldValue::where('deal_id', $deal->id)
                    ->where('deal_field_definition_id', $definitionId)
                    ->delete();

                continue;
            }

            DealFieldValue::updateOrCreate(
                [
                    'deal_id' => $deal->id,
                    'deal_field_definition_id' => $definitionId,
                ],
                ['value' => is_bool($value) ? ($value ? '1' : '0') : (string) $value],
            );
        }
    }
}
