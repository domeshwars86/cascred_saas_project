<?php

namespace App\Domains\Branch\Actions;

use App\Domains\Branch\DTO\StoreBranchDTO;
use App\Domains\Branch\Models\Branch;
use App\Enums\BranchStatus;
use Illuminate\Support\Str;

class CreateBranchAction
{
    public function handle(int $companyId, StoreBranchDTO $dto): Branch
    {
        return Branch::create([
            'company_id' => $companyId,
            'name' => $dto->name,
            'slug' => $this->uniqueSlug($companyId, $dto->name),
            'status' => BranchStatus::Active,
        ]);
    }

    /**
     * Appends a numeric suffix on collision (e.g. two branches both named
     * "Main Branch" in the same company) rather than rejecting the
     * request - the slug is an internal identifier, not something the
     * user is asked to type or fix themselves.
     */
    private function uniqueSlug(int $companyId, string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $suffix = 1;

        while (Branch::where('company_id', $companyId)->where('slug', $slug)->exists()) {
            $suffix++;
            $slug = "{$base}-{$suffix}";
        }

        return $slug;
    }
}
