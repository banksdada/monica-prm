<?php

namespace App\Domains\Vault\ManageDeals\Services;

use App\Interfaces\ServiceInterface;
use App\Models\DealSavedView;
use App\Services\BaseService;

class DestroyDealSavedView extends BaseService implements ServiceInterface
{
    /**
     * Get the validation rules that apply to the service.
     */
    public function rules(): array
    {
        return [
            'account_id' => 'required|uuid|exists:accounts,id',
            'vault_id' => 'required|uuid|exists:vaults,id',
            'author_id' => 'required|uuid|exists:users,id',
            'deal_saved_view_id' => 'required|integer|exists:deal_saved_views,id',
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
     * Delete one of the saved views of the user.
     */
    public function execute(array $data): bool
    {
        $this->validateRules($data);

        DealSavedView::where('vault_id', $this->vault->id)
            ->where('user_id', $this->author->id)
            ->findOrFail($data['deal_saved_view_id'])
            ->delete();

        return true;
    }
}
