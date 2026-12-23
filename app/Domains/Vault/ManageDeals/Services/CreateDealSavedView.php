<?php

namespace App\Domains\Vault\ManageDeals\Services;

use App\Interfaces\ServiceInterface;
use App\Models\DealSavedView;
use App\Services\BaseService;

class CreateDealSavedView extends BaseService implements ServiceInterface
{
    private DealSavedView $savedView;

    /**
     * Get the validation rules that apply to the service.
     */
    public function rules(): array
    {
        return [
            'account_id' => 'required|uuid|exists:accounts,id',
            'vault_id' => 'required|uuid|exists:vaults,id',
            'author_id' => 'required|uuid|exists:users,id',
            'name' => 'required|string|max:255',
            'filters' => 'nullable|array',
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
            'author_must_be_in_vault',
        ];
    }

    /**
     * Save the current filters of the deals page for a user.
     */
    public function execute(array $data): DealSavedView
    {
        $this->validateRules($data);

        $this->savedView = DealSavedView::create([
            'vault_id' => $this->vault->id,
            'user_id' => $this->author->id,
            'name' => $data['name'],
            'filters' => $data['filters'] ?? null,
        ]);

        return $this->savedView;
    }
}
