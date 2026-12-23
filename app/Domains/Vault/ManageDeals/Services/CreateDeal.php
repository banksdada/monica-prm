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

class CreateDeal extends BaseService implements ServiceInterface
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
            'contact_id' => 'nullable|uuid|exists:contacts,id',
            'company_id' => 'nullable|integer|exists:companies,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:65535',
            'stage' => 'nullable|in:'.implode(',', Deal::stages()),
            'amount' => 'nullable|numeric|min:0|max:9999999999999',
            'currency' => 'nullable|string|size:3',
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
     * Create a deal.
     */
    public function execute(array $data): Deal
    {
        $this->validateRules($data);
        $this->data = $data;

        $this->validateContactAndCompanyBelongToVault();

        $this->createDeal();

        (new SaveDealFieldValues)->execute($this->deal, $this->data['custom_fields'] ?? []);
        (new RecordDealActivity)->execute($this->deal, $this->author, DealActivity::TYPE_CREATED);
        (new DispatchWebhookEvent)->execute($this->vault, Webhook::EVENT_DEAL_CREATED, DispatchWebhookEvent::dealPayload($this->deal));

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

    private function createDeal(): void
    {
        $stage = $this->data['stage'] ?? Deal::STAGE_LEAD;

        $this->deal = Deal::create([
            'vault_id' => $this->vault->id,
            'author_id' => $this->author->id,
            'owner_id' => $this->data['owner_id'] ?? $this->author->id,
            'contact_id' => $this->data['contact_id'] ?? null,
            'company_id' => $this->data['company_id'] ?? null,
            'name' => $this->data['name'],
            'description' => $this->valueOrNull($this->data, 'description'),
            'stage' => $stage,
            'amount' => $this->data['amount'] ?? null,
            'currency' => $this->data['currency'] ?? 'USD',
            'expected_close_date' => $this->valueOrNull($this->data, 'expected_close_date'),
            'closed_at' => Deal::isClosedStage($stage) ? Carbon::now() : null,
            'position' => $this->nextPosition($stage),
        ]);
    }

    private function nextPosition(string $stage): int
    {
        return (int) Deal::where('vault_id', $this->vault->id)
            ->where('stage', $stage)
            ->max('position') + 1;
    }
}
