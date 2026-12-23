<?php

namespace App\Domains\Vault\ManageDeals\Web\Controllers;

use App\Domains\Vault\ManageDeals\Services\CreateDeal;
use App\Domains\Vault\ManageDeals\Services\CreateDealActivity;
use App\Domains\Vault\ManageDeals\Services\DestroyDeal;
use App\Domains\Vault\ManageDeals\Services\DestroyDealActivity;
use App\Domains\Vault\ManageDeals\Services\UpdateDeal;
use App\Domains\Vault\ManageDeals\Services\UpdateDealStage;
use App\Domains\Vault\ManageDeals\Web\ViewHelpers\DealIndexViewHelper;
use App\Domains\Vault\ManageVault\Web\ViewHelpers\VaultIndexViewHelper;
use App\Http\Controllers\Controller;
use App\Models\Deal;
use App\Models\Vault;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class DealController extends Controller
{
    public function index(Request $request, string $vaultId)
    {
        $vault = Vault::findOrFail($vaultId);

        return Inertia::render('Vault/Deals/Index', [
            'layoutData' => VaultIndexViewHelper::layoutData($vault),
            'data' => DealIndexViewHelper::data($vault, Auth::user()),
        ]);
    }

    public function show(Request $request, string $vaultId, int $dealId)
    {
        $vault = Vault::findOrFail($vaultId);
        $deal = Deal::where('vault_id', $vault->id)->findOrFail($dealId);

        return Inertia::render('Vault/Deals/Show', [
            'layoutData' => VaultIndexViewHelper::layoutData($vault),
            'data' => DealIndexViewHelper::show($vault, $deal, Auth::user()),
        ]);
    }

    public function store(Request $request, string $vaultId)
    {
        $data = [
            'account_id' => Auth::user()->account_id,
            'author_id' => Auth::id(),
            'vault_id' => $vaultId,
            'owner_id' => $request->input('owner_id'),
            'contact_id' => $request->input('contact_id'),
            'company_id' => $request->input('company_id'),
            'name' => $request->input('name'),
            'description' => $request->input('description'),
            'stage' => $request->input('stage'),
            'amount' => $request->input('amount'),
            'currency' => $request->input('currency'),
            'expected_close_date' => $request->input('expected_close_date'),
            'custom_fields' => $request->input('custom_fields'),
        ];

        $deal = (new CreateDeal)->execute($data);

        return response()->json([
            'data' => DealIndexViewHelper::dto($deal, Auth::user()),
        ], 201);
    }

    public function update(Request $request, string $vaultId, int $dealId)
    {
        $data = [
            'account_id' => Auth::user()->account_id,
            'author_id' => Auth::id(),
            'vault_id' => $vaultId,
            'deal_id' => $dealId,
            'owner_id' => $request->input('owner_id'),
            'contact_id' => $request->input('contact_id'),
            'company_id' => $request->input('company_id'),
            'name' => $request->input('name'),
            'description' => $request->input('description'),
            'stage' => $request->input('stage'),
            'amount' => $request->input('amount'),
            'currency' => $request->input('currency'),
            'expected_close_date' => $request->input('expected_close_date'),
            'custom_fields' => $request->input('custom_fields'),
        ];

        $deal = (new UpdateDeal)->execute($data);

        $activity = $deal->activities()->with('author')->first();

        return response()->json([
            'data' => DealIndexViewHelper::dto($deal, Auth::user()),
            'activity' => $activity !== null ? DealIndexViewHelper::dtoActivity($deal, $activity, Auth::user()) : null,
        ], 200);
    }

    public function updateStage(Request $request, string $vaultId, int $dealId)
    {
        $data = [
            'account_id' => Auth::user()->account_id,
            'author_id' => Auth::id(),
            'vault_id' => $vaultId,
            'deal_id' => $dealId,
            'stage' => $request->input('stage'),
        ];

        $deal = (new UpdateDealStage)->execute($data);

        return response()->json([
            'data' => DealIndexViewHelper::dto($deal, Auth::user()),
        ], 200);
    }

    public function destroy(Request $request, string $vaultId, int $dealId)
    {
        $data = [
            'account_id' => Auth::user()->account_id,
            'author_id' => Auth::id(),
            'vault_id' => $vaultId,
            'deal_id' => $dealId,
        ];

        (new DestroyDeal)->execute($data);

        return response()->json([
            'data' => true,
        ], 200);
    }

    public function storeActivity(Request $request, string $vaultId, int $dealId)
    {
        $data = [
            'account_id' => Auth::user()->account_id,
            'author_id' => Auth::id(),
            'vault_id' => $vaultId,
            'deal_id' => $dealId,
            'body' => $request->input('body'),
        ];

        $activity = (new CreateDealActivity)->execute($data);

        $deal = Deal::where('vault_id', $vaultId)->findOrFail($dealId);

        return response()->json([
            'data' => DealIndexViewHelper::dtoActivity($deal, $activity->load('author'), Auth::user()),
        ], 201);
    }

    public function destroyActivity(Request $request, string $vaultId, int $dealId, int $activityId)
    {
        $data = [
            'account_id' => Auth::user()->account_id,
            'author_id' => Auth::id(),
            'vault_id' => $vaultId,
            'deal_id' => $dealId,
            'deal_activity_id' => $activityId,
        ];

        (new DestroyDealActivity)->execute($data);

        return response()->json([
            'data' => true,
        ], 200);
    }
}
