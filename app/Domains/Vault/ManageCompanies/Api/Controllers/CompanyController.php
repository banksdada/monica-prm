<?php

namespace App\Domains\Vault\ManageCompanies\Api\Controllers;

use App\Http\Controllers\ApiController;
use App\Http\Resources\CompanyResource;
use App\Models\Company;
use Illuminate\Http\Request;
use Knuckles\Scribe\Attributes\{QueryParam,ResponseFromApiResource};

/**
 * @group Vault management
 *
 * @subgroup Companies
 */
class CompanyController extends ApiController
{
    public function __construct()
    {
        $this->middleware('abilities:read');

        parent::__construct();
    }

    /**
     * List all companies of a vault.
     *
     * Get all the companies in the vault.
     */
    #[QueryParam('limit', 'int', description: 'A limit on the number of objects to be returned. Limit can range between 1 and 100, and the default is 10.', required: false, example: 10)]
    #[ResponseFromApiResource(CompanyResource::class, Company::class, collection: true)]
    public function index(Request $request, string $vaultId)
    {
        $vault = $request->user()->account->vaults()->findOrFail($vaultId);

        $companies = $vault->companies()
            ->orderBy('name')
            ->paginate($this->getLimitPerPage());

        return CompanyResource::collection($companies);
    }

    /**
     * Retrieve a company.
     *
     * Get a specific company object.
     */
    #[ResponseFromApiResource(CompanyResource::class, Company::class)]
    public function show(Request $request, string $vaultId, int $companyId)
    {
        $vault = $request->user()->account->vaults()->findOrFail($vaultId);
        $company = $vault->companies()->findOrFail($companyId);

        return new CompanyResource($company);
    }
}
