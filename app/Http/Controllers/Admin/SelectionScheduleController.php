<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SelectionScheduleRequest;
use App\Models\SelectionSchedule;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Kelola tempat + jadwal seleksi (docs/teknis/modul/07-seleksi.md).
 * Jadwal yang sudah dipakai pendaftar bisa diubah, tetapi tidak bisa dihapus.
 */
class SelectionScheduleController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/selections/index', [
            'schedules' => array_map(fn (SelectionSchedule $schedule) => [
                ...$schedule->summary(),
                'applications_count' => (int) $schedule->applications_count,
            ], SelectionSchedule::ordered(SelectionSchedule::query()->withCount('applications'))),
            'today' => today()->toDateString(),
        ]);
    }

    public function store(SelectionScheduleRequest $request): RedirectResponse
    {
        $schedule = SelectionSchedule::create($request->values());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Jadwal {$schedule->label()} ditambahkan."]);

        return to_route('dashboard.selections.index');
    }

    public function update(SelectionScheduleRequest $request, SelectionSchedule $schedule): RedirectResponse
    {
        $schedule->update($request->values());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Jadwal {$schedule->label()} disimpan."]);

        return to_route('dashboard.selections.index');
    }

    public function destroy(SelectionSchedule $schedule): RedirectResponse
    {
        $used = $schedule->applications()->count();

        if ($used > 0) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => "Jadwal {$schedule->label()} sudah dipakai {$used} pendaftar, jadi tidak bisa dihapus.",
            ]);

            return to_route('dashboard.selections.index');
        }

        $schedule->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => "Jadwal {$schedule->label()} dihapus."]);

        return to_route('dashboard.selections.index');
    }
}
