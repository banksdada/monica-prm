<?php

namespace App\Domains\Vault\ManageDeals\Web\Controllers;

use App\Domains\Vault\ManageDeals\Services\CreateDealSavedView;
use App\Domains\Vault\ManageDeals\Services\DestroyDealSavedView;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DealSavedViewController extends Controller
{
    public function store(Request $request, string $vaultId)
    {
        $data = [
            'account_id' => Auth::user()->account_id,
            'author_id' => Auth::id(),
            'vault_id' => $vaultId,
            'name' => $request->input('name'),
            'filters' => $request->input('filters'),
        ];

        $savedView = (new CreateDealSavedView)->execute($data);

        return response()->json([
            'data' => [
                'id' => $savedView->id,
                'name' => $savedView->name,
                'filters' => $savedView->filters ?? [],
                'url' => [
                    'destroy' => route('vault.deals.saved_view.destroy', [
                        'vault' => $vaultId,
                        'savedView' => $savedView->id,
                    ]),
                ],
            ],
        ], 201);
    }

    public function destroy(Request $request, string $vaultId, int $savedViewId)
    {
        $data = [
            'account_id' => Auth::user()->account_id,
            'author_id' => Auth::id(),
            'vault_id' => $vaultId,
            'deal_saved_view_id' => $savedViewId,
        ];

        (new DestroyDealSavedView)->execute($data);

        return response()->json([
            'data' => true,
        ], 200);
    }
}
