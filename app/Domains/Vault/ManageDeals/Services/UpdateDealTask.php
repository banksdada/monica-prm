<?php

namespace App\Domains\Vault\ManageDeals\Services;

use App\Interfaces\ServiceInterface;
use App\Models\Deal;
use App\Models\DealTask;
use App\Services\BaseService;

class UpdateDealTask extends BaseService implements ServiceInterface
{
    private DealTask $task;

    /**
     * Get the validation rules that apply to the service.
     */
    public function rules(): array
    {
        return [
            'account_id' => 'required|uuid|exists:accounts,id',
            'author_id' => 'required|uuid|exists:users,id',
            'vault_id' => 'required|uuid|exists:vaults,id',
            'deal_id' => 'required|integer|exists:deals,id',
            'deal_task_id' => 'required|integer|exists:deal_tasks,id',
            'label' => 'required|string|max:255',
            'description' => 'nullable|string|max:65535',
            'due_at' => 'nullable|date',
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
     * Update a task of a deal.
     */
    public function execute(array $data): DealTask
    {
        $this->validateRules($data);

        $deal = Deal::where('vault_id', $this->vault->id)
            ->findOrFail($data['deal_id']);

        $this->task = $deal->tasks()->findOrFail($data['deal_task_id']);

        $this->task->label = $data['label'];
        $this->task->description = $this->valueOrNull($data, 'description');
        $this->task->due_at = $this->valueOrNull($data, 'due_at');
        $this->task->save();

        $deal->touch();

        return $this->task;
    }
}
