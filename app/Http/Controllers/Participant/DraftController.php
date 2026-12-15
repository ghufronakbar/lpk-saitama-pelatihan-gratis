<?php

namespace App\Http\Controllers\Participant;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Support\ApplicationInput;
use App\Support\ApplicationRules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

class DraftController extends Controller
{
    /**
     * Autosave: simpan field yang berubah. Validasi longgar per field, jadi
     * satu nilai yang salah tipe tidak menggagalkan field lain.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $application = $request->user()->ensureApplication();
        Gate::authorize('update', $application);

        $fields = [...Application::PERSONAL_FIELDS, ...Application::PHYSICAL_FIELDS, ...Application::DOCUMENT_FIELDS];
        $input = ApplicationInput::normalize($request->only($fields));
        $rules = ApplicationRules::draft($application);

        $valid = [];
        $rejected = [];

        foreach ($input as $field => $value) {
            $validator = Validator::make(
                [$field => $value],
                [$field => $rules[$field]],
                ApplicationRules::messages(),
                ApplicationRules::attributes(),
            );

            if ($validator->fails()) {
                $rejected[$field] = $validator->errors()->first($field);
            } else {
                $valid[$field] = $value;
            }
        }

        $application->fill($valid)->save();

        return response()->json([
            'saved_at' => $application->updated_at?->toIso8601String(),
            'rejected' => (object) $rejected,
        ]);
    }
}
