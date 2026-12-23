<?php

namespace App\Domains\Vault\ManageDeals\Services;

use App\Interfaces\ServiceInterface;
use App\Models\DealFieldDefinition;
use App\Services\BaseService;

class UpdateDealFieldDefinition extends BaseService implements ServiceInterface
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
            'deal_field_definition_id' => 'required|integer|exists:deal_field_definitions,id',
            'name' => 'required|string|max:255',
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
     * Update a custom field definition.
     */
    public function execute(array $data): DealFieldDefinition
    {
        $this->validateRules($data);

        $definition = DealFieldDefinition::where('vault_id', $this->vault->id)
            ->findOrFail($data['deal_field_definition_id']);

        $definition->name = $data['name'];
        $definition->options = $data['options'] ?? null;
        $definition->save();

        return $definition;
    }
}
