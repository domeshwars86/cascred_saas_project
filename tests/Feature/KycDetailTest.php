<?php

namespace Tests\Feature;

use App\Domains\Company\Models\Company;
use App\Domains\Customer\Models\Customer;
use App\Domains\KYC\Models\KycDetail;
use App\Domains\Shared\Services\CurrentCompany;
use App\Enums\KycStatus;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class KycDetailTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_kyc_detail_belongs_to_a_customer(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);
        $customer = Customer::factory()->for($company)->create();

        $kyc = KycDetail::factory()->for($company)->create(['customer_id' => $customer->id]);

        $this->assertTrue($kyc->customer->is($customer));
        $this->assertTrue($customer->kycDetail->is($kyc));
    }

    public function test_pan_and_aadhaar_are_encrypted_at_rest(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);
        $customer = Customer::factory()->for($company)->create();

        $kyc = KycDetail::factory()->for($company)->create([
            'customer_id' => $customer->id,
            'pan_number' => 'ABCDE1234F',
            'aadhaar_number' => '123456789012',
        ]);

        // The model attribute decrypts transparently...
        $this->assertSame('ABCDE1234F', $kyc->pan_number);
        $this->assertSame('123456789012', $kyc->aadhaar_number);

        // ...but the raw database value must never be the plaintext.
        $raw = DB::table('kyc_details')->where('id', $kyc->id)->first();
        $this->assertStringNotContainsString('ABCDE1234F', $raw->pan_number);
        $this->assertStringNotContainsString('123456789012', $raw->aadhaar_number);
    }

    public function test_pan_and_aadhaar_are_excluded_from_array_and_json_serialization(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);
        $customer = Customer::factory()->for($company)->create();

        $kyc = KycDetail::factory()->for($company)->create([
            'customer_id' => $customer->id,
            'pan_number' => 'ABCDE1234F',
            'aadhaar_number' => '123456789012',
        ]);

        $array = $kyc->toArray();
        $this->assertArrayNotHasKey('pan_number', $array);
        $this->assertArrayNotHasKey('aadhaar_number', $array);
        $this->assertStringNotContainsString('ABCDE1234F', $kyc->toJson());
        $this->assertStringNotContainsString('123456789012', $kyc->toJson());
    }

    public function test_masked_helpers_show_only_the_last_four_characters(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);
        $customer = Customer::factory()->for($company)->create();

        $kyc = KycDetail::factory()->for($company)->create([
            'customer_id' => $customer->id,
            'pan_number' => 'ABCDE1234F',
            'aadhaar_number' => '123456789012',
        ]);

        $this->assertSame('XXXXXX234F', $kyc->maskedPanNumber());
        $this->assertSame('XXXXXXXX9012', $kyc->maskedAadhaarNumber());
    }

    public function test_a_customer_may_have_at_most_one_kyc_detail(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);
        $customer = Customer::factory()->for($company)->create();

        KycDetail::factory()->for($company)->create(['customer_id' => $customer->id]);

        $this->expectException(QueryException::class);

        KycDetail::factory()->for($company)->create(['customer_id' => $customer->id]);
    }

    public function test_kyc_details_are_scoped_to_the_current_company(): void
    {
        $companyA = Company::factory()->create();
        app(CurrentCompany::class)->set($companyA);
        $customerA = Customer::factory()->for($companyA)->create();
        KycDetail::factory()->for($companyA)->create(['customer_id' => $customerA->id]);

        $companyB = Company::factory()->create();
        app(CurrentCompany::class)->set($companyB);
        $customerB = Customer::factory()->for($companyB)->create();
        KycDetail::factory()->for($companyB)->create(['customer_id' => $customerB->id]);

        app(CurrentCompany::class)->set($companyA);
        $this->assertCount(1, KycDetail::all());
    }

    public function test_default_status_is_pending(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);
        $customer = Customer::factory()->for($company)->create();

        $kyc = KycDetail::factory()->for($company)->create(['customer_id' => $customer->id]);

        $this->assertSame(KycStatus::Pending, $kyc->status);
    }
}
