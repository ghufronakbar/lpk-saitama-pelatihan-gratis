<?php

namespace App\Http\Controllers\Participant;

use App\Enums\ApplicationStatus;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Presenters\ApplicationPresenter;
use App\Support\ApplicationRules;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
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
                [
                    ...ApplicationRules::personal($application, $data),
                    ...ApplicationRules::physical($data),
                    ...ApplicationRules::documents(),
                ],
                ApplicationRules::messages(),
                ApplicationRules::attributes(),
            )->after(function (ValidatorContract $validator) use ($application) {
                if (! $application->hasAllDocuments()) {
                    $validator->errors()->add('documents', 'Upload kelima berkas terlebih dahulu.');
                }
            })->validate();

            $now = now();

            // Domisili "sama dengan KTP" disimpan utuh, supaya data terkirim berdiri sendiri.
            if ($application->domicile_same_as_ktp) {
                foreach (Application::ADDRESS_PARTS as $part) {
                    $application->setAttribute("domicile_{$part}", $application->getAttribute("ktp_{$part}"));
                }
            }

            $application->forceFill([
                'status' => ApplicationStatus::Submitted,
                'current_step' => Application::LAST_STEP,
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
