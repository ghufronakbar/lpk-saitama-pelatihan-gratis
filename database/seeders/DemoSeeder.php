<?php

namespace Database\Seeders;

use App\Enums\ApplicationStatus;
use App\Enums\DocumentType;
use App\Enums\Education;
use App\Enums\Gender;
use App\Enums\UserRole;
use App\Models\Application;
use App\Models\Referral;
use App\Models\SelectionSchedule;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Factories\ApplicationFactory;
use Faker\Factory;
use Faker\Generator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravolt\Indonesia\Models\City;
use Laravolt\Indonesia\Models\District;
use Laravolt\Indonesia\Models\Province;
use Laravolt\Indonesia\Models\Village;
use RuntimeException;

/**
 * 50 pendaftar palsu (semua lewat referral demo DEMO…) untuk mencoba dashboard & export di lokal.
 * Jalankan: php artisan db:seed --class=DemoSeeder
 *
 * Semua akun demo memakai email @demo.test. Menjalankan ulang seeder menghapus
 * akun demo lama (beserta berkasnya) lalu membuat yang baru.
 *
 * Butuh data wilayah: php artisan laravolt:indonesia:seed (K-29).
 */
class DemoSeeder extends Seeder
{
    public const EMAIL_DOMAIN = 'demo.test';

    private const STATUSES = [
        'draft' => 12,
        'submitted' => 14,
        'in_review' => 5,
        'selection' => 4,
        'accepted' => 8,
        'rejected' => 7,
    ];

    /**
     * Referral demo (kode diawali DEMO). Dibuat sekali, dipakai ulang saat seeder dijalankan lagi.
     * Yang terakhir nonaktif, untuk mencoba tampilan referral nonaktif.
     *
     * @var array<string, array{0: string, 1: bool}>
     */
    private const REFERRALS = [
        'DEMOALUMNI' => ['Alumni LPK Saitama', true],
        'DEMOIG' => ['Instagram LPK Saitama', true],
        'DEMOSMKN1' => ['SMK Negeri 1 Magelang', true],
        'DEMOSURYA' => ['Pak Suryanto (perekrut)', true],
        'DEMOPAMERAN' => ['Pameran Pendidikan 2025', false],
    ];

    /** Awalan keterangan jadwal demo, untuk mengenali jadwal yang boleh dihapus saat seeder diulang. */
    private const SCHEDULE_MARK = 'Data demo.';

    /**
     * Jadwal seleksi demo: [tempat, selisih hari dari hari ini, waktu, keterangan]. Yang pertama sudah lewat.
     *
     * @var list<array{0: string, 1: int, 2: string|null, 3: string}>
     */
    private const SCHEDULES = [
        ['Magelang', -10, '09:00', 'Kantor LPK Saitama. Bawa KTP asli dan alat tulis.'],
        ['Magelang', 9, '09:00', 'Kantor LPK Saitama. Bawa KTP asli dan alat tulis.'],
        ['Yogyakarta', 16, null, 'Waktu dan alamat lengkap menyusul lewat WhatsApp.'],
    ];

    /** Urutan referral per pendaftar, diulang. */
    private const REFERRAL_PATTERN = ['DEMOIG', 'DEMOALUMNI', 'DEMOIG', 'DEMOSMKN1', 'DEMOSURYA', 'DEMOIG', 'DEMOSURYA', 'DEMOPAMERAN', 'DEMOALUMNI', 'DEMOIG'];

    /** @var array<string, int> kode → id */
    private array $referralIds = [];

    /** @var list<SelectionSchedule> */
    private array $schedules = [];

    private Generator $faker;

    private ?int $adminId = null;

