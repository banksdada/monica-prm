<?php

namespace App\Domains\Vault\ManageWebhooks\Services;

use App\Interfaces\ServiceInterface;
use App\Models\Webhook;
use App\Services\BaseService;
use Illuminate\Support\Str;

class CreateWebhook extends BaseService implements ServiceInterface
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
            'name' => 'required|string|max:255',
            'url' => 'required|url|max:2048',
            'events' => 'nullable|array',
            'events.*' => 'in:'.implode(',', Webhook::events()),
            'active' => 'nullable|boolean',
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
     * Create a webhook.
     */
    public function execute(array $data): Webhook
    {
        $this->validateRules($data);

        $this->webhook = Webhook::create([
            'vault_id' => $this->vault->id,
            'author_id' => $this->author->id,
            'name' => $data['name'],
            'url' => $data['url'],
            'secret' => Str::random(48),
            'events' => $data['events'] ?? null,
            'active' => $data['active'] ?? true,
        ]);

        return $this->webhook;
    }
}
