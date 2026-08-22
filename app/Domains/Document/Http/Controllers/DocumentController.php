<?php

namespace App\Domains\Document\Http\Controllers;

use App\Domains\Customer\Models\Customer;
use App\Domains\Document\Actions\DeleteDocumentAction;
use App\Domains\Document\Actions\UploadDocumentAction;
use App\Domains\Document\DTO\StoreDocumentDTO;
use App\Domains\Document\Http\Requests\StoreDocumentRequest;
use App\Domains\Document\Models\Document;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Nested under a Customer (/customers/{customer}/documents) rather than
 * flat /documents - a document only ever makes sense in the context of
 * the customer it belongs to, and $customer's route-model-binding
 * already enforces tenant isolation the same way every other
 * customer-scoped route in this app does (cross-company access 404s
 * before this controller runs at all).
 *
 * download()/destroy() take a bare {document} - deliberately not nested
 * under {customer} too, since Document itself is BelongsToCompany-scoped
 * and that alone is enough to 404 a foreign document; DocumentPolicy
 * additionally re-checks company_id as defense in depth, same as every
 * other Policy in this app.
 */
class DocumentController extends Controller
{
    public function index(Customer $customer): View
    {
        $this->authorize(Permission::DocumentView->value);

        return view('documents.index', [
            'customer' => $customer,
            'documents' => $customer->documents()->latest()->get(),
        ]);
    }

    public function store(Customer $customer, StoreDocumentRequest $request, UploadDocumentAction $action): RedirectResponse
    {
        $dto = StoreDocumentDTO::fromArray([
            'customer_id' => $customer->id,
            'type' => $request->validated('type'),
        ]);

        $action->handle(
            companyId: $customer->company_id,
            dto: $dto,
            file: $request->file('file'),
            uploadedByUserId: $request->user()->id,
        );

        return redirect()->route('customers.documents.index', $customer)->with('status', 'Document uploaded.');
    }

    public function download(Document $document): StreamedResponse
    {
        $this->authorize('view', $document);

        return Storage::disk('local')->download($document->disk_path, $document->original_filename);
    }

    public function destroy(Document $document, DeleteDocumentAction $action): RedirectResponse
    {
        $this->authorize('delete', $document);

        $customer = $document->customer;
        $action->handle($document);

        return redirect()->route('customers.documents.index', $customer)->with('status', 'Document deleted.');
    }
}
