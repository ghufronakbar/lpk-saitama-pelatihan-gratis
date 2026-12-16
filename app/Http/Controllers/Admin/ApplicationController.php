<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ApplicationStatus;
use App\Enums\Education;
use App\Enums\Gender;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\SelectionSchedule;
use App\Presenters\AdminApplicationPresenter;
use App\Support\ApplicationFilters;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Daftar & detail pendaftar (docs/teknis/modul/05-dashboard-admin.md).
 */
class ApplicationController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = ApplicationFilters::fromRequest($request);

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
}
