<?php

use App\Domains\Contact\ManageContact\Api\Controllers\ContactController;
use App\Domains\Settings\ManageUsers\Api\Controllers\UserController;
use App\Domains\Vault\ManageCompanies\Api\Controllers\CompanyController;
use App\Domains\Vault\ManageDeals\Api\Controllers\DealController;
use App\Domains\Vault\ManageVault\Api\Controllers\VaultController;
use App\Domains\Vault\ManageWebhooks\Api\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the bootstrap/app.php file and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->name('api.')->group(function () {
    // users
    Route::get('user', [UserController::class, 'user']);
    Route::apiResource('users', UserController::class)->only(['index', 'show']);

    // vaults
    Route::apiResource('vaults', VaultController::class);

    // data inside a vault
    Route::prefix('vaults/{vault}')->group(function () {
        Route::apiResource('deals', DealController::class);
        Route::put('deals/{deal}/stage', [DealController::class, 'updateStage'])->name('deals.stage.update');
        Route::get('deals/{deal}/activities', [DealController::class, 'activities'])->name('deals.activities.index');
        Route::post('deals/{deal}/activities', [DealController::class, 'storeActivity'])->name('deals.activities.store');
        Route::delete('deals/{deal}/activities/{activity}', [DealController::class, 'destroyActivity'])->name('deals.activities.destroy');
        Route::apiResource('companies', CompanyController::class)->only(['index', 'show']);
        Route::apiResource('contacts', ContactController::class)->only(['index', 'show']);
        Route::apiResource('webhooks', WebhookController::class);
    });
});
