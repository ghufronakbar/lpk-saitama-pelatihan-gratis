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
use Database\Seeders\RegionSampleSeeder;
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
     * Alamat memakai kode wilayah RegionSampleSeeder (diisi otomatis di tes).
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
                ...self::address('ktp', RegionSampleSeeder::MAGELANG),
                'domicile_same_as_ktp' => true,
                'gender' => $gender,
                'education' => fake()->randomElement([Education::Sma, Education::Smk, Education::D3, Education::S1]),
                'school_name' => 'SMK Negeri '.fake()->numberBetween(1, 3).' Magelang',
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

    /** Domisili berbeda dari KTP (Kota Yogyakarta). */
    public function livingElsewhere(): static
    {
        return $this->state(fn () => [
            'domicile_same_as_ktp' => false,
            ...self::address('domicile', RegionSampleSeeder::YOGYAKARTA),
        ]);
    }

    /** Terisi lengkap + nomor BPJS + kelima berkas sudah ada, siap dikirim. */
    public function ready(): static
    {
        return $this->filled()
            ->state(fn () => [
                'current_step' => Application::LAST_STEP,
                'bpjs_number' => fake()->numerify('0001#########'),
            ])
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

    /**
     * @param  array<string, string>  $regions  Kode wilayah, mis. RegionSampleSeeder::MAGELANG.
     * @return array<string, string>
     */
    public static function address(string $prefix, array $regions): array
    {
        $address = [];

        foreach ($regions as $part => $code) {
            $address["{$prefix}_{$part}"] = $code;
        }

        return [
            ...$address,
            "{$prefix}_rt" => sprintf('%03d', fake()->numberBetween(1, 12)),
            "{$prefix}_rw" => sprintf('%03d', fake()->numberBetween(1, 8)),
            "{$prefix}_address" => fake()->randomElement(['Jl. Melati', 'Jl. Pahlawan', 'Dusun Krajan', 'Jl. Kenanga']).' No. '.fake()->numberBetween(1, 99),
        ];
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
