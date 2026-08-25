<?php

namespace App\Domains\Branch\Http\Controllers;

use App\Domains\Branch\Actions\CreateBranchAction;
use App\Domains\Branch\Actions\UpdateBranchAction;
use App\Domains\Branch\DTO\StoreBranchDTO;
use App\Domains\Branch\DTO\UpdateBranchDTO;
use App\Domains\Branch\Http\Requests\StoreBranchRequest;
use App\Domains\Branch\Http\Requests\UpdateBranchRequest;
use App\Domains\Branch\Models\Branch;
use App\Domains\Shared\Services\CurrentCompany;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BranchController extends Controller
{
    public function index(): View
    {
        $branches = Branch::withCount(['employees', 'customers'])
            ->orderBy('name')
            ->paginate(20);

        return view('branches.index', ['branches' => $branches]);
    }

    public function create(): View
    {
        $this->authorize('create', Branch::class);

        return view('branches.create');
    }

    public function store(StoreBranchRequest $request, CreateBranchAction $action): RedirectResponse
    {
        $branch = $action->handle(
            companyId: app(CurrentCompany::class)->id(),
            dto: StoreBranchDTO::fromArray($request->validated()),
        );

        return redirect()->route('branches.index')->with('status', "Branch \"{$branch->name}\" created.");
    }

    public function edit(Branch $branch): View
    {
        $this->authorize('update', $branch);

        return view('branches.edit', ['branch' => $branch]);
    }

    public function update(Branch $branch, UpdateBranchRequest $request, UpdateBranchAction $action): RedirectResponse
    {
        $action->handle($branch, UpdateBranchDTO::fromArray($request->validated()));

        return redirect()->route('branches.index')->with('status', 'Branch updated.');
    }
}
