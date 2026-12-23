<?php

namespace App\Domains\Vault\ManageDeals\Services;

use App\Domains\Vault\ManageWebhooks\Services\DispatchWebhookEvent;
use App\Interfaces\ServiceInterface;
use App\Models\Deal;
use App\Models\DealActivity;
use App\Models\Webhook;
use App\Services\BaseService;
use Carbon\Carbon;

class UpdateDealStage extends BaseService implements ServiceInterface
{
    private Deal $deal;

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
            'stage' => 'required|in:'.implode(',', Deal::stages()),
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
     * Move a deal to another stage of the pipeline.
     */
    public function execute(array $data): Deal
    {
        $this->validateRules($data);

        $this->deal = Deal::where('vault_id', $this->vault->id)
            ->findOrFail($data['deal_id']);

        $oldStage = $this->deal->stage;

        $this->deal->stage = $data['stage'];
        $this->deal->position = (int) Deal::where('vault_id', $this->vault->id)
            ->where('stage', $data['stage'])
            ->max('position') + 1;
        $this->deal->closed_at = Deal::isClosedStage($data['stage']) ? Carbon::now() : null;
        $this->deal->save();

        (new RecordDealActivity)->execute($this->deal, $this->author, DealActivity::TYPE_STAGE_CHANGED, null, [
            'from' => $oldStage,
            'to' => $this->deal->stage,
        ]);

        (new DispatchWebhookEvent)->execute($this->vault, Webhook::EVENT_DEAL_STAGE_CHANGED, DispatchWebhookEvent::dealPayload($this->deal) + [
            'previous_stage' => $oldStage,
        ]);

        return $this->deal;
    }
}
