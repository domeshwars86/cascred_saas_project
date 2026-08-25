<?php

namespace Tests\Feature;

use App\Domains\Branch\Models\Branch;
use App\Domains\Company\Actions\SeedDefaultRolesForCompanyAction;
use App\Domains\Company\Models\Company;
use App\Domains\Customer\Models\Customer;
use App\Domains\Document\Models\Document;
use App\Domains\Shared\Services\CurrentCompany;
use App\Enums\DocumentType;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * document.upload/view/delete are new permissions built alongside this
 * domain (unlike report.view, there was no pre-existing unused enum
 * case here) - CLAUDE.md #36's requirement that KYC documents never sit
 * behind a predictable public URL is the core thing under test:
 * everything goes through Storage::fake('local'), the same private disk
 * production uses, never the public disk.
 */
class DocumentWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        Storage::fake('local');
    }

    private function userWithRole(Company $company, string $role): User
    {
        // Several tests below need two different roles within the same
        // company (e.g. Admin to upload, Branch Manager to attempt a
        // delete) - only seed once per company, since
        // SeedDefaultRolesForCompanyAction::handle() creates fresh Role
        // rows every call and a second call collides on the unique
        // name+guard+company_id constraint.
        if (! Role::where('company_id', $company->id)->exists()) {
            app(SeedDefaultRolesForCompanyAction::class)->handle($company);
        }

        $user = User::factory()->create(['company_id' => $company->id]);

        app(PermissionRegistrar::class)->setPermissionsTeamId($company->id);
        $user->assignRole($role);

        return $user;
    }

    public function test_a_user_with_permission_can_upload_a_document(): void
    {
        $company = Company::factory()->create();
        $user = $this->userWithRole($company, 'Admin');
        app(CurrentCompany::class)->set($company);
        $branch = Branch::factory()->for($company)->create();
        $customer = Customer::factory()->for($company)->create(['branch_id' => $branch->id]);

        $file = UploadedFile::fake()->create('pan-card.pdf', 100, 'application/pdf');

        $response = $this->actingAs($user)->post(route('customers.documents.store', $customer), [
            'type' => DocumentType::Pan->value,
            'file' => $file,
        ]);

        $response->assertRedirect(route('customers.documents.index', $customer));

        $document = Document::first();
        $this->assertNotNull($document);
        $this->assertSame($company->id, $document->company_id);
        $this->assertSame($customer->id, $document->customer_id);
        $this->assertSame(DocumentType::Pan, $document->type);
        $this->assertSame('pan-card.pdf', $document->original_filename);
        $this->assertSame($user->id, $document->uploaded_by_user_id);
        Storage::disk('local')->assertExists($document->disk_path);
    }

    public function test_a_user_without_permission_cannot_upload_a_document(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]); // no role
        app(CurrentCompany::class)->set($company);
        $branch = Branch::factory()->for($company)->create();
        $customer = Customer::factory()->for($company)->create(['branch_id' => $branch->id]);

        $response = $this->actingAs($user)->post(route('customers.documents.store', $customer), [
            'type' => DocumentType::Pan->value,
            'file' => UploadedFile::fake()->create('pan-card.pdf', 100, 'application/pdf'),
        ]);

        $response->assertForbidden();
        $this->assertSame(0, Document::count());
    }

    public function test_a_document_cannot_be_uploaded_against_a_customer_from_another_company(): void
    {
        $company = Company::factory()->create();
        $user = $this->userWithRole($company, 'Admin');

        $otherCompany = Company::factory()->create();
        $otherBranch = Branch::factory()->for($otherCompany)->create();
        $foreignCustomer = Customer::factory()->for($otherCompany)->create(['branch_id' => $otherBranch->id]);

        $response = $this->actingAs($user)->post(route('customers.documents.store', $foreignCustomer), [
            'type' => DocumentType::Pan->value,
            'file' => UploadedFile::fake()->create('pan-card.pdf', 100, 'application/pdf'),
        ]);

        $response->assertNotFound();
        $this->assertSame(0, Document::count());
    }

    public function test_an_unsupported_file_type_is_rejected(): void
    {
        $company = Company::factory()->create();
        $user = $this->userWithRole($company, 'Admin');
        app(CurrentCompany::class)->set($company);
        $branch = Branch::factory()->for($company)->create();
        $customer = Customer::factory()->for($company)->create(['branch_id' => $branch->id]);

        $response = $this->actingAs($user)->post(route('customers.documents.store', $customer), [
            'type' => DocumentType::Pan->value,
            'file' => UploadedFile::fake()->create('malware.exe', 100, 'application/x-msdownload'),
        ]);

        $response->assertSessionHasErrors('file');
        $this->assertSame(0, Document::count());
    }

    public function test_a_user_with_view_permission_can_download_their_companys_document(): void
    {
        $company = Company::factory()->create();
        $user = $this->userWithRole($company, 'Admin');
        app(CurrentCompany::class)->set($company);
        $branch = Branch::factory()->for($company)->create();
        $customer = Customer::factory()->for($company)->create(['branch_id' => $branch->id]);

        $file = UploadedFile::fake()->create('aadhaar.pdf', 100, 'application/pdf');
        $this->actingAs($user)->post(route('customers.documents.store', $customer), [
            'type' => DocumentType::Aadhaar->value,
            'file' => $file,
        ]);
        $document = Document::first();

        $response = $this->actingAs($user)->get(route('documents.download', $document));

        $response->assertOk();
    }

    public function test_a_user_from_another_company_cannot_download_this_document(): void
    {
        $company = Company::factory()->create();
        $user = $this->userWithRole($company, 'Admin');
        app(CurrentCompany::class)->set($company);
        $branch = Branch::factory()->for($company)->create();
        $customer = Customer::factory()->for($company)->create(['branch_id' => $branch->id]);
        $this->actingAs($user)->post(route('customers.documents.store', $customer), [
            'type' => DocumentType::Aadhaar->value,
            'file' => UploadedFile::fake()->create('aadhaar.pdf', 100, 'application/pdf'),
        ]);
        $document = Document::first();

        $otherCompany = Company::factory()->create();
        $userFromOtherCompany = $this->userWithRole($otherCompany, 'Admin');

        $response = $this->actingAs($userFromOtherCompany)->get(route('documents.download', $document));

        $response->assertNotFound();
    }

    public function test_a_user_with_delete_permission_can_delete_a_document(): void
    {
        $company = Company::factory()->create();
        $user = $this->userWithRole($company, 'Admin');
        app(CurrentCompany::class)->set($company);
        $branch = Branch::factory()->for($company)->create();
        $customer = Customer::factory()->for($company)->create(['branch_id' => $branch->id]);
        $this->actingAs($user)->post(route('customers.documents.store', $customer), [
            'type' => DocumentType::Photograph->value,
            'file' => UploadedFile::fake()->create('photo.jpg', 100, 'image/jpeg'),
        ]);
        $document = Document::first();

        $response = $this->actingAs($user)->delete(route('documents.destroy', $document));

        $response->assertRedirect(route('customers.documents.index', $customer));
        $this->assertSoftDeleted($document);
    }

    public function test_a_branch_manager_without_delete_permission_cannot_delete_a_document(): void
    {
        $company = Company::factory()->create();
        $admin = $this->userWithRole($company, 'Admin');
        app(CurrentCompany::class)->set($company);
        $branch = Branch::factory()->for($company)->create();
        $customer = Customer::factory()->for($company)->create(['branch_id' => $branch->id]);
        $this->actingAs($admin)->post(route('customers.documents.store', $customer), [
            'type' => DocumentType::Photograph->value,
            'file' => UploadedFile::fake()->create('photo.jpg', 100, 'image/jpeg'),
        ]);
        $document = Document::first();

        $branchManager = $this->userWithRole($company, 'Branch Manager'); // has upload/view, not delete

        $response = $this->actingAs($branchManager)->delete(route('documents.destroy', $document));

        $response->assertForbidden();
        $this->assertNotSoftDeleted($document);
    }

    public function test_the_documents_index_view_renders_for_a_customer(): void
    {
        $company = Company::factory()->create();
        $user = $this->userWithRole($company, 'Admin');
        app(CurrentCompany::class)->set($company);
        $branch = Branch::factory()->for($company)->create();
        $customer = Customer::factory()->for($company)->create(['branch_id' => $branch->id]);

        $response = $this->actingAs($user)->get(route('customers.documents.index', $customer));

        $response->assertOk();
    }
}
