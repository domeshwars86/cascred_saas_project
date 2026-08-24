<?php

namespace Tests\Feature;

use App\Domains\Branch\Models\Branch;
use App\Domains\Company\Models\Company;
use App\Domains\Customer\Models\Customer;
use App\Domains\Customer\Models\CustomerAccount;
use App\Domains\Document\Models\Document;
use App\Domains\Shared\Services\CurrentCompany;
use App\Enums\DocumentType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * A customer uploading their own KYC documents through the portal -
 * reuses UploadDocumentAction (the same private-disk storage staff
 * uploads use, per CLAUDE.md #36) with ownership-only authorization
 * instead of DocumentPolicy's permission check, which would TypeError
 * against a CustomerAccount (PortalStoreDocumentRequest's docblock).
 */
class CustomerPortalDocumentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    private function accountFor(Customer $customer): CustomerAccount
    {
        return CustomerAccount::factory()->create([
            'customer_id' => $customer->id,
            'company_id' => $customer->company_id,
            'password' => Hash::make('password'),
        ]);
    }

    private function customerFor(Company $company): Customer
    {
        $branch = Branch::factory()->for($company)->create();

        return Customer::factory()->for($company)->create(['branch_id' => $branch->id]);
    }

    public function test_an_unauthenticated_visitor_cannot_upload_a_document(): void
    {
        $company = Company::factory()->create();
        $customer = $this->customerFor($company);

        $response = $this->post(route('portal.documents.store'), [
            'type' => DocumentType::Pan->value,
            'file' => UploadedFile::fake()->create('pan.pdf', 100, 'application/pdf'),
        ]);

        $response->assertRedirect(route('portal.login'));
        $this->assertSame(0, Document::withoutCompanyScope()->count());
    }

    public function test_a_customer_can_upload_their_own_document(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);
        $customer = $this->customerFor($company);
        $account = $this->accountFor($customer);

        $response = $this->actingAs($account, 'customer')->post(route('portal.documents.store'), [
            'type' => DocumentType::Pan->value,
            'file' => UploadedFile::fake()->create('pan-card.pdf', 100, 'application/pdf'),
        ]);

        $response->assertRedirect(route('portal.documents.index'));

        $document = Document::where('customer_id', $customer->id)->first();
        $this->assertNotNull($document);
        $this->assertSame($company->id, $document->company_id);
        $this->assertNull($document->uploaded_by_user_id);
        Storage::disk('local')->assertExists($document->disk_path);
    }

    public function test_a_customer_only_sees_their_own_documents(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);
        $customer = $this->customerFor($company);
        $account = $this->accountFor($customer);
        $ownDocument = Document::factory()->create(['customer_id' => $customer->id, 'company_id' => $company->id]);

        $otherCustomer = $this->customerFor($company);
        Document::factory()->create(['customer_id' => $otherCustomer->id, 'company_id' => $company->id]);

        $response = $this->actingAs($account, 'customer')->get(route('portal.documents.index'));

        $response->assertOk();
        $response->assertViewHas('documents', fn ($documents) => $documents->count() === 1 && $documents->first()->id === $ownDocument->id);
    }

    public function test_a_customer_can_download_their_own_document(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);
        $customer = $this->customerFor($company);
        $account = $this->accountFor($customer);

        $this->actingAs($account, 'customer')->post(route('portal.documents.store'), [
            'type' => DocumentType::Aadhaar->value,
            'file' => UploadedFile::fake()->create('aadhaar.pdf', 100, 'application/pdf'),
        ]);
        $document = Document::where('customer_id', $customer->id)->first();

        $response = $this->actingAs($account, 'customer')->get(route('portal.documents.download', $document));

        $response->assertOk();
    }

    public function test_a_customer_cannot_download_another_customers_document(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);
        $customer = $this->customerFor($company);
        $account = $this->accountFor($customer);

        $otherCustomer = $this->customerFor($company);
        $foreignDocument = Document::factory()->create(['customer_id' => $otherCustomer->id, 'company_id' => $company->id]);

        $response = $this->actingAs($account, 'customer')->get(route('portal.documents.download', $foreignDocument));

        $response->assertNotFound();
    }

    public function test_an_unsupported_file_type_is_rejected(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);
        $customer = $this->customerFor($company);
        $account = $this->accountFor($customer);

        $response = $this->actingAs($account, 'customer')->post(route('portal.documents.store'), [
            'type' => DocumentType::Pan->value,
            'file' => UploadedFile::fake()->create('malware.exe', 100, 'application/x-msdownload'),
        ]);

        $response->assertSessionHasErrors('file');
        $this->assertSame(0, Document::withoutCompanyScope()->where('customer_id', $customer->id)->count());
    }
}
