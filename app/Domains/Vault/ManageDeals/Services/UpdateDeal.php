<?php

namespace App\Domains\Vault\ManageDeals\Services;

use App\Domains\Vault\ManageWebhooks\Services\DispatchWebhookEvent;
use App\Interfaces\ServiceInterface;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\DealActivity;
use App\Models\Webhook;
use App\Services\BaseService;
use Carbon\Carbon;

class UpdateDeal extends BaseService implements ServiceInterface
{
    private Deal $deal;

    private array $data;

    /**
     * Get the validation rules that apply to the service.
     */
    public function rules(): array
    {
        return [
            'account_id' => 'required|uuid|exists:accounts,id',
            'vault_id' => 'required|uuid|exists:vaults,id',
            'author_id' => 'required|uuid|exists:users,id',
            'owner_id' => 'nullable|uuid|exists:users,id',
            'deal_id' => 'required|integer|exists:deals,id',
            'contact_id' => 'nullable|uuid|exists:contacts,id',
            'company_id' => 'nullable|integer|exists:companies,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:65535',
            'stage' => 'required|in:'.implode(',', Deal::stages()),
            'amount' => 'nullable|numeric|min:0|max:9999999999999',
            'currency' => 'required|string|size:3',
            'expected_close_date' => 'nullable|date',
            'custom_fields' => 'nullable|array',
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
     * Update a deal.
     */
    public function execute(array $data): Deal
    {
        $this->validateRules($data);
        $this->data = $data;

        $this->deal = Deal::where('vault_id', $this->vault->id)
            ->findOrFail($data['deal_id']);

        $this->validateContactAndCompanyBelongToVault();
        $this->updateDeal();

        (new SaveDealFieldValues)->execute($this->deal, $this->data['custom_fields'] ?? []);

        return $this->deal;
    }

    private function validateContactAndCompanyBelongToVault(): void
    {
        if (($this->data['contact_id'] ?? null) !== null) {
            Contact::where('vault_id', $this->vault->id)->findOrFail($this->data['contact_id']);
        }

        if (($this->data['company_id'] ?? null) !== null) {
            Company::where('vault_id', $this->vault->id)->findOrFail($this->data['company_id']);
        }

        if (($this->data['owner_id'] ?? null) !== null) {
            $this->author->account->users()->findOrFail($this->data['owner_id']);
        }
    }

    private function updateDeal(): void
    {
        $oldStage = $this->deal->stage;
        $stageChanged = $oldStage !== $this->data['stage'];

        $this->deal->owner_id = $this->data['owner_id'] ?? $this->deal->owner_id;
        $this->deal->contact_id = $this->data['contact_id'] ?? null;
        $this->deal->company_id = $this->data['company_id'] ?? null;
        $this->deal->name = $this->data['name'];
        $this->deal->description = $this->valueOrNull($this->data, 'description');
        $this->deal->amount = $this->data['amount'] ?? null;
        $this->deal->currency = $this->data['currency'];
        $this->deal->expected_close_date = $this->valueOrNull($this->data, 'expected_close_date');

        if ($stageChanged) {
            $this->deal->stage = $this->data['stage'];
            $this->deal->position = $this->nextPosition($this->data['stage']);
            $this->deal->closed_at = Deal::isClosedStage($this->data['stage']) ? Carbon::now() : null;
        }

        $this->deal->save();

        if ($stageChanged) {
            (new RecordDealActivity)->execute($this->deal, $this->author, DealActivity::TYPE_STAGE_CHANGED, null, [
                'from' => $oldStage,
                'to' => $this->deal->stage,
            ]);
            (new DispatchWebhookEvent)->execute($this->vault, Webhook::EVENT_DEAL_STAGE_CHANGED, DispatchWebhookEvent::dealPayload($this->deal) + [
                'previous_stage' => $oldStage,
            ]);
        }

        (new DispatchWebhookEvent)->execute($this->vault, Webhook::EVENT_DEAL_UPDATED, DispatchWebhookEvent::dealPayload($this->deal));
    }

    private function nextPosition(string $stage): int
    {
        return (int) Deal::where('vault_id', $this->vault->id)
            ->where('stage', $stage)
            ->max('position') + 1;
    }
}
