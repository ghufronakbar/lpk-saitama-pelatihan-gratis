<?php

namespace App\Http\Controllers\Admin;

use App\Exports\ApplicationsExport;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Support\ApplicationFilters;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Unduh .xlsx sesuai filter aktif di tabel pendaftar. Dijalankan sinkron (K-03).
 */
class ApplicationExportController extends Controller
{
    public function __invoke(Request $request): BinaryFileResponse|RedirectResponse
    {
        $filters = ApplicationFilters::fromRequest($request);
        $rows = $filters->apply(Application::query())->toBase()->getCountForPagination();

        if ($rows > ApplicationsExport::MAX_ROWS) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => "Data terlalu banyak untuk diexport sekaligus ({$rows} baris). Persempit dengan filter tanggal kirim.",
            ]);

            return to_route('dashboard.applications.index', $request->query());
        }

        // Jejak audit tanpa isi data pribadi (kata kunci pencarian bisa berupa NIK).
        Log::info('Export pendaftar', ['admin_id' => $request->user()?->id, 'rows' => $rows]);

        return Excel::download(
            new ApplicationsExport($filters),
            'pendaftar-pelatihan-gratis-'.now()->format('Ymd-Hi').'.xlsx',
        );
    }
}
