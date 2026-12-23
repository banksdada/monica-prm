<?php

namespace App\Domains\Vault\ManageDeals\Web\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Deal;
use App\Models\Vault;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DealQuoteController extends Controller
{
    public function show(Request $request, string $vaultId, int $dealId)
    {
        $vault = Vault::findOrFail($vaultId);
        $deal = Deal::where('vault_id', $vault->id)
            ->with(['contact', 'company', 'owner', 'lineItems'])
            ->findOrFail($dealId);

        return view('deals.quote', [
            'deal' => $deal,
            'vault' => $vault,
            'account' => $vault->account,
            'user' => Auth::user(),
            'total' => $deal->lineItems->sum(fn ($item) => $item->total()),
        ]);
    }
}
