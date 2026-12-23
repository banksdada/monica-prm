<?php

namespace App\Domains\Vault\ManageDeals\Web\Controllers;

use App\Domains\Vault\ManageDeals\Services\CreateDealFieldDefinition;
use App\Domains\Vault\ManageDeals\Services\DestroyDealFieldDefinition;
use App\Domains\Vault\ManageDeals\Services\UpdateDealFieldDefinition;
use App\Domains\Vault\ManageDeals\Web\ViewHelpers\DealIndexViewHelper;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DealFieldController extends Controller
{
    public function store(Request $request, string $vaultId)
    {
        $data = [
            'account_id' => Auth::user()->account_id,
            'author_id' => Auth::id(),
            'vault_id' => $vaultId,
            'name' => $request->input('name'),
            'type' => $request->input('type'),
            'options' => $request->input('options'),
        ];

        $definition = (new CreateDealFieldDefinition)->execute($data);

        return response()->json([
            'data' => DealIndexViewHelper::dtoField($vaultId, $definition),
        ], 201);
    }

    public function update(Request $request, string $vaultId, int $fieldId)
    {
        $data = [
            'account_id' => Auth::user()->account_id,
            'author_id' => Auth::id(),
            'vault_id' => $vaultId,
            'deal_field_definition_id' => $fieldId,
            'name' => $request->input('name'),
            'options' => $request->input('options'),
        ];

        $definition = (new UpdateDealFieldDefinition)->execute($data);

        return response()->json([
            'data' => DealIndexViewHelper::dtoField($vaultId, $definition),
        ], 200);
    }

    public function destroy(Request $request, string $vaultId, int $fieldId)
    {
        $data = [
            'account_id' => Auth::user()->account_id,
            'author_id' => Auth::id(),
            'vault_id' => $vaultId,
            'deal_field_definition_id' => $fieldId,
        ];

        (new DestroyDealFieldDefinition)->execute($data);

        return response()->json([
            'data' => true,
        ], 200);
    }
}
