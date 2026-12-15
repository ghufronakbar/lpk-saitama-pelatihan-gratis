<?php

namespace App\Http\Controllers\Participant;

use App\Http\Controllers\Controller;
use App\Presenters\ApplicationPresenter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FormController extends Controller
{
    /**
     * Stepper (status draft) atau ruang tunggu (sudah dikirim).
     * Server adalah sumber kebenaran: refresh/perangkat lain melanjutkan dari sini.
     */
    public function show(Request $request): Response
    {
        $application = $request->user()->ensureApplication();

        return Inertia::render('form/index', ApplicationPresenter::page($application));
    }
}
