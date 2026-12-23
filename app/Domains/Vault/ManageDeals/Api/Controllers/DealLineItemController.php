<?php

namespace App\Domains\Vault\ManageDeals\Api\Controllers;

use App\Domains\Vault\ManageDeals\Services\CreateDealLineItem;
use App\Domains\Vault\ManageDeals\Services\DestroyDealLineItem;
use App\Domains\Vault\ManageDeals\Services\UpdateDealLineItem;
use App\Http\Controllers\ApiController;
use App\Http\Resources\DealLineItemResource;
use App\Models\DealLineItem;
use Illuminate\Http\Request;
use Knuckles\Scribe\Attributes\{BodyParam,QueryParam,Response,ResponseFromApiResource};

/**
 * @group Vault management
 *
 * @subgroup Deal line items
 */
class DealLineItemController extends ApiController
{
    public function __construct()
    {
        $this->middleware('abilities:read')->only(['index']);
        $this->middleware('abilities:write')->only(['store', 'update', 'destroy']);

        parent::__construct();
    }

    /**
     * List the line items of a deal.
     */
    #[QueryParam('limit', 'int', description: 'A limit on the number of objects to be returned. Limit can range between 1 and 100, and the default is 10.', required: false, example: 10)]
    #[ResponseFromApiResource(DealLineItemResource::class, DealLineItem::class, collection: true)]
    public function index(Request $request, string $vaultId, int $dealId)
    {
        $vault = $request->user()->account->vaults()->findOrFail($vaultId);
        $deal = $vault->deals()->findOrFail($dealId);

        return DealLineItemResource::collection($deal->lineItems()->paginate($this->getLimitPerPage()));
    }

    /**
     * Add a line item to a deal.
     */
    #[BodyParam('name', description: 'The name of the product or service.')]
    #[BodyParam('description', description: 'A description of the line.', required: false)]
    #[BodyParam('quantity', description: 'The quantity. Defaults to 1.', required: false, example: 2)]
    #[BodyParam('unit_price', description: 'The price per unit. Defaults to 0.', required: false, example: 250)]
    #[ResponseFromApiResource(DealLineItemResource::class, DealLineItem::class, status: 201)]
    public function store(Request $request, string $vaultId, int $dealId)
    {
        $data = [
            'account_id' => $request->user()->account_id,
            'author_id' => $request->user()->id,
            'vault_id' => $vaultId,
            'deal_id' => $dealId,
            'name' => $request->input('name'),
            'description' => $request->input('description'),
            'quantity' => $request->input('quantity'),
            'unit_price' => $request->input('unit_price'),
        ];

        return new DealLineItemResource((new CreateDealLineItem)->execute($data));
    }

    /**
     * Update a line item of a deal.
     */
    #[BodyParam('name', description: 'The name of the product or service.', required: false)]
    #[BodyParam('description', description: 'A description of the line.', required: false)]
    #[BodyParam('quantity', description: 'The quantity.', required: false)]
    #[BodyParam('unit_price', description: 'The price per unit.', required: false)]
    #[ResponseFromApiResource(DealLineItemResource::class, DealLineItem::class)]
    public function update(Request $request, string $vaultId, int $dealId, int $itemId)
    {
        $vault = $request->user()->account->vaults()->findOrFail($vaultId);
        $deal = $vault->deals()->findOrFail($dealId);
        $item = $deal->lineItems()->findOrFail($itemId);

        $data = [
            'account_id' => $request->user()->account_id,
            'author_id' => $request->user()->id,
            'vault_id' => $vaultId,
            'deal_id' => $dealId,
            'deal_line_item_id' => $itemId,
            'name' => $request->input('name', $item->name),
            'description' => $request->input('description', $item->description),
            'quantity' => $request->input('quantity', $item->quantity),
            'unit_price' => $request->input('unit_price', $item->unit_price),
        ];

        return new DealLineItemResource((new UpdateDealLineItem)->execute($data));
    }

    /**
     * Delete a line item of a deal.
     */
    #[Response(['deleted' => true, 'id' => 1])]
    public function destroy(Request $request, string $vaultId, int $dealId, int $itemId)
    {
        $data = [
            'account_id' => $request->user()->account_id,
            'author_id' => $request->user()->id,
            'vault_id' => $vaultId,
            'deal_id' => $dealId,
            'deal_line_item_id' => $itemId,
        ];

        (new DestroyDealLineItem)->execute($data);

        return $this->respondObjectDeleted($itemId);
    }
}
