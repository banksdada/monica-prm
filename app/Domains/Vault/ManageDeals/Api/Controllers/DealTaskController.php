<?php

namespace App\Domains\Vault\ManageDeals\Api\Controllers;

use App\Domains\Vault\ManageDeals\Services\CreateDealTask;
use App\Domains\Vault\ManageDeals\Services\DestroyDealTask;
use App\Domains\Vault\ManageDeals\Services\ToggleDealTask;
use App\Domains\Vault\ManageDeals\Services\UpdateDealTask;
use App\Http\Controllers\ApiController;
use App\Http\Resources\DealTaskResource;
use App\Models\DealTask;
use Illuminate\Http\Request;
use Knuckles\Scribe\Attributes\{BodyParam,QueryParam,Response,ResponseFromApiResource};

/**
 * @group Vault management
 *
 * @subgroup Deal tasks
 */
class DealTaskController extends ApiController
{
    public function __construct()
    {
        $this->middleware('abilities:read')->only(['index']);
        $this->middleware('abilities:write')->only(['store', 'update', 'toggle', 'destroy']);

        parent::__construct();
    }

    /**
     * List the tasks of a deal.
     *
     * Get all the tasks of a deal.
     */
    #[QueryParam('limit', 'int', description: 'A limit on the number of objects to be returned. Limit can range between 1 and 100, and the default is 10.', required: false, example: 10)]
    #[ResponseFromApiResource(DealTaskResource::class, DealTask::class, collection: true)]
    public function index(Request $request, string $vaultId, int $dealId)
    {
        $vault = $request->user()->account->vaults()->findOrFail($vaultId);
        $deal = $vault->deals()->findOrFail($dealId);

        $tasks = $deal->tasks()
            ->with('author')
            ->orderBy('completed')
            ->orderBy('due_at')
            ->paginate($this->getLimitPerPage());

        return DealTaskResource::collection($tasks);
    }

    /**
     * Create a task on a deal.
     */
    #[BodyParam('label', description: 'The label of the task. Max 255 characters.')]
    #[BodyParam('description', description: 'The description of the task.', required: false)]
    #[BodyParam('due_at', description: 'The due date, as YYYY-MM-DD.', required: false, example: '2026-02-01')]
    #[ResponseFromApiResource(DealTaskResource::class, DealTask::class, status: 201)]
    public function store(Request $request, string $vaultId, int $dealId)
    {
        $data = [
            'account_id' => $request->user()->account_id,
            'author_id' => $request->user()->id,
            'vault_id' => $vaultId,
            'deal_id' => $dealId,
            'label' => $request->input('label'),
            'description' => $request->input('description'),
            'due_at' => $request->input('due_at'),
        ];

        $task = (new CreateDealTask)->execute($data);

        return new DealTaskResource($task->load('author'));
    }

    /**
     * Update a task of a deal.
     */
    #[BodyParam('label', description: 'The label of the task.', required: false)]
    #[BodyParam('description', description: 'The description of the task.', required: false)]
    #[BodyParam('due_at', description: 'The due date, as YYYY-MM-DD.', required: false)]
    #[ResponseFromApiResource(DealTaskResource::class, DealTask::class)]
    public function update(Request $request, string $vaultId, int $dealId, int $taskId)
    {
        $vault = $request->user()->account->vaults()->findOrFail($vaultId);
        $deal = $vault->deals()->findOrFail($dealId);
        $task = $deal->tasks()->findOrFail($taskId);

        $data = [
            'account_id' => $request->user()->account_id,
            'author_id' => $request->user()->id,
            'vault_id' => $vaultId,
            'deal_id' => $dealId,
            'deal_task_id' => $taskId,
            'label' => $request->input('label', $task->label),
            'description' => $request->input('description', $task->description),
            'due_at' => $request->input('due_at', $task->due_at?->format('Y-m-d')),
        ];

        $task = (new UpdateDealTask)->execute($data);

        return new DealTaskResource($task->load('author'));
    }

    /**
     * Mark a task as done or not done.
     */
    #[ResponseFromApiResource(DealTaskResource::class, DealTask::class)]
    public function toggle(Request $request, string $vaultId, int $dealId, int $taskId)
    {
        $data = [
            'account_id' => $request->user()->account_id,
            'author_id' => $request->user()->id,
            'vault_id' => $vaultId,
            'deal_id' => $dealId,
            'deal_task_id' => $taskId,
        ];

        $task = (new ToggleDealTask)->execute($data);

        return new DealTaskResource($task->load('author'));
    }

    /**
     * Delete a task of a deal.
     */
    #[Response(['deleted' => true, 'id' => 1])]
    public function destroy(Request $request, string $vaultId, int $dealId, int $taskId)
    {
        $data = [
            'account_id' => $request->user()->account_id,
            'author_id' => $request->user()->id,
            'vault_id' => $vaultId,
            'deal_id' => $dealId,
            'deal_task_id' => $taskId,
        ];

        (new DestroyDealTask)->execute($data);

        return $this->respondObjectDeleted($taskId);
    }
}
