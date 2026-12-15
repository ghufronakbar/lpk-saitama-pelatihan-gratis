<?php

namespace Database\Factories;

use App\Enums\ApplicationStatus;
use App\Enums\DocumentType;
use App\Enums\Education;
use App\Enums\Gender;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Application>
 */
class ApplicationFactory extends Factory
{
    /**
     * Draft kosong (baru dibuka, belum diisi).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
        ];
    }

    /**
     * Langkah 1 & 2 terisi lengkap dan valid. NIK dibuat cocok dengan
     * tanggal lahir & jenis kelamin (lihat App\Support\NikInspector).
     */
    public function filled(): static
    {
        return $this->state(function () {
            $gender = fake()->randomElement(Gender::cases());
            $birthDate = CarbonImmutable::instance(fake()->dateTimeBetween('-30 years', '-17 years'))->startOfDay();

            return [
                'current_step' => 3,
                'nik' => self::nikFor($birthDate, $gender),
                'birth_place' => fake()->city(),
                'birth_date' => $birthDate->toDateString(),
                'ktp_address' => fake()->streetAddress().', '.fake()->city(),
                'domicile_same_as_ktp' => true,
                'domicile_address' => null,
                'gender' => $gender,
                'education' => fake()->randomElement([Education::Sma, Education::Smk, Education::D3, Education::S1]),
                'height_cm' => fake()->numberBetween(150, 185),
                'weight_kg' => fake()->numberBetween(45, 80).'.0',
                'has_scar_tattoo_piercing' => false,
                'has_keloid' => false,
                'has_scoliosis_xo_legs' => false,
                'has_fracture_history' => false,
                'has_eye_condition' => false,
                'has_serious_disease' => false,
                'has_asthma_tb' => false,
            ];
        });
    }

    /** Terisi lengkap + kelima berkas sudah ada, siap dikirim. */
    public function ready(): static
    {
        return $this->filled()
            ->state(['current_step' => Application::LAST_STEP])
            ->afterCreating(function (Application $application) {
                foreach (DocumentType::cases() as $type) {
                    ApplicationDocument::factory()->for($application)->create(['type' => $type]);
                }
            });
    }

    public function submitted(): static
    {
        return $this->ready()->state(fn () => [
            'status' => ApplicationStatus::Submitted,
            'submitted_at' => now(),
            'consent_at' => now(),
            'status_changed_at' => now(),
        ]);
    }

    public static function nikFor(CarbonImmutable $birthDate, Gender $gender): string
    {
        $day = $birthDate->day + ($gender === Gender::Female ? 40 : 0);

        return '3308'
            .fake()->numerify('##')
            .sprintf('%02d%s', $day, $birthDate->format('my'))
            .fake()->numerify('####');
    }
}
