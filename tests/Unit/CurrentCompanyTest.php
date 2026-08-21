<?php

namespace Tests\Unit;

use App\Domains\Company\Models\Company;
use App\Domains\Shared\Services\CurrentCompany;
use Tests\TestCase;

class CurrentCompanyTest extends TestCase
{
    public function test_it_starts_empty(): void
    {
        $current = new CurrentCompany;

        $this->assertFalse($current->has());
        $this->assertNull($current->get());
        $this->assertNull($current->id());
    }

    public function test_it_can_be_set_and_read(): void
    {
        $company = new Company;
        $company->id = 42; // direct assignment: id is deliberately not mass-assignable
        $current = new CurrentCompany;

        $current->set($company);

        $this->assertTrue($current->has());
        $this->assertSame($company, $current->get());
        $this->assertSame(42, $current->id());
    }

    public function test_it_can_be_cleared(): void
    {
        $company = new Company;
        $company->id = 1;

        $current = new CurrentCompany;
        $current->set($company);

        $current->clear();

        $this->assertFalse($current->has());
        $this->assertNull($current->id());
    }
}
