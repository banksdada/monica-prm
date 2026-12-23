<?php

namespace App\Domains\Vault\ManageDeals\Services;

use App\Interfaces\ServiceInterface;
use App\Models\Deal;
use App\Models\DealLineItem;
use App\Services\BaseService;

class CreateDealLineItem extends BaseService implements ServiceInterface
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
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:65535',
            'quantity' => 'nullable|numeric|min:0.01|max:999999999999',
            'unit_price' => 'nullable|numeric|min:0|max:9999999999999',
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
     * Add a line item to a deal.
     */
    public function execute(array $data): DealLineItem
    {
        $this->validateRules($data);

        $deal = Deal::where('vault_id', $this->vault->id)
            ->findOrFail($data['deal_id']);

        $lineItem = DealLineItem::create([
            'deal_id' => $deal->id,
            'name' => $data['name'],
            'description' => $this->valueOrNull($data, 'description'),
            'quantity' => $data['quantity'] ?? 1,
            'unit_price' => $data['unit_price'] ?? 0,
            'position' => (int) DealLineItem::where('deal_id', $deal->id)->max('position') + 1,
        ]);

        $deal->touch();

        return $lineItem;
    }
}
