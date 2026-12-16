<?php

namespace App\Support;

use App\Enums\ApplicationStatus;
use App\Enums\Education;
use App\Enums\Gender;
use App\Models\Application;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Cari, filter, dan urutan daftar pendaftar di dashboard. Dipakai bersama oleh
 * tabel dan export Excel supaya hasilnya selalu sama (docs/teknis/modul/05-dashboard-admin.md).
 *
 * Semua nilai dibaca dari query string. Nilai yang tidak dikenal diabaikan
 * (bukan error), supaya link lama/bookmark tetap bisa dibuka.
 */
final class ApplicationFilters
{
    /** Default: semua yang sudah dikirim (status selain draft). */
    public const STATUS_SENT = 'terkirim';

    public const STATUS_ALL = 'semua';

    public const SORTS = ['terbaru', 'terlama', 'nama', 'termuda', 'tertua'];

    public const PER_PAGE = 25;

    /**
     * @param  list<Education>  $education
     */
    public function __construct(
        public readonly string $search = '',
        public readonly string $status = self::STATUS_SENT,
        public readonly array $education = [],
        public readonly ?Gender $gender = null,
        public readonly ?CarbonImmutable $from = null,
        public readonly ?CarbonImmutable $until = null,
        public readonly string $sort = 'terbaru',
        /** '' = semua, atau ID referral. */
        public readonly string $referral = '',
        /** '' = semua, atau ID jadwal seleksi. */
        public readonly string $selection = '',
    ) {}

    public static function fromRequest(Request $request): self
    {
        $status = self::string($request, 'status');
        $statuses = [self::STATUS_SENT, self::STATUS_ALL, ...array_map(fn (ApplicationStatus $case) => $case->value, ApplicationStatus::cases())];

        $education = $request->query('pendidikan', []);
        $education = is_array($education) ? $education : [$education];
        $education = array_values(array_unique(array_filter(
            array_map(fn ($value) => is_string($value) ? Education::tryFrom($value) : null, $education),
        ), SORT_REGULAR));

        $from = self::date(self::string($request, 'dari'));
        $until = self::date(self::string($request, 'sampai'));

        if ($from !== null && $until !== null && $from->greaterThan($until)) {
            [$from, $until] = [$until, $from];
        }

        $sort = self::string($request, 'urut');

        return new self(
            search: Str::limit(Str::squish(self::string($request, 'q')), 100, ''),
            status: in_array($status, $statuses, true) ? $status : self::STATUS_SENT,
            education: $education,
            gender: Gender::tryFrom(self::string($request, 'jk')),
            from: $from,
            until: $until,
            sort: in_array($sort, self::SORTS, true) ? $sort : 'terbaru',
            referral: self::id($request, 'referral'),
            selection: self::id($request, 'seleksi'),
        );
    }

    /**
     * @param  Builder<Application>  $query
     * @return Builder<Application>
     */
    public function apply(Builder $query): Builder
    {
        $query->join('users', 'users.id', '=', 'applications.user_id')->select('applications.*');

        match ($this->status) {
            self::STATUS_ALL => null,
            self::STATUS_SENT => $query->where('applications.status', '!=', ApplicationStatus::Draft->value),
            default => $query->where('applications.status', $this->status),
        };

        if ($this->search !== '') {
            $this->applySearch($query);
        }

        if ($this->education !== []) {
            $query->whereIn('applications.education', array_map(fn (Education $case) => $case->value, $this->education));
        }

        if ($this->gender !== null) {
            $query->where('applications.gender', $this->gender->value);
        }

        if ($this->referral !== '') {
            $query->where('users.referral_id', (int) $this->referral);
        }

        if ($this->selection !== '') {
            $query->where('applications.selection_schedule_id', (int) $this->selection);
        }

        if ($this->from !== null) {
            $query->where('applications.submitted_at', '>=', $this->from->startOfDay());
        }

        if ($this->until !== null) {
            $query->where('applications.submitted_at', '<=', $this->until->endOfDay());
        }

        // Draft belum punya submitted_at: diurutkan dengan waktu mulai mengisi.
        $sentAt = DB::raw('coalesce(applications.submitted_at, applications.created_at)');

        match ($this->sort) {
            'terlama' => $query->orderBy($sentAt),
            'nama' => $query->orderBy('users.name'),
            // Tanggal lahir kosong selalu di bawah.
            'termuda' => $query->orderByRaw('applications.birth_date is null')->orderByDesc('applications.birth_date'),
            'tertua' => $query->orderByRaw('applications.birth_date is null')->orderBy('applications.birth_date'),
            default => $query->orderByDesc($sentAt),
        };

        return $query->orderByDesc('applications.id');
    }

    /**
     * Nilai filter aktif untuk mengisi kontrol di halaman.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'q' => $this->search,
            'status' => $this->status,
            'pendidikan' => array_map(fn (Education $case) => $case->value, $this->education),
            'jk' => $this->gender->value ?? '',
            'dari' => $this->from?->toDateString() ?? '',
            'sampai' => $this->until?->toDateString() ?? '',
            'urut' => $this->sort,
            'referral' => $this->referral,
            'seleksi' => $this->selection,
        ];
    }

    /** Ada filter selain default? (untuk tombol "Reset" dan teks hasil kosong). */
    public function isFiltered(): bool
    {
        return $this->search !== ''
            || $this->status !== self::STATUS_SENT
            || $this->education !== []
            || $this->gender !== null
            || $this->from !== null
            || $this->until !== null
            || $this->referral !== ''
            || $this->selection !== '';
    }

    /**
     * Nama, email, nomor WA (format 62… / +62… ikut dinormalisasi ke 08…), atau awalan NIK.
     *
     * @param  Builder<Application>  $query
     */
    private function applySearch(Builder $query): void
    {
        // % dan \ dibuang supaya tidak menjadi wildcard. _ dibiarkan (email bisa
        // memakainya); paling buruk hanya menambah sedikit hasil.
        $term = trim(str_replace(['%', '\\'], '', $this->search));

        if ($term === '') {
            $query->whereRaw('1 = 0');

            return;
        }

        $like = '%'.Str::lower($term).'%';
        $looksNumeric = preg_match('/^[\d\s+().-]+$/', $term) === 1;
        $digits = preg_replace('/\D+/', '', $term) ?? '';

        $query->where(function (Builder $where) use ($like, $looksNumeric, $digits, $term) {
            $where->where('users.name', 'like', $like)->orWhere('users.email', 'like', $like);

            if ($looksNumeric && strlen($digits) >= 3) {
                $where->orWhere('users.phone', 'like', '%'.$digits.'%')
                    ->orWhere('users.phone', 'like', '%'.PhoneNumber::normalize($term).'%')
                    ->orWhere('applications.nik', 'like', $digits.'%');
            }
        });
    }

    private static function string(Request $request, string $key): string
    {
        $value = $request->query($key);

        return is_string($value) ? trim($value) : '';
    }

    /** ID dari query string, atau '' jika bukan angka. */
    private static function id(Request $request, string $key): string
    {
        $value = self::string($request, $key);

        return preg_match('/^[1-9]\d{0,9}$/', $value) === 1 ? $value : '';
    }

    private static function date(string $value): ?CarbonImmutable
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        $date = CarbonImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== null && $date->toDateString() === $value ? $date : null;
    }
}
