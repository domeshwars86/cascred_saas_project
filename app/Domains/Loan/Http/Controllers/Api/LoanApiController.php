<?php

namespace App\Domains\Loan\Http\Controllers\Api;

use App\Domains\Loan\Http\Resources\LoanResource;
use App\Domains\Loan\Models\Loan;
use App\Http\Controllers\Controller;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * First API resource built (CLAUDE.md #37's own example list leads with
 * /api/v1/loans) - read-only for now (index/show), matching how the web
 * LoanController itself started with read/create before approve/reject/
 * disburse followed later. Other resources (customers, payments) follow
 * the same shape when built.
 *
 * No explicit Policy check beyond what BelongsToCompany's route-model-
 * binding already enforces (a foreign company's loan 404s before this
 * method runs) - deliberately mirrors LoanController::show()'s web
 * behavior exactly, since viewing a loan isn't gated by a specific
 * permission there either. The API isn't more restrictive than the web
 * UI for the same read.
 */
class LoanApiController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $loans = Loan::with(['customer', 'branch'])
            ->latest()
            ->paginate(20);

        return LoanResource::collection($loans);
    }

    public function show(Loan $loan): LoanResource
    {
        $loan->load(['customer', 'branch']);

        return new LoanResource($loan);
    }
}
