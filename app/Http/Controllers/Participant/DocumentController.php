<?php

namespace App\Http\Controllers\Participant;

use App\Enums\DocumentType;
use App\Http\Controllers\Controller;
use App\Presenters\ApplicationPresenter;
use App\Services\DocumentStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Berkas milik peserta yang sedang login. Rute tidak menerima ID pendaftaran,
 * jadi peserta hanya bisa menyentuh berkasnya sendiri.
 */
class DocumentController extends Controller
{
    public function __construct(private readonly DocumentStorage $storage) {}

    /**
     * Upload atau ganti satu jenis berkas (langsung saat file dipilih).
     */
    public function store(Request $request, DocumentType $type): JsonResponse
    {
        $application = $request->user()->ensureApplication();
        Gate::authorize('update', $application);

        $request->validate(DocumentStorage::rules(), DocumentStorage::messages());

        /** @var UploadedFile $file */
        $file = $request->file('file');
        $document = $this->storage->store($application, $type, $file);

        return response()->json([
            'document' => ApplicationPresenter::documentSlot($type, $document),
        ]);
    }

    public function destroy(Request $request, DocumentType $type): JsonResponse
    {
        $application = $request->user()->ensureApplication();
        Gate::authorize('update', $application);

        $document = $application->documents()->where('type', $type)->firstOrFail();
        $this->storage->delete($application, $document);

        return response()->json([
            'document' => ApplicationPresenter::documentSlot($type, null),
        ]);
    }

    /**
     * Pratinjau (inline) atau unduh (?download=1) berkas sendiri.
     */
    public function show(Request $request, DocumentType $type): StreamedResponse
    {
        $application = $request->user()->application;
        abort_if($application === null, 404);
        Gate::authorize('view', $application);

        $document = $application->documents()->where('type', $type)->firstOrFail();
        $extension = pathinfo($document->path, PATHINFO_EXTENSION);

        return $this->storage->response($document, strtoupper($type->value).'.'.$extension, $request->boolean('download'));
    }
}
