<?php

namespace App\Domains\Vault\ManageDeals\Web\Controllers;

use App\Domains\Vault\ManageDeals\Services\CreateDealLineItem;
use App\Domains\Vault\ManageDeals\Services\DestroyDealLineItem;
use App\Domains\Vault\ManageDeals\Services\UpdateDealLineItem;
use App\Domains\Vault\ManageDeals\Web\ViewHelpers\DealIndexViewHelper;
use App\Http\Controllers\Controller;
use App\Models\Deal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DealLineItemController extends Controller
{
    public function store(Request $request, string $vaultId, int $dealId)
    {
        $data = [
            'account_id' => Auth::user()->account_id,
            'author_id' => Auth::id(),
            'vault_id' => $vaultId,
            'deal_id' => $dealId,
            'name' => $request->input('name'),
            'description' => $request->input('description'),
            'quantity' => $request->input('quantity'),
            'unit_price' => $request->input('unit_price'),
        ];

        $lineItem = (new CreateDealLineItem)->execute($data);

        $deal = Deal::where('vault_id', $vaultId)->findOrFail($dealId);

        return response()->json([
            'data' => DealIndexViewHelper::dtoLineItem($deal, $lineItem),
        ], 201);
    }

    public function update(Request $request, string $vaultId, int $dealId, int $itemId)
    {
        $data = [
            'account_id' => Auth::user()->account_id,
            'author_id' => Auth::id(),
            'vault_id' => $vaultId,
            'deal_id' => $dealId,
            'deal_line_item_id' => $itemId,
            'name' => $request->input('name'),
            'description' => $request->input('description'),
            'quantity' => $request->input('quantity'),
            'unit_price' => $request->input('unit_price'),
        ];

        $lineItem = (new UpdateDealLineItem)->execute($data);

        $deal = Deal::where('vault_id', $vaultId)->findOrFail($dealId);

        return response()->json([
            'data' => DealIndexViewHelper::dtoLineItem($deal, $lineItem),
        ], 200);
    }

    public function destroy(Request $request, string $vaultId, int $dealId, int $itemId)
    {
        $data = [
            'account_id' => Auth::user()->account_id,
            'author_id' => Auth::id(),
            'vault_id' => $vaultId,
            'deal_id' => $dealId,
            'deal_line_item_id' => $itemId,
        ];

        (new DestroyDealLineItem)->execute($data);

        return response()->json([
            'data' => true,
        ], 200);
    }
}
