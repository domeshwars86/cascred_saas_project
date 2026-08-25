<?php

namespace App\Domains\Customer\Http\Controllers\Portal;

use App\Domains\Customer\Http\Requests\Portal\PortalStoreDocumentRequest;
use App\Domains\Document\Actions\UploadDocumentAction;
use App\Domains\Document\DTO\StoreDocumentDTO;
use App\Domains\Document\Models\Document;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * A customer uploading their own KYC documents (in addition to staff
 * being able to upload on their behalf via DocumentController) - reuses
 * the same UploadDocumentAction/private-disk storage, just with
 * ownership-only authorization instead of a permission check (see
 * PortalStoreDocumentRequest's docblock) and uploaded_by_user_id left
 * null, since there is no staff User in this flow at all.
 */
class PortalDocumentController extends Controller
{
    public function index(): View
    {
        $account = Auth::guard('customer')->user();

        return view('portal.documents.index', [
            'documents' => Document::where('customer_id', $account->customer_id)->latest()->get(),
        ]);
    }

    public function store(PortalStoreDocumentRequest $request, UploadDocumentAction $action): RedirectResponse
    {
        $account = Auth::guard('customer')->user();

        $dto = StoreDocumentDTO::fromArray([
            'customer_id' => $account->customer_id,
            'type' => $request->validated('type'),
        ]);

        $action->handle(
            companyId: $account->company_id,
            dto: $dto,
            file: $request->file('file'),
            uploadedByUserId: null,
        );

        return redirect()->route('portal.documents.index')->with('status', 'Document uploaded.');
    }

    public function download(Document $document): StreamedResponse
    {
        $account = Auth::guard('customer')->user();

        abort_unless($document->customer_id === $account->customer_id, 404);

        return Storage::disk('local')->download($document->disk_path, $document->original_filename);
    }
}
