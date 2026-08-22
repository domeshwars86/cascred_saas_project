<?php

namespace App\Domains\Branch\Actions;

use App\Domains\Branch\DTO\UpdateBranchDTO;
use App\Domains\Branch\Models\Branch;

/**
 * Deliberately does not regenerate the slug on rename - it's a stable
 * internal identifier, not something that should silently change out
 * from under any future code that references it.
 */
class UpdateBranchAction
{
    public function handle(Branch $branch, UpdateBranchDTO $dto): Branch
    {
        $branch->update([
            'name' => $dto->name,
            'status' => $dto->status,
        ]);

        return $branch;
    }
}
