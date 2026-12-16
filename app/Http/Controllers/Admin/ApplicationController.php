<?php

namespace App\Http\Controllers\Admin;

use App\Actions\DeleteParticipant;
use App\Enums\ApplicationStatus;
use App\Enums\Education;
use App\Enums\Gender;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\SelectionSchedule;
use App\Presenters\AdminApplicationPresenter;
use App\Support\ApplicationFilters;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Daftar, detail, & hapus pendaftar (docs/teknis/modul/05-dashboard-admin.md).
 */
class ApplicationController extends Controller
{
    /** Filter daftar yang terakhir dibuka, supaya admin kembali ke sana setelah menghapus. */
    private const LIST_QUERY_KEY = 'dashboard.applications.query';

    public function index(Request $request): Response
    {
        $filters = ApplicationFilters::fromRequest($request);
        $request->session()->put(self::LIST_QUERY_KEY, Arr::except($request->query(), 'page'));

        $applications = $filters->apply(Application::query()->with(['user.referral', 'selectionSchedule']))
            ->paginate(ApplicationFilters::PER_PAGE)
            ->withQueryString()
            ->through(AdminApplicationPresenter::row(...));

        return Inertia::render('admin/applications/index', [
            'applications' => $applications,
            'filters' => $filters->toArray(),
            'filtered' => $filters->isFiltered(),
            'options' => [
                'status' => [
                    ['value' => ApplicationFilters::STATUS_SENT, 'label' => 'Semua yang sudah kirim'],
                    ...array_map(
                        fn (ApplicationStatus $status) => ['value' => $status->value, 'label' => $status->label()],
                        ApplicationStatus::cases(),
                    ),
                    ['value' => ApplicationFilters::STATUS_ALL, 'label' => 'Semua (termasuk belum kirim)'],
                ],
                'education' => Education::options(),
                'gender' => Gender::options(),
                'referral' => [
                    ['value' => '', 'label' => 'Semua referral'],
                    ...array_map(fn (array $referral) => [
                        'value' => (string) $referral['id'],
                        'label' => "{$referral['name']} ({$referral['code']})".($referral['is_active'] ? '' : ' · nonaktif'),
                    ], AdminApplicationPresenter::referralChoices()),
                ],
                'selection' => [
                    ['value' => '', 'label' => 'Semua jadwal'],
                    ...array_map(fn (SelectionSchedule $schedule) => [
                        'value' => (string) $schedule->id,
                        'label' => $schedule->label().($schedule->isPast() ? ' · sudah lewat' : ''),
                    ], SelectionSchedule::ordered(SelectionSchedule::query())),
                ],
            ],
        ]);
    }

    public function show(Application $application): Response
    {
        Gate::authorize('view', $application);

        return Inertia::render('admin/applications/show', AdminApplicationPresenter::detail($application));
    }

    /**
     * Hapus permanen peserta beserta akun dan berkasnya (K-49).
     */
    public function destroy(Request $request, Application $application, DeleteParticipant $deleteParticipant): RedirectResponse
    {
        Gate::authorize('delete', $application);

        $name = $application->user->name;
        $deleteParticipant->handle($application);

        // Jejak audit tanpa data pribadi. Level warning karena production memakai LOG_LEVEL=warning.
        Log::warning('Hapus peserta', [
            'admin_id' => $request->user()?->id,
            'reference' => $application->referenceNumber(),
            'status' => $application->status->value,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Data {$name} dihapus."]);

        return to_route('dashboard.applications.index', $request->session()->get(self::LIST_QUERY_KEY, []));
    }
}
