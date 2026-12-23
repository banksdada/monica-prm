<?php

namespace App\Domains\Vault\ManageDeals\Api\Controllers;

use App\Domains\Vault\ManageDeals\Services\CreateDeal;
use App\Domains\Vault\ManageDeals\Services\CreateDealActivity;
use App\Domains\Vault\ManageDeals\Services\DestroyDeal;
use App\Domains\Vault\ManageDeals\Services\DestroyDealActivity;
use App\Domains\Vault\ManageDeals\Services\UpdateDeal;
use App\Domains\Vault\ManageDeals\Services\UpdateDealStage;
use App\Http\Controllers\ApiController;
use App\Http\Resources\DealActivityResource;
use App\Http\Resources\DealResource;
use App\Models\Deal;
use App\Models\DealActivity;
use App\Models\Vault;
use Illuminate\Http\Request;
use Knuckles\Scribe\Attributes\{BodyParam,QueryParam,Response,ResponseFromApiResource};

/**
 * @group Vault management
 *
 * @subgroup Deals
 */
class DealController extends ApiController
{
    public function __construct()
    {
        $this->middleware('abilities:read')->only(['index', 'show', 'activities']);
        $this->middleware('abilities:write')->only(['store', 'update', 'updateStage', 'destroy', 'storeActivity', 'destroyActivity']);

        parent::__construct();
    }

    /**
     * List all deals of a vault.
     *
     * Get all the deals in the vault, in pipeline order.
     */
    #[QueryParam('limit', 'int', description: 'A limit on the number of objects to be returned. Limit can range between 1 and 100, and the default is 10.', required: false, example: 10)]
    #[QueryParam('stage', 'string', description: 'Only return deals in this stage (lead, qualified, proposal, negotiation, won, lost).', required: false, example: 'lead')]
    #[ResponseFromApiResource(DealResource::class, Deal::class, collection: true)]
    public function index(Request $request, string $vaultId)
    {
        $vault = $request->user()->account->vaults()->findOrFail($vaultId);

        $deals = $vault->deals()
            ->with(['contact', 'company', 'owner', 'fieldValues'])
            ->when($request->has('stage'), fn ($query) => $query->where('stage', $request->input('stage')))
            ->orderBy('position')
            ->orderBy('id')
            ->paginate($this->getLimitPerPage());

        return DealResource::collection($deals);
    }

    /**
     * Retrieve a deal.
     *
     * Get a specific deal object.
     */
    #[ResponseFromApiResource(DealResource::class, Deal::class)]
    public function show(Request $request, string $vaultId, int $dealId)
    {
        $vault = $request->user()->account->vaults()->findOrFail($vaultId);
        $deal = $vault->deals()->with(['contact', 'company', 'owner', 'fieldValues'])->findOrFail($dealId);

        return new DealResource($deal);
    }

