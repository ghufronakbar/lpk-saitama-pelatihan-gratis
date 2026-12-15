<?php

namespace App\Http\Controllers\Participant;

use App\Enums\ApplicationStatus;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Presenters\ApplicationPresenter;
use App\Support\ApplicationRules;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class SubmitController extends Controller
{
    /**
     * Kirim pendaftaran. Setelah ini data tidak bisa diubah lagi (K-09).
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $request->validate([
            'declaration' => ['accepted'],
            'consent' => ['accepted'],
        ], [
            'declaration.accepted' => 'Centang pernyataan bahwa data yang kamu isi benar.',
            'consent.accepted' => 'Centang persetujuan pemrosesan data pribadi.',
        ]);

        $user = $request->user();
        $user->ensureApplication();

        DB::transaction(function () use ($user) {
            // Kunci baris supaya klik ganda tidak menghasilkan dua log.
            $application = Application::query()->whereBelongsTo($user)->lockForUpdate()->firstOrFail();
            Gate::forUser($user)->authorize('update', $application);

            $data = ApplicationPresenter::validationData($application);

            Validator::make(
                $data,
                [...ApplicationRules::personal($application), ...ApplicationRules::physical($data)],
                ApplicationRules::messages(),
                ApplicationRules::attributes(),
            )->validate();

            if (! $application->hasAllDocuments()) {
                throw ValidationException::withMessages([
                    'documents' => 'Upload kelima berkas terlebih dahulu.',
                ]);
            }

            $now = now();

            $application->forceFill([
                'status' => ApplicationStatus::Submitted,
                'current_step' => Application::LAST_STEP,
                'domicile_address' => $application->domicile_same_as_ktp
                    ? $application->ktp_address
                    : $application->domicile_address,
                'consent_at' => $now,
                'submitted_at' => $now,
                'status_changed_at' => $now,
            ]);

            try {
                $application->save();
            } catch (UniqueConstraintViolationException) {
                // Pendaftar lain baru saja mengirim NIK yang sama.
                throw ValidationException::withMessages(['nik' => ApplicationRules::messages()['nik.unique']]);
            }

            $application->statusLogs()->create([
                'from_status' => ApplicationStatus::Draft,
                'to_status' => ApplicationStatus::Submitted,
                'changed_by' => $user->id,
            ]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pendaftaran berhasil dikirim.']);

        return to_route('form');
    }
}
