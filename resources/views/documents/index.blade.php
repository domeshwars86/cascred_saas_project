<x-app-layout>
    <x-slot name="header">
        <div class="d-flex align-items-center justify-content-between">
            <h2 class="h4 mb-0">{{ __('Documents') }} &mdash; {{ $customer->name }}</h2>
            <a href="{{ route('customers.edit', $customer) }}" class="btn btn-outline-secondary btn-sm">
                {{ __('Back to Customer') }}
            </a>
        </div>
    </x-slot>

    @if (session('status'))
        <div class="alert alert-success py-2 small">{{ session('status') }}</div>
    @endif

    @can('create', \App\Domains\Document\Models\Document::class)
        <div class="card mb-3">
            <div class="card-body">
                <form method="POST" action="{{ route('customers.documents.store', $customer) }}" enctype="multipart/form-data" class="row g-3 align-items-end">
                    @csrf

                    <div class="col-sm-4">
                        <x-input-label for="type" :value="__('Document Type')" />
                        <select id="type" name="type" class="form-select" required>
                            @foreach (\App\Enums\DocumentType::cases() as $type)
                                <option value="{{ $type->value }}" @selected(old('type') === $type->value)>
                                    {{ ucfirst(str_replace('_', ' ', $type->value)) }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('type')" />
                    </div>

                    <div class="col-sm-5">
                        <x-input-label for="file" :value="__('File (jpg, png, pdf — max 5MB)')" />
                        <input type="file" id="file" name="file" class="form-control" required accept=".jpg,.jpeg,.png,.pdf">
                        <x-input-error :messages="$errors->get('file')" />
                    </div>

                    <div class="col-sm-3">
                        <x-primary-button>{{ __('Upload') }}</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    @endcan

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>{{ __('Type') }}</th>
                        <th>{{ __('File') }}</th>
                        <th>{{ __('Uploaded') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($documents as $document)
                        <tr>
                            <td><span class="badge text-bg-secondary">{{ ucfirst(str_replace('_', ' ', $document->type->value)) }}</span></td>
                            <td>{{ $document->original_filename }}</td>
                            <td>{{ $document->created_at->format('Y-m-d H:i') }}</td>
                            <td class="text-end">
                                <div class="d-flex justify-content-end gap-2">
                                    @can('view', $document)
                                        <a href="{{ route('documents.download', $document) }}" class="btn btn-outline-secondary btn-sm">
                                            {{ __('Download') }}
                                        </a>
                                    @endcan
                                    @can('delete', $document)
                                        <form method="POST" action="{{ route('documents.destroy', $document) }}"
                                              onsubmit="return confirm('{{ __('Delete this document?') }}')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm">{{ __('Delete') }}</button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted py-4">{{ __('No documents uploaded yet.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
