<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DocumentType;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Services\DocumentStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Pratinjau/unduh berkas pendaftar oleh admin (docs/teknis/modul/04-berkas.md#penyajian-berkas).
 */
class ApplicationDocumentController extends Controller
{
    public function __construct(private readonly DocumentStorage $storage) {}

    public function __invoke(Request $request, Application $application, DocumentType $type): StreamedResponse
    {
        Gate::authorize('view', $application);

        $document = $application->documents()->where('type', $type)->firstOrFail();

        return $this->storage->response(
            $document,
            self::downloadName($application, $type, pathinfo($document->path, PATHINFO_EXTENSION)),
            $request->boolean('download'),
        );
    }

    /** "Budi Santoso" + KTP → "BUDI-SANTOSO-KTP.jpg", supaya rapi saat disimpan admin. */
    public static function downloadName(Application $application, DocumentType $type, string $extension): string
    {
        $name = Str::upper(Str::slug($application->user->name)) ?: 'PESERTA';

        return Str::limit($name, 60, '').'-'.Str::upper($type->value).'.'.$extension;
    }
}
