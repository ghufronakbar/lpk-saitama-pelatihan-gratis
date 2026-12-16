<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ApplicationStatus;
use App\Enums\Education;
use App\Enums\Gender;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\User;
use App\Presenters\AdminApplicationPresenter;
use Carbon\CarbonImmutable;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Ringkasan /dashboard. Angka dihitung langsung dari DB (skala ribuan baris tidak perlu cache).
 */
class DashboardController extends Controller
{
    /** Panjang grafik pendaftaran harian. */
    public const DAYS = 30;

    public function __invoke(): Response
    {
        /** @var array<string, int> $byStatus */
        $byStatus = Application::query()
            ->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($total) => (int) $total)
            ->all();

        $statuses = [];

        foreach (ApplicationStatus::cases() as $status) {
            $statuses[$status->value] = $byStatus[$status->value] ?? 0;
        }

        return Inertia::render('admin/dashboard', [
            'stats' => [
                'participants' => User::query()->where('role', UserRole::Participant)->count(),
                'sent' => array_sum($statuses) - $statuses[ApplicationStatus::Draft->value],
                'statuses' => $statuses,
            ],
            'daily' => $this->daily(),
            'education' => $this->composition('education', Education::cases()),
            'gender' => $this->composition('gender', Gender::cases()),
            'recent' => Application::query()
                ->with(['user.referral', 'selectionSchedule'])
                ->where('status', '!=', ApplicationStatus::Draft)
                ->latest('submitted_at')
                ->latest('id')
                ->limit(5)
                ->get()
                ->map(AdminApplicationPresenter::row(...))
                ->all(),
        ]);
    }

    /**
     * Jumlah pendaftaran yang dikirim per hari, 30 hari terakhir (hari kosong = 0).
     *
     * @return list<array{date: string, total: int}>
     */
    private function daily(): array
    {
        $today = CarbonImmutable::today();
        $start = $today->subDays(self::DAYS - 1);

        $totals = Application::query()
            ->toBase()
            ->selectRaw('date(submitted_at) as day, count(*) as total')
            ->whereNotNull('submitted_at')
            ->where('submitted_at', '>=', $start)
            ->groupBy('day')
            ->pluck('total', 'day');

        $days = [];

        for ($day = $start; $day->lessThanOrEqualTo($today); $day = $day->addDay()) {
            $days[] = ['date' => $day->toDateString(), 'total' => (int) ($totals[$day->toDateString()] ?? 0)];
        }

        return $days;
    }

    /**
     * Komposisi pendaftar yang sudah kirim menurut satu kolom enum.
     *
     * @param  list<Education>|list<Gender>  $cases
     * @return list<array{value: string, label: string, total: int}>
     */
    private function composition(string $column, array $cases): array
    {
        $totals = Application::query()
            ->toBase()
            ->select("{$column} as value")
            ->selectRaw('count(*) as total')
            ->where('status', '!=', ApplicationStatus::Draft->value)
            ->groupBy($column)
            ->pluck('total', 'value');

        return array_map(fn (Education|Gender $case) => [
            'value' => $case->value,
            'label' => $case->label(),
            'total' => (int) ($totals[$case->value] ?? 0),
        ], $cases);
    }
}
