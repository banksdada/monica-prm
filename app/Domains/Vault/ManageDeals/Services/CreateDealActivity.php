<?php

namespace App\Domains\Vault\ManageDeals\Services;

use App\Domains\Vault\ManageWebhooks\Services\DispatchWebhookEvent;
use App\Interfaces\ServiceInterface;
use App\Models\Deal;
use App\Models\DealActivity;
use App\Models\Webhook;
use App\Services\BaseService;

class CreateDealActivity extends BaseService implements ServiceInterface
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
            'body' => 'required|string|max:65535',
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
     * Add a note to the activity timeline of a deal.
     */
    public function execute(array $data): DealActivity
    {
        $this->validateRules($data);

        $deal = Deal::where('vault_id', $this->vault->id)
            ->findOrFail($data['deal_id']);

        $activity = (new RecordDealActivity)->execute(
            $deal,
            $this->author,
            DealActivity::TYPE_NOTE,
            $data['body'],
        );

        (new DispatchWebhookEvent)->execute($this->vault, Webhook::EVENT_DEAL_ACTIVITY_CREATED, [
            'deal' => DispatchWebhookEvent::dealPayload($deal),
            'activity' => [
                'id' => $activity->id,
                'type' => $activity->type,
                'body' => $activity->body,
            ],
        ]);

        return $activity;
    }
}
