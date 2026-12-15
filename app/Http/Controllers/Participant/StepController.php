<?php

namespace App\Http\Controllers\Participant;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Support\ApplicationInput;
use App\Support\ApplicationRules;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

class StepController extends Controller
{
    /**
     * "Lanjut": validasi ketat satu langkah, simpan, lalu buka langkah berikutnya.
     */
    public function __invoke(Request $request, int $step): RedirectResponse
    {
        $application = $request->user()->ensureApplication();
        Gate::authorize('update', $application);

        match ($step) {
            1 => $this->savePersonal($request, $application),
            2 => $this->savePhysical($request, $application),
            3 => $this->saveDocuments($request, $application),
            // Rute membatasi {step} ke 1–3; ini hanya jaring pengaman.
            default => abort(404),
        };

        $application->forceFill([
            'current_step' => max($application->current_step, $step + 1),
        ])->save();

        return to_route('form');
    }

    private function savePersonal(Request $request, Application $application): void
    {
        $input = ApplicationInput::normalize($request->only(Application::PERSONAL_FIELDS));

        $data = Validator::make($input, ApplicationRules::personal($application, $input), ApplicationRules::messages(), ApplicationRules::attributes())
            ->validate();

        // Alamat domisili disalin dari alamat KTP saat dikirim (SubmitController).
        if ($data['domicile_same_as_ktp']) {
            foreach (Application::ADDRESS_PARTS as $part) {
                $data["domicile_{$part}"] = null;
            }
        }

        $application->fill($data);
    }

    private function savePhysical(Request $request, Application $application): void
    {
        $input = ApplicationInput::normalize($request->only(Application::PHYSICAL_FIELDS));

        $data = Validator::make($input, ApplicationRules::physical($input), ApplicationRules::messages(), ApplicationRules::attributes())
            ->validate();

        $application->fill(self::cleanPhysical($data));
    }

    private function saveDocuments(Request $request, Application $application): void
    {
        $input = ApplicationInput::normalize($request->only(Application::DOCUMENT_FIELDS));

        $validator = Validator::make($input, ApplicationRules::documents(), ApplicationRules::messages(), ApplicationRules::attributes());

        // Nomor BPJS dan kelengkapan file dilaporkan sekaligus.
        $validator->after(function (ValidatorContract $validator) use ($application) {
            if (! $application->hasAllDocuments()) {
                $validator->errors()->add('documents', 'Upload kelima berkas terlebih dahulu.');
            }
        });

        $application->fill($validator->validate());
    }

    /**
     * Keterangan dikosongkan jika jawabannya "Tidak"; nilai mata kosong
     * dianggap 0 jika ada kondisi mata, dan dikosongkan jika tidak ada.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function cleanPhysical(array $data): array
    {
        $pairs = [
            'has_scar_tattoo_piercing' => 'scar_tattoo_piercing_note',
            'has_keloid' => 'keloid_note',
            'has_scoliosis_xo_legs' => 'scoliosis_xo_legs_note',
            'has_fracture_history' => 'fracture_history_note',
            'has_serious_disease' => 'serious_disease_note',
            'has_asthma_tb' => 'asthma_tb_note',
        ];

        foreach ($pairs as $flag => $note) {
            if (! filter_var($data[$flag], FILTER_VALIDATE_BOOL)) {
                $data[$note] = null;
            }
        }

        $hasEyeCondition = filter_var($data['has_eye_condition'], FILTER_VALIDATE_BOOL);

        foreach (['eye_minus', 'eye_cylinder', 'eye_plus'] as $field) {
            $data[$field] = $hasEyeCondition ? ($data[$field] ?? 0) : null;
        }

        return $data;
    }
}
