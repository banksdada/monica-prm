<?php

namespace App\Domains\Vault\ManageDeals\Services;

use App\Domains\Vault\ManageWebhooks\Services\DispatchWebhookEvent;
use App\Interfaces\ServiceInterface;
use App\Models\Deal;
use App\Models\Webhook;
use App\Services\BaseService;

class DestroyDeal extends BaseService implements ServiceInterface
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
            'deal_id' => 'required|integer|exists:deals,id',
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
     * Destroy a deal.
     */
    public function execute(array $data): bool
    {
        $this->validateRules($data);

        $deal = Deal::where('vault_id', $this->vault->id)
            ->findOrFail($data['deal_id']);

        $payload = DispatchWebhookEvent::dealPayload($deal);

        $deal->delete();

        (new DispatchWebhookEvent)->execute($this->vault, Webhook::EVENT_DEAL_DELETED, $payload);

        return true;
    }
}
