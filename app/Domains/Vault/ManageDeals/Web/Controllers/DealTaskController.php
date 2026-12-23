<?php

namespace App\Domains\Vault\ManageDeals\Web\Controllers;

use App\Domains\Vault\ManageDeals\Services\CreateDealTask;
use App\Domains\Vault\ManageDeals\Services\DestroyDealTask;
use App\Domains\Vault\ManageDeals\Services\ToggleDealTask;
use App\Domains\Vault\ManageDeals\Services\UpdateDealTask;
use App\Domains\Vault\ManageDeals\Web\ViewHelpers\DealIndexViewHelper;
use App\Http\Controllers\Controller;
use App\Models\Deal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DealTaskController extends Controller
{
    public function store(Request $request, string $vaultId, int $dealId)
    {
        $data = [
            'account_id' => Auth::user()->account_id,
            'author_id' => Auth::id(),
            'vault_id' => $vaultId,
            'deal_id' => $dealId,
            'label' => $request->input('label'),
            'description' => $request->input('description'),
            'due_at' => $request->input('due_at'),
        ];

        $task = (new CreateDealTask)->execute($data);

        $deal = Deal::where('vault_id', $vaultId)->findOrFail($dealId);

        return response()->json([
            'data' => DealIndexViewHelper::dtoTask($deal, $task, Auth::user()),
        ], 201);
    }

    public function update(Request $request, string $vaultId, int $dealId, int $taskId)
    {
        $data = [
            'account_id' => Auth::user()->account_id,
            'author_id' => Auth::id(),
            'vault_id' => $vaultId,
            'deal_id' => $dealId,
            'deal_task_id' => $taskId,
            'label' => $request->input('label'),
            'description' => $request->input('description'),
            'due_at' => $request->input('due_at'),
        ];

        $task = (new UpdateDealTask)->execute($data);

        $deal = Deal::where('vault_id', $vaultId)->findOrFail($dealId);

        return response()->json([
            'data' => DealIndexViewHelper::dtoTask($deal, $task, Auth::user()),
        ], 200);
    }

    public function toggle(Request $request, string $vaultId, int $dealId, int $taskId)
    {
        $data = [
            'account_id' => Auth::user()->account_id,
            'author_id' => Auth::id(),
            'vault_id' => $vaultId,
            'deal_id' => $dealId,
            'deal_task_id' => $taskId,
        ];

        $task = (new ToggleDealTask)->execute($data);

        $deal = Deal::where('vault_id', $vaultId)->findOrFail($dealId);

        return response()->json([
            'data' => DealIndexViewHelper::dtoTask($deal, $task, Auth::user()),
        ], 200);
    }

    public function destroy(Request $request, string $vaultId, int $dealId, int $taskId)
    {
        $data = [
            'account_id' => Auth::user()->account_id,
            'author_id' => Auth::id(),
            'vault_id' => $vaultId,
            'deal_id' => $dealId,
            'deal_task_id' => $taskId,
        ];

        (new DestroyDealTask)->execute($data);

        return response()->json([
            'data' => true,
        ], 200);
    }
}