    /**
     * Create a deal.
     *
     * Creates a deal in the vault.
     */
    #[BodyParam('name', description: 'The name of the deal. Max 255 characters.')]
    #[BodyParam('description', description: 'The description of the deal. Max 65535 characters.', required: false)]
    #[BodyParam('stage', description: 'The stage of the deal: lead, qualified, proposal, negotiation, won or lost.', required: false, example: 'lead')]
    #[BodyParam('amount', description: 'The monetary value of the deal.', required: false, example: 1500)]
    #[BodyParam('currency', description: 'The three-letter currency code of the amount.', required: false, example: 'GBP')]
    #[BodyParam('expected_close_date', description: 'The expected close date, as YYYY-MM-DD.', required: false, example: '2026-01-31')]
    #[BodyParam('contact_id', description: 'The contact associated with the deal.', required: false)]
    #[BodyParam('company_id', description: 'The company associated with the deal.', required: false)]
    #[ResponseFromApiResource(DealResource::class, Deal::class, status: 201)]
    public function store(Request $request, string $vaultId)
    {
        $data = [
            'account_id' => $request->user()->account_id,
            'author_id' => $request->user()->id,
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

        return new DealResource($deal);
    }

    /**
     * Update a deal.
     *
     * Updates a deal object. Only the fields given are changed.
     */
    #[BodyParam('name', description: 'The name of the deal. Max 255 characters.', required: false)]
    #[BodyParam('description', description: 'The description of the deal.', required: false)]
    #[BodyParam('stage', description: 'The stage of the deal.', required: false)]
    #[BodyParam('amount', description: 'The monetary value of the deal.', required: false)]
    #[BodyParam('currency', description: 'The three-letter currency code of the amount.', required: false)]
    #[BodyParam('expected_close_date', description: 'The expected close date, as YYYY-MM-DD.', required: false)]
    #[BodyParam('contact_id', description: 'The contact associated with the deal.', required: false)]
    #[BodyParam('company_id', description: 'The company associated with the deal.', required: false)]
    #[ResponseFromApiResource(DealResource::class, Deal::class)]
    public function update(Request $request, string $vaultId, int $dealId)
    {
        $vault = $request->user()->account->vaults()->findOrFail($vaultId);
        $deal = $vault->deals()->findOrFail($dealId);

        $data = [
            'account_id' => $request->user()->account_id,
            'author_id' => $request->user()->id,
            'vault_id' => $vaultId,
            'deal_id' => $dealId,
            'owner_id' => $request->input('owner_id', $deal->owner_id),
            'contact_id' => $request->input('contact_id', $deal->contact_id),
            'company_id' => $request->input('company_id', $deal->company_id),
            'name' => $request->input('name', $deal->name),
            'description' => $request->input('description', $deal->description),
            'stage' => $request->input('stage', $deal->stage),
            'amount' => $request->input('amount', $deal->amount),
            'currency' => $request->input('currency', $deal->currency),
            'expected_close_date' => $request->input('expected_close_date', $deal->expected_close_date?->format('Y-m-d')),
            'custom_fields' => $request->input('custom_fields'),
        ];

        $deal = (new UpdateDeal)->execute($data);

        return new DealResource($deal);
    }

    /**
     * Move a deal to another stage.
     *
     * Changes the stage of the deal, like dragging it on the pipeline board.
     */
    #[BodyParam('stage', description: 'The stage of the deal.', example: 'won')]
    #[ResponseFromApiResource(DealResource::class, Deal::class)]
    public function updateStage(Request $request, string $vaultId, int $dealId)
    {
        $data = [
            'account_id' => $request->user()->account_id,
            'author_id' => $request->user()->id,
            'vault_id' => $vaultId,
            'deal_id' => $dealId,
            'stage' => $request->input('stage'),
        ];

        $deal = (new UpdateDealStage)->execute($data);

        return new DealResource($deal);
    }

    /**
     * Delete a deal.
     *
     * Destroys a deal object.
     */
    #[Response(['deleted' => true, 'id' => 1])]
    public function destroy(Request $request, string $vaultId, int $dealId)
    {
        $data = [
            'account_id' => $request->user()->account_id,
            'author_id' => $request->user()->id,
            'vault_id' => $vaultId,
            'deal_id' => $dealId,
        ];

        (new DestroyDeal)->execute($data);

        return $this->respondObjectDeleted($dealId);
    }

    /**
     * List the activity timeline of a deal.
     *
     * Get the notes and stage changes of a deal, most recent first.
     */
    #[QueryParam('limit', 'int', description: 'A limit on the number of objects to be returned. Limit can range between 1 and 100, and the default is 10.', required: false, example: 10)]
    #[ResponseFromApiResource(DealActivityResource::class, DealActivity::class, collection: true)]
    public function activities(Request $request, string $vaultId, int $dealId)
    {
        $vault = $request->user()->account->vaults()->findOrFail($vaultId);
        $deal = $vault->deals()->findOrFail($dealId);

        $activities = $deal->activities()
            ->with('author')
            ->paginate($this->getLimitPerPage());

        return DealActivityResource::collection($activities);
    }

    /**
     * Add a note to a deal.
     *
     * Adds a note to the activity timeline of the deal.
     */
    #[BodyParam('body', description: 'The content of the note.')]
    #[ResponseFromApiResource(DealActivityResource::class, DealActivity::class, status: 201)]
    public function storeActivity(Request $request, string $vaultId, int $dealId)
    {
        $data = [
            'account_id' => $request->user()->account_id,
            'author_id' => $request->user()->id,
            'vault_id' => $vaultId,
            'deal_id' => $dealId,
            'body' => $request->input('body'),
        ];

        $activity = (new CreateDealActivity)->execute($data);

        return new DealActivityResource($activity->load('author'));
    }

    /**
     * Delete an activity from a deal.
     *
     * Removes a note or a stage change entry from the timeline of the deal.
     */
    #[Response(['deleted' => true, 'id' => 1])]
    public function destroyActivity(Request $request, string $vaultId, int $dealId, int $activityId)
    {
        $data = [
            'account_id' => $request->user()->account_id,
            'author_id' => $request->user()->id,
            'vault_id' => $vaultId,
            'deal_id' => $dealId,
            'deal_activity_id' => $activityId,
        ];

        (new DestroyDealActivity)->execute($data);

        return $this->respondObjectDeleted($activityId);
    }
}
