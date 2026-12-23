<?php

namespace App\Domains\Vault\ManageDeals\Services;

use App\Interfaces\ServiceInterface;
use App\Models\Deal;
use App\Models\DealLineItem;
use App\Services\BaseService;

class UpdateDealLineItem extends BaseService implements ServiceInterface
{
    /**
     * Get the validation rules that apply to the service.
     */
    public function rules(): array
    {
        return [
            'account_id' => 'required|uuid|exists:accounts,id',
            'author_id' => 'required|uuid|exists:users,id',
            'vault_id' => 'required|uuid|exists:vaults,id',
            'deal_id' => 'required|integer|exists:deals,id',
            'deal_line_item_id' => 'required|integer|exists:deal_line_items,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:65535',
            'quantity' => 'required|numeric|min:0.01|max:999999999999',
            'unit_price' => 'required|numeric|min:0|max:9999999999999',
        ];
    }

    /**
     * Get the permissions that apply to the user calling the service.
     */
    public function permissions(): array
    {
        return [
            'author_must_belong_to_account',
            'vault_must_belong_to_account',
            'author_must_be_vault_editor',
        ];
    }

    /**
     * Update a line item of a deal.
     */
    public function execute(array $data): DealLineItem
    {
        $this->validateRules($data);

        $deal = Deal::where('vault_id', $this->vault->id)
            ->findOrFail($data['deal_id']);

        $lineItem = $deal->lineItems()->findOrFail($data['deal_line_item_id']);

        $lineItem->name = $data['name'];
        $lineItem->description = $this->valueOrNull($data, 'description');
        $lineItem->quantity = $data['quantity'];
        $lineItem->unit_price = $data['unit_price'];
        $lineItem->save();

        $deal->touch();

        return $lineItem;
    }
}
