<?php

namespace App\Domains\Vault\ManageVaultSettings\Web\Controllers;

use App\Domains\Vault\ManageVaultSettings\Web\ViewHelpers\VaultSettingsIndexViewHelper;
use App\Domains\Vault\ManageWebhooks\Services\CreateWebhook;
use App\Domains\Vault\ManageWebhooks\Services\DestroyWebhook;
use App\Domains\Vault\ManageWebhooks\Services\UpdateWebhook;
use App\Http\Controllers\Controller;
use App\Models\Vault;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class VaultSettingsWebhookController extends Controller
{
    public function store(Request $request, string $vaultId)
    {
        $data = [
            'account_id' => Auth::user()->account_id,
            'author_id' => Auth::id(),
            'vault_id' => $vaultId,
            'name' => $request->input('name'),
            'url' => $request->input('url'),
            'events' => $request->input('events'),
            'active' => true,
        ];

        $webhook = (new CreateWebhook)->execute($data);

        return response()->json([
            'data' => VaultSettingsIndexViewHelper::dtoWebhook($webhook),
        ], 201);
    }

    public function update(Request $request, string $vaultId, int $webhookId)
    {
        $vault = Vault::findOrFail($vaultId);
        $webhook = $vault->webhooks()->findOrFail($webhookId);

        $data = [
            'account_id' => Auth::user()->account_id,
            'author_id' => Auth::id(),
            'vault_id' => $vaultId,
            'webhook_id' => $webhookId,
            'name' => $request->input('name', $webhook->name),
            'url' => $request->input('url', $webhook->url),
            'events' => $request->input('events', $webhook->events),
            'active' => $request->input('active', $webhook->active),
        ];

        $webhook = (new UpdateWebhook)->execute($data);

        return response()->json([
            'data' => VaultSettingsIndexViewHelper::dtoWebhook($webhook),
        ], 200);
    }

    public function destroy(Request $request, string $vaultId, int $webhookId)
    {
        $data = [
            'account_id' => Auth::user()->account_id,
            'author_id' => Auth::id(),
            'vault_id' => $vaultId,
            'webhook_id' => $webhookId,
        ];

        (new DestroyWebhook)->execute($data);

        return response()->json([
            'data' => true,
        ], 200);
    }
}