    /** @var list<string> */
    private array $provinceCodes = [];

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('DemoSeeder tidak boleh dijalankan di production.');
        }

        $this->provinceCodes = self::codes(Province::query());

        if ($this->provinceCodes === []) {
            throw new RuntimeException('Data wilayah kosong. Jalankan dulu: php artisan laravolt:indonesia:seed');
        }

        $this->faker = Factory::create('id_ID');
        $this->faker->seed(20261215);
        $this->adminId = User::query()->where('role', UserRole::Admin)->value('id');

        $this->deleteOldDemo();
        $this->createReferrals();
        $this->createSchedules();

        $index = 0;

        foreach (self::STATUSES as $status => $count) {
            for ($i = 0; $i < $count; $i++) {
                $this->createApplicant(ApplicationStatus::from($status), $index++);
            }
        }

        $this->command->info('Dibuat 50 pendaftar demo (@'.self::EMAIL_DOMAIN.').');
    }

    private function deleteOldDemo(): void
    {
        $users = User::query()->where('email', 'like', '%@'.self::EMAIL_DOMAIN)->with('application')->get();

        foreach ($users as $user) {
            if ($user->application !== null) {
                Storage::disk('local')->deleteDirectory('berkas/'.$user->application->ulid);
            }

            $user->delete();
        }

        // Jadwal demo yang sudah dipakai pendaftar lain (bukan demo) dibiarkan.
        SelectionSchedule::query()
            ->where('description', 'like', self::SCHEDULE_MARK.'%')
            ->whereDoesntHave('applications')
            ->delete();
    }

    private function createSchedules(): void
    {
        $this->schedules = array_map(fn (array $schedule) => SelectionSchedule::create([
            'place' => $schedule[0],
            'date' => CarbonImmutable::today()->addDays($schedule[1])->toDateString(),
            'time' => $schedule[2],
            'description' => self::SCHEDULE_MARK.' '.$schedule[3],
        ]), self::SCHEDULES);
    }

    /** Jadwal seleksi seorang pendaftar demo; null = tidak lewat tahap seleksi. */
    private function scheduleFor(ApplicationStatus $status, CarbonImmutable $sentAt, int $index): ?SelectionSchedule
    {
        return match ($status) {
            ApplicationStatus::Selection => $this->schedules[$index % 2 + 1],
            // Sebagian yang sudah ada hasilnya ikut seleksi yang lewat (kirim jauh sebelum tanggalnya).
            ApplicationStatus::Accepted, ApplicationStatus::Rejected => $sentAt->lessThan(CarbonImmutable::now()->subDays(20))
                ? $this->schedules[0]
                : null,
            default => null,
        };
    }

    private function createReferrals(): void
    {
        foreach (self::REFERRALS as $code => [$name, $active]) {
            $referral = Referral::query()->firstOrCreate(['code' => $code], ['name' => $name, 'is_active' => $active]);
            $this->referralIds[$code] = $referral->id;
        }
    }

    private function createApplicant(ApplicationStatus $status, int $index): void
    {
        $faker = $this->faker;
        $gender = $faker->randomElement(Gender::cases());
        $name = $faker->firstName($gender === Gender::Male ? 'male' : 'female').' '.$faker->lastName();
        $birthDate = CarbonImmutable::instance($faker->dateTimeBetween('-29 years', '-18 years'))->startOfDay();
        $sentAt = CarbonImmutable::now()->subMinutes($faker->numberBetween(30, 40 * 24 * 60));
        $registeredAt = $sentAt->subDays($faker->numberBetween(0, 6))->subMinutes($faker->numberBetween(5, 600));

        $user = User::query()->forceCreate([
            'name' => $name,
            'email' => Str::slug($name, '.').'.'.$index.'@'.self::EMAIL_DOMAIN,
            'phone' => '08'.$faker->unique()->numerify('1#########'),
            'role' => UserRole::Participant,
            'referral_id' => $this->referralIds[self::REFERRAL_PATTERN[$index % count(self::REFERRAL_PATTERN)]],
            'password' => Hash::make(Str::random(32)),
            'created_at' => $registeredAt,
            'updated_at' => $registeredAt,
        ]);

        $isDraft = $status === ApplicationStatus::Draft;
        $schedule = $this->scheduleFor($status, $sentAt, $index);
        // Draft berhenti di langkah yang berbeda-beda: 1 (baru isi sebagian), 2, 3 (upload berkas), 4.
        $step = $isDraft ? [1, 1, 2, 2, 3, 3, 3, 4][$index % 8] : Application::LAST_STEP;

        $application = new Application;
        $application->forceFill([
            'user_id' => $user->id,
            'status' => $status,
            'selection_schedule_id' => $schedule?->id,
            'current_step' => $step,
            'created_at' => $registeredAt,
            'updated_at' => $isDraft ? $registeredAt->addMinutes(20) : $sentAt,
        ]);

        $application->forceFill($this->personalData($gender, $birthDate, $index));

        if ($step >= 2 && ! ($isDraft && $step === 2)) {
            $application->forceFill($this->physicalData($index));
        }

        if ($isDraft && $step === 1) {
            // Baru mengisi sebagian data pribadi: alamat KTP berhenti di kecamatan.
            $application->forceFill([
                'ktp_village_code' => null, 'ktp_rt' => null, 'ktp_rw' => null, 'ktp_address' => null,
                'education' => null, 'school_name' => null,
            ]);
        }

        // Sebagian draft di langkah Berkas belum mengisi nomor BPJS.
        if ($step >= 3 && (! $isDraft || $index % 4 !== 2)) {
            $application->forceFill(['bpjs_number' => '000'.$this->faker->numerify('##########')]);
        }

        if (! $isDraft) {
            $application->forceFill([
                'consent_at' => $sentAt,
                'submitted_at' => $sentAt,
                'status_changed_at' => $sentAt,
            ]);

            // Sama seperti SubmitController: domisili "sama dengan KTP" disalin utuh.
            if ($application->domicile_same_as_ktp) {
                foreach (Application::ADDRESS_PARTS as $part) {
                    $application->setAttribute("domicile_{$part}", $application->getAttribute("ktp_{$part}"));
                }
            }
        }

        $application->save();

        $documentCount = $isDraft ? ($step >= 3 ? $index % 6 : 0) : count(DocumentType::cases());

        foreach (array_slice(DocumentType::cases(), 0, $documentCount) as $type) {
            $this->createDocument($application, $type, $name, $index);
        }

        if (! $isDraft) {
            $this->createLogs($application, $status, $schedule, $sentAt, $user->id, $index);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function personalData(Gender $gender, CarbonImmutable $birthDate, int $index): array
    {
        $faker = $this->faker;
        $nik = ApplicationFactory::nikFor($birthDate, $gender);

        // Dua pendaftar dengan NIK yang tidak cocok, untuk mencoba peringatan otomatis.
        if ($index % 23 === 5) {
            $nik = substr($nik, 0, 6).'0101'.substr($nik, 10);
        }

        $sameDomicile = $index % 3 !== 0;
        $education = $faker->randomElement([
            Education::Sma, Education::Sma, Education::Smk, Education::Smk, Education::Smk,
            Education::Smk, Education::D3, Education::S1, Education::D1, Education::Sma,
        ]);

        return [
            'nik' => $nik,
            'birth_place' => $faker->city(),
            'birth_date' => $birthDate->toDateString(),
            ...$this->address('ktp'),
            'domicile_same_as_ktp' => $sameDomicile,
            ...($sameDomicile ? [] : $this->address('domicile')),
            'gender' => $gender,
            'education' => $education,
            'school_name' => match ($education) {
                Education::Sma => 'SMA Negeri '.$faker->numberBetween(1, 5).' '.$faker->city(),
                Education::Smk => 'SMK '.$faker->randomElement(['Negeri 1', 'Negeri 2', 'Muhammadiyah 1', 'Ma\'arif']).' '.$faker->city(),
                default => $faker->randomElement(['Universitas Tidar', 'Politeknik Negeri Semarang', 'Universitas Negeri Yogyakarta', 'Universitas Muhammadiyah Magelang']),
            },
        ];
    }

    /**
     * Alamat dengan wilayah asli dari data Laravolt. Sebagian besar dari Jawa
     * Tengah (sekitar LPK), sisanya provinsi acak.
     *
     * @return array<string, string>
     */
    private function address(string $prefix): array
    {
        $faker = $this->faker;
        $pick = fn (Builder $query): string => $faker->randomElement(self::codes($query));

        $province = in_array('33', $this->provinceCodes, true) && $faker->boolean(70)
            ? '33'
            : $faker->randomElement($this->provinceCodes);
        $city = $pick(City::query()->where('province_code', $province));
        $district = $pick(District::query()->where('city_code', $city));

        return [
            "{$prefix}_province_code" => $province,
            "{$prefix}_city_code" => $city,
            "{$prefix}_district_code" => $district,
            "{$prefix}_village_code" => $pick(Village::query()->where('district_code', $district)),
            "{$prefix}_rt" => sprintf('%03d', $faker->numberBetween(1, 15)),
            "{$prefix}_rw" => sprintf('%03d', $faker->numberBetween(1, 9)),
            "{$prefix}_address" => $faker->randomElement([
                $faker->streetName().' No. '.$faker->buildingNumber(),
                'Dusun '.$faker->lastName(),
            ]),
        ];
    }

    /**
     * Kode wilayah urut, supaya pilihan faker (ber-seed) selalu sama.
     *
     * @param  Builder<Province>|Builder<City>|Builder<District>|Builder<Village>  $query
     * @return list<string>
     */
    private static function codes(Builder $query): array
    {
        return array_values(array_map(strval(...), $query->orderBy('code')->pluck('code')->all()));
    }

    /**
     * @return array<string, mixed>
     */
    private function physicalData(int $index): array
    {
        $faker = $this->faker;
        $height = $faker->numberBetween(150, 182);
        $bmi = $index % 17 === 3 ? 33.5 : ($index % 19 === 7 ? 16.2 : $faker->randomFloat(1, 18.5, 26));
        $eye = $index % 4 === 0;

        $condition = fn (int $mod, string $note) => $index % $mod === 1 ? [true, $note] : [false, null];

        [$scar, $scarNote] = $condition(5, $faker->randomElement(['Tindik telinga (sudah dilepas)', 'Bekas luka jatuh di lutut kiri', 'Tato kecil di lengan kanan']));
        [$keloid, $keloidNote] = $condition(11, 'Keloid kecil di bahu');
        [$scoliosis, $scoliosisNote] = $condition(13, 'Kaki O ringan');
        [$fracture, $fractureNote] = $condition(7, 'Patah tulang tangan kanan tahun 2019, sudah sembuh');
        [$asthma, $asthmaNote] = $condition(16, 'Asma ringan saat kecil, tidak kambuh lagi');

        return [
            'height_cm' => $height,
            'weight_kg' => number_format($bmi * ($height / 100) ** 2, 1, '.', ''),
            'has_scar_tattoo_piercing' => $scar,
            'scar_tattoo_piercing_note' => $scarNote,
            'has_keloid' => $keloid,
            'keloid_note' => $keloidNote,
            'has_scoliosis_xo_legs' => $scoliosis,
            'scoliosis_xo_legs_note' => $scoliosisNote,
            'has_fracture_history' => $fracture,
            'fracture_history_note' => $fractureNote,
            'has_eye_condition' => $eye,
            'eye_minus' => $eye ? $faker->randomElement(['0.50', '1.00', '1.50', '2.25']) : null,
            'eye_cylinder' => $eye && $index % 8 === 0 ? '0.50' : null,
            'eye_plus' => null,
            'has_serious_disease' => false,
            'serious_disease_note' => null,
            'has_asthma_tb' => $asthma,
            'asthma_tb_note' => $asthmaNote,
        ];
    }

    private function createDocument(Application $application, DocumentType $type, string $name, int $index): void
    {
        $isPdf = $type === DocumentType::Ijazah && $index % 4 === 0;
        $extension = $isPdf ? 'pdf' : 'jpg';
        $path = 'berkas/'.$application->ulid.'/'.$type->value.'-'.Str::lower((string) Str::ulid()).'.'.$extension;
        $contents = $isPdf
            ? self::pdf('CONTOH '.Str::upper($type->label()).' - '.Str::upper($name))
            : self::image($type, $name);

        Storage::disk('local')->put($path, $contents);

        $application->documents()->create([
            'type' => $type,
            'path' => $path,
            'original_name' => Str::slug($type->label()).'.'.$extension,
            'mime' => $isPdf ? 'application/pdf' : 'image/jpeg',
            'size_bytes' => strlen($contents),
        ]);
    }

    private function createLogs(Application $application, ApplicationStatus $status, ?SelectionSchedule $schedule, CarbonImmutable $sentAt, int $userId, int $index): void
    {
        $steps = [[ApplicationStatus::Draft, ApplicationStatus::Submitted, $userId, null]];

        if ($status === ApplicationStatus::InReview || $schedule !== null || ($index % 2 === 0 && $status !== ApplicationStatus::Submitted)) {
            $steps[] = [ApplicationStatus::Submitted, ApplicationStatus::InReview, $this->adminId, 'Berkas lengkap, lanjut wawancara.'];
        }

        if ($schedule !== null) {
            $steps[] = [ApplicationStatus::InReview, ApplicationStatus::Selection, $this->adminId, null];
        }

        if ($status === ApplicationStatus::Accepted || $status === ApplicationStatus::Rejected) {
            $from = end($steps)[1];
            $note = $status === ApplicationStatus::Accepted ? null : $this->faker->randomElement([
                'Usia di luar ketentuan angkatan ini.',
                'Tidak hadir saat jadwal wawancara.',
                null,
            ]);
            $steps[] = [$from, $status, $this->adminId, $note];
        }

        $at = $sentAt;

        foreach ($steps as $i => [$from, $to, $by, $note]) {
            if ($i > 0) {
                // Admin memproses beberapa jam/hari kemudian, tetapi tidak melewati sekarang.
                $at = min($at->addHours($this->faker->numberBetween(5, 72)), CarbonImmutable::now());
            }

            if ($from === ApplicationStatus::Selection && $schedule !== null) {
                // Hasil seleksi dicatat sehari setelah tanggal seleksi.
                $at = $schedule->date->addDay()->setTime(10, 0);
            }

            $log = $application->statusLogs()->make([
                'from_status' => $from,
                'to_status' => $to,
                'selection_label' => $to === ApplicationStatus::Selection ? $schedule?->label() : null,
                'changed_by' => $by,
                'note' => $note,
            ]);
            $log->created_at = $at;
            $log->save();
        }

        $application->forceFill(['status_changed_at' => $at])->saveQuietly();
    }

    /** Gambar contoh berlabel (bukan dokumen asli), dibuat dengan GD. */
    private static function image(DocumentType $type, string $name): string
    {
        $isCard = in_array($type, [DocumentType::Ktp, DocumentType::Bpjs], true);
        [$width, $height] = $isCard ? [300, 190] : [240, 330];
        $colors = [
            'ktp' => [190, 214, 240], 'kk' => [214, 234, 214], 'akta' => [246, 236, 200],
            'bpjs' => [208, 240, 222], 'ijazah' => [236, 222, 246],
        ][$type->value];

        $canvas = imagecreatetruecolor($width, $height);
        imagefill($canvas, 0, 0, (int) imagecolorallocate($canvas, ...$colors));
        $ink = (int) imagecolorallocate($canvas, 21, 64, 106);
        imagerectangle($canvas, 4, 4, $width - 5, $height - 5, $ink);
        imagestring($canvas, 5, 14, 14, 'CONTOH '.Str::upper($type->label()), $ink);
        imagestring($canvas, 3, 14, 40, Str::limit(Str::upper($name), 34, ''), $ink);
        imagestring($canvas, 2, 14, $height - 26, 'Data demo - bukan dokumen asli', $ink);

        for ($line = 0; $line < ($isCard ? 6 : 14); $line++) {
            imagefilledrectangle($canvas, 14, 66 + $line * 16, $width - 14 - ($line * 23) % 90, 70 + $line * 16, $ink);
        }

        $scaled = imagescale($canvas, $width * 3, $height * 3, IMG_NEAREST_NEIGHBOUR) ?: $canvas;

        ob_start();
        imagejpeg($scaled, null, 80);

        return (string) ob_get_clean();
    }

    /** PDF satu halaman berisi satu baris teks. */
    private static function pdf(string $text): string
    {
        $text = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], Str::ascii($text));
        $stream = "BT /F1 18 Tf 60 780 Td ({$text}) Tj ET";
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];

        foreach ($objects as $i => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n{$object}\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= 'xref'."\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";

        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf.'trailer'."\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";
    }
}
