<?php

use App\Enums\ApplicationStatus;
use App\Enums\Education;
use App\Enums\Gender;
use App\Models\Application;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('ringkasan menghitung akun, status, grafik harian, dan komposisi', function () {
    $this->travelTo(now()->setTime(12, 0));

    User::factory()->create(); // akun tanpa pendaftaran
    Application::factory()->create(); // draft
    Application::factory()->submitted()->create(['education' => Education::Smk, 'gender' => Gender::Male, 'submitted_at' => now()]);
    Application::factory()->submitted()->create(['education' => Education::Smk, 'gender' => Gender::Female, 'submitted_at' => now()->subDays(2)]);
    Application::factory()->submitted()->create(['status' => ApplicationStatus::Accepted, 'education' => Education::S1, 'gender' => Gender::Female, 'submitted_at' => now()->subDays(40)]);

    $this->actingAs(User::factory()->admin()->create())
        ->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/dashboard')
            ->where('stats.participants', 5)
            ->where('stats.sent', 3)
            ->where('stats.statuses.draft', 1)
            ->where('stats.statuses.submitted', 2)
            ->where('stats.statuses.accepted', 1)
            ->where('stats.statuses.rejected', 0)
            ->has('daily', 30)
            ->where('daily.29', ['date' => now()->toDateString(), 'total' => 1])
            ->where('daily.27', ['date' => now()->subDays(2)->toDateString(), 'total' => 1])
            ->where('daily.0.total', 0)
            ->where('education', fn ($items) => collect($items)->firstWhere('value', 'smk')['total'] === 2
                && collect($items)->firstWhere('value', 's1')['total'] === 1
                && collect($items)->firstWhere('value', 'd4')['total'] === 0)
            ->where('gender', fn ($items) => collect($items)->pluck('total', 'value')->all() === ['L' => 1, 'P' => 2])
            ->has('recent', 3)
            ->where('recent.0.status', 'submitted'));
});
