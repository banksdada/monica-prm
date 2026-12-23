<?php

namespace App\Domains\Vault\ManageWebhooks\Services;

use App\Interfaces\ServiceInterface;
use App\Models\Webhook;
use App\Services\BaseService;

class UpdateWebhook extends BaseService implements ServiceInterface
{
    private Webhook $webhook;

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
            'name' => 'required|string|max:255',
            'url' => 'required|url|max:2048',
            'events' => 'nullable|array',
            'events.*' => 'in:'.implode(',', Webhook::events()),
            'active' => 'required|boolean',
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
     * Update a webhook.
     */
    public function execute(array $data): Webhook
    {
        $this->validateRules($data);

        $this->webhook = Webhook::where('vault_id', $this->vault->id)
            ->findOrFail($data['webhook_id']);

        $this->webhook->name = $data['name'];
        $this->webhook->url = $data['url'];
        $this->webhook->events = $data['events'] ?? null;
        $this->webhook->active = $data['active'];
        $this->webhook->save();

        return $this->webhook;
    }
}
