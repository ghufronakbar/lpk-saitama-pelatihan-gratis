<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ApplicationStatus;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\SelectionSchedule;
use App\Support\SelectableSchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Ganti jadwal seleksi satu pendaftar tanpa mengubah statusnya (K-45),
 * mis. peserta berhalangan hadir. Dicatat di riwayat status.
 */
class ApplicationSelectionController extends Controller
{
    public function __invoke(Request $request, Application $application): RedirectResponse
    {
        Gate::authorize('changeStatus', $application);

        $request->validate([
            'selection_schedule_id' => ['bail', 'required', 'integer', new SelectableSchedule($application)],
        ], [
            'selection_schedule_id.required' => 'Pilih jadwal seleksi.',
            'selection_schedule_id.integer' => 'Jadwal seleksi tidak ditemukan.',
        ]);

        $schedule = SelectionSchedule::query()->whereKey($request->integer('selection_schedule_id'))->firstOrFail();

        DB::transaction(function () use ($request, $application, $schedule) {
            $locked = Application::query()->whereKey($application->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== ApplicationStatus::Selection) {
                throw ValidationException::withMessages([
                    'selection_schedule_id' => 'Jadwal hanya bisa diganti selama status pendaftar "Seleksi".',
                ]);
            }

            if ($locked->selection_schedule_id === $schedule->id) {
                return;
            }

            $locked->forceFill(['selection_schedule_id' => $schedule->id])->save();

            $locked->statusLogs()->create([
                'from_status' => ApplicationStatus::Selection,
                'to_status' => ApplicationStatus::Selection,
                'selection_label' => $schedule->label(),
                'changed_by' => $request->user()?->id,
            ]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => "Jadwal seleksi diganti menjadi {$schedule->label()}."]);

        return to_route('dashboard.applications.show', $application);
    }
}
