<?php

namespace Tests\Feature;

use App\Domains\Company\Models\Company;
use App\Domains\Shared\Models\Concerns\BelongsToCompany;
use App\Domains\Shared\Services\CurrentCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Verifies the BelongsToCompany trait's isolation contract in isolation from
 * any real domain model, using a throwaway fixture table that exists only
 * for this test.
 */
class BelongsToCompanyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('scoped_fixture_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained('companies');
            $table->string('name');
            $table->timestamps();
        });
    }

    public function test_queries_only_return_the_current_companys_records(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();

        ScopedFixtureRecord::withoutCompanyScope()->create(['company_id' => $companyA->id, 'name' => 'A record']);
        ScopedFixtureRecord::withoutCompanyScope()->create(['company_id' => $companyB->id, 'name' => 'B record']);

        app(CurrentCompany::class)->set($companyA);

        $records = ScopedFixtureRecord::all();

        $this->assertCount(1, $records);
        $this->assertSame('A record', $records->first()->name);
    }

    public function test_company_id_is_auto_filled_on_create_when_not_given(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);

        $record = ScopedFixtureRecord::create(['name' => 'Auto-filled']);

        $this->assertSame($company->id, $record->company_id);
    }

    public function test_without_company_scope_bypasses_isolation(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();

        ScopedFixtureRecord::withoutCompanyScope()->create(['company_id' => $companyA->id, 'name' => 'A record']);
        ScopedFixtureRecord::withoutCompanyScope()->create(['company_id' => $companyB->id, 'name' => 'B record']);

        app(CurrentCompany::class)->set($companyA);

        $this->assertCount(2, ScopedFixtureRecord::withoutCompanyScope()->get());
    }

    public function test_it_fails_closed_when_no_company_is_resolved(): void
    {
        $company = Company::factory()->create();
        ScopedFixtureRecord::withoutCompanyScope()->create(['company_id' => $company->id, 'name' => 'Orphan-visible record']);

        // CurrentCompany is deliberately left unset here.
        $this->assertCount(0, ScopedFixtureRecord::all());
    }
}

/**
 * @property int $company_id
 * @property string $name
 */
class ScopedFixtureRecord extends Model
{
    use BelongsToCompany;

    protected $table = 'scoped_fixture_records';

    protected $fillable = ['company_id', 'name'];
}
