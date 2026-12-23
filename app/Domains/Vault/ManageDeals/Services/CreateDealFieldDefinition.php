<?php

namespace App\Domains\Vault\ManageDeals\Services;

use App\Interfaces\ServiceInterface;
use App\Models\DealFieldDefinition;
use App\Services\BaseService;

class CreateDealFieldDefinition extends BaseService implements ServiceInterface
{
    private DealFieldDefinition $definition;

    /**
     * Get the validation rules that apply to the service.
     */
    public function rules(): array
    {
        return [
            'account_id' => 'required|uuid|exists:accounts,id',
            'author_id' => 'required|uuid|exists:users,id',
            'vault_id' => 'required|uuid|exists:vaults,id',
            'name' => 'required|string|max:255',
            'type' => 'required|in:'.implode(',', DealFieldDefinition::types()),
            'options' => 'nullable|array',
            'options.*' => 'string|max:255',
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
     * Create a custom field definition for the deals of a vault.
     */
    public function execute(array $data): DealFieldDefinition
    {
        $this->validateRules($data);

        $this->definition = DealFieldDefinition::create([
            'vault_id' => $this->vault->id,
            'name' => $data['name'],
            'type' => $data['type'],
            'options' => $data['options'] ?? null,
            'position' => (int) DealFieldDefinition::where('vault_id', $this->vault->id)->max('position') + 1,
        ]);

        return $this->definition;
    }
}
