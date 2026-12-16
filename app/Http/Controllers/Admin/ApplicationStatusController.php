<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ApplicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateStatusRequest;
use App\Models\Application;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Ubah status pendaftar + catat log (K-08). Admin tidak mengubah data isian.
 */
class ApplicationStatusController extends Controller
{
    public function __invoke(UpdateStatusRequest $request, Application $application): RedirectResponse
    {
        $to = $request->targetStatus();
        $schedule = $request->schedule();

        DB::transaction(function () use ($request, $application, $to, $schedule) {
            // Kunci baris & cek ulang: dua admin bisa mengubah status bersamaan.
            $locked = Application::query()->whereKey($application->id)->lockForUpdate()->firstOrFail();
            $from = $locked->status;

            if (! $from->adminCanTransitionTo($to)) {
                throw ValidationException::withMessages(['status' => $request->transitionMessage($from, $to)]);
            }

            $locked->forceFill(['status' => $to, 'status_changed_at' => now()]);

            if ($schedule !== null) {
                $locked->selection_schedule_id = $schedule->id;
            } elseif ($from === ApplicationStatus::Selection && $to === ApplicationStatus::InReview) {
                // Batal ikut seleksi. Setelah ada hasil (Diterima/Tidak Lolos) jadwalnya tetap
                // disimpan, termasuk saat hasilnya dikoreksi (K-45).
                $locked->selection_schedule_id = null;
            }

            $locked->save();

            $locked->statusLogs()->create([
                'from_status' => $from,
                'to_status' => $to,
                'selection_label' => $schedule?->label(),
                'changed_by' => $request->user()?->id,
                'note' => $request->note(),
            ]);
        });

        $message = "Status diubah menjadi {$to->label()}".($schedule === null ? '.' : ": {$schedule->label()}.");
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return to_route('dashboard.applications.show', $application);
    }
}
