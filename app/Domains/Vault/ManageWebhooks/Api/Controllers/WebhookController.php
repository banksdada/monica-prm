<?php

namespace App\Domains\Vault\ManageWebhooks\Api\Controllers;

use App\Domains\Vault\ManageWebhooks\Services\CreateWebhook;
use App\Domains\Vault\ManageWebhooks\Services\DestroyWebhook;
use App\Domains\Vault\ManageWebhooks\Services\UpdateWebhook;
use App\Http\Controllers\ApiController;
use App\Http\Resources\WebhookResource;
use App\Models\Webhook;
use Illuminate\Http\Request;
use Knuckles\Scribe\Attributes\{BodyParam,QueryParam,Response,ResponseFromApiResource};

/**
 * @group Vault management
 *
 * @subgroup Webhooks
 */
class WebhookController extends ApiController
{
    public function __construct()
    {
        $this->middleware('abilities:read')->only(['index', 'show']);
        $this->middleware('abilities:write')->only(['store', 'update', 'destroy']);

        parent::__construct();
    }

    /**
     * List all webhooks of a vault.
     *
     * Get all the webhooks in the vault.
     */
    #[QueryParam('limit', 'int', description: 'A limit on the number of objects to be returned. Limit can range between 1 and 100, and the default is 10.', required: false, example: 10)]
    #[ResponseFromApiResource(WebhookResource::class, Webhook::class, collection: true)]
    public function index(Request $request, string $vaultId)
    {
        $vault = $request->user()->account->vaults()->findOrFail($vaultId);

        $webhooks = $vault->webhooks()
            ->orderBy('name')
            ->paginate($this->getLimitPerPage());

        return WebhookResource::collection($webhooks);
    }

    /**
     * Retrieve a webhook.
     *
     * Get a specific webhook object.
     */
    #[ResponseFromApiResource(WebhookResource::class, Webhook::class)]
    public function show(Request $request, string $vaultId, int $webhookId)
    {
        $vault = $request->user()->account->vaults()->findOrFail($vaultId);
        $webhook = $vault->webhooks()->findOrFail($webhookId);

        return new WebhookResource($webhook);
    }

    /**
     * Create a webhook.
     *
     * Creates a webhook that receives the events of the vault.
     */
    #[BodyParam('name', description: 'The name of the webhook. Max 255 characters.')]
    #[BodyParam('url', description: 'The URL that receives the events. Max 2048 characters.')]
    #[BodyParam('events', description: 'The events to listen to. Leave empty for every event.', required: false, example: ['deal.stage_changed'])]
    #[BodyParam('active', description: 'Whether the webhook is active.', required: false, example: true)]
    #[ResponseFromApiResource(WebhookResource::class, Webhook::class, status: 201)]
    public function store(Request $request, string $vaultId)
    {
        $data = [
            'account_id' => $request->user()->account_id,
            'author_id' => $request->user()->id,
            'vault_id' => $vaultId,
            'name' => $request->input('name'),
            'url' => $request->input('url'),
            'events' => $request->input('events'),
            'active' => $request->input('active'),
        ];

        $webhook = (new CreateWebhook)->execute($data);

        return new WebhookResource($webhook);
    }

    /**
     * Update a webhook.
     *
     * Updates a webhook object.
     */
    #[BodyParam('name', description: 'The name of the webhook.', required: false)]
    #[BodyParam('url', description: 'The URL that receives the events.', required: false)]
    #[BodyParam('events', description: 'The events to listen to. Leave empty for every event.', required: false)]
    #[BodyParam('active', description: 'Whether the webhook is active.', required: false)]
    #[ResponseFromApiResource(WebhookResource::class, Webhook::class)]
    public function update(Request $request, string $vaultId, int $webhookId)
    {
        $vault = $request->user()->account->vaults()->findOrFail($vaultId);
        $webhook = $vault->webhooks()->findOrFail($webhookId);

        $data = [
            'account_id' => $request->user()->account_id,
            'author_id' => $request->user()->id,
            'vault_id' => $vaultId,
            'webhook_id' => $webhookId,
            'name' => $request->input('name', $webhook->name),
            'url' => $request->input('url', $webhook->url),
            'events' => $request->input('events', $webhook->events),
            'active' => $request->input('active', $webhook->active),
        ];

        $webhook = (new UpdateWebhook)->execute($data);

        return new WebhookResource($webhook);
    }

    /**
     * Delete a webhook.
     *
     * Destroys a webhook object.
     */
    #[Response(['deleted' => true, 'id' => 1])]
    public function destroy(Request $request, string $vaultId, int $webhookId)
    {
        $data = [
            'account_id' => $request->user()->account_id,
            'author_id' => $request->user()->id,
            'vault_id' => $vaultId,
            'webhook_id' => $webhookId,
        ];

        (new DestroyWebhook)->execute($data);

        return $this->respondObjectDeleted($webhookId);
    }
}
