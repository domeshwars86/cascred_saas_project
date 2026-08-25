<?php

namespace Database\Factories;

use App\Domains\Customer\Models\Customer;
use App\Domains\Document\Models\Document;
use App\Enums\DocumentType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Document>
 */
class DocumentFactory extends Factory
{
    protected $model = Document::class;

    /**
     * disk_path points at a filename that was never actually stored -
     * fine for tests that only assert against DB rows/relationships, but
     * anything exercising the real download path stores a real file via
     * UploadDocumentAction against Storage::fake() instead of this
     * factory, the same reasoning CustomerFactory documents for
     * company/branch/customer coordination.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $customer = Customer::factory()->create();
        $filename = Str::uuid().'.pdf';

        return [
            'company_id' => $customer->company_id,
            'customer_id' => $customer->id,
            'uploaded_by_user_id' => null,
            'type' => DocumentType::Other,
            'original_filename' => fake()->word().'.pdf',
            'disk_path' => "documents/{$customer->company_id}/{$customer->id}/{$filename}",
            'mime_type' => 'application/pdf',
            'size_bytes' => fake()->numberBetween(1024, 2 * 1024 * 1024),
        ];
    }
}
