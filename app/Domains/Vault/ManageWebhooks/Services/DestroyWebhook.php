<?php

namespace App\Domains\Vault\ManageWebhooks\Services;

use App\Interfaces\ServiceInterface;
use App\Models\Webhook;
use App\Services\BaseService;

class DestroyWebhook extends BaseService implements ServiceInterface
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
            'webhook_id' => 'required|integer|exists:webhooks,id',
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
     * Destroy a webhook.
     */
    public function execute(array $data): bool
    {
        $this->validateRules($data);

        Webhook::where('vault_id', $this->vault->id)
            ->findOrFail($data['webhook_id'])
            ->delete();

        return true;
    }
}
