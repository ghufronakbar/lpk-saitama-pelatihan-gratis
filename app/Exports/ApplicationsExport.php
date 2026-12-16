<?php

namespace App\Exports;

use App\Enums\DocumentType;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Support\AddressFormatter;
use App\Support\ApplicationFilters;
use App\Support\Region;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomChunkSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use Maatwebsite\Excel\Events\BeforeSheet;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Export pendaftar ke .xlsx, sesuai filter tabel (docs/teknis/modul/05-dashboard-admin.md#export-excel).
 *
 * - NIK, nomor BPJS & nomor WA ditulis sebagai teks, supaya digit dan angka 0 di depan tidak hilang.
 * - Alamat dipecah: detail + RT/RW, lalu desa, kecamatan, kab/kota, provinsi (bisa difilter di Excel).
 * - Semua teks ditulis eksplisit sebagai teks (bukan rumus). Teks yang diawali = + - @
 *   juga diberi quote prefix, sama seperti mengetik ' di Excel (anti formula injection).
 * - Tanggal ditulis sebagai tanggal Excel, angka sebagai angka.
 *
 * @implements WithMapping<Application>
 */
class ApplicationsExport extends DefaultValueBinder implements FromQuery, ShouldAutoSize, WithColumnFormatting, WithColumnWidths, WithCustomChunkSize, WithCustomValueBinder, WithEvents, WithHeadings, WithMapping, WithStyles, WithTitle
{
    /** Batas wajar export sinkron (riset/02). Di atasnya admin diminta mempersempit filter. */
    public const MAX_ROWS = 5000;

    private const DATETIME = 'dd/mm/yyyy hh:mm';

    private const TEXT = '@';

    /** Lebar kolom teks panjang (di-wrap, tidak di-autosize). */
    private const WIDE = 28;

    private const ADDRESS_WIDE = 36;

    private int $rowNumber = 0;

    public function __construct(private readonly ApplicationFilters $filters) {}

    /**
     * Kolom data, urut sama dengan map(): [judul, format angka|null, lebar|null].
     * Lebar diisi = kolom teks panjang yang di-wrap. Kolom berkas menyusul di akhir.
     *
     * @return list<array{0: string, 1: string|null, 2: int|null}>
     */
    public static function dataColumns(): array
    {
        $address = fn (string $label) => [
            ["Alamat {$label}", null, self::ADDRESS_WIDE],
            ["Desa/Kelurahan {$label}", null, null],
            ["Kecamatan {$label}", null, null],
            ["Kabupaten/Kota {$label}", null, null],
            ["Provinsi {$label}", null, null],
        ];

        return [
            ['No', null, null],
            ['No. Pendaftaran', null, null],
            ['Status', null, null],
            ['Tanggal Daftar Akun', self::DATETIME, null],
            ['Tanggal Kirim', self::DATETIME, null],
            ['Nama Lengkap', null, null],
            ['Email', null, null],
            ['No. WhatsApp', self::TEXT, null],
            ['Kode Referral', null, null],
            ['Nama Referral', null, null],
            ['Tempat Seleksi', null, null],
            ['Tanggal Seleksi', 'dd/mm/yyyy', null],
            ['Waktu Seleksi', self::TEXT, null],
            ['NIK', self::TEXT, null],
            ['No. BPJS Kesehatan', self::TEXT, null],
            ['Tempat Lahir', null, null],
            ['Tanggal Lahir', 'dd/mm/yyyy', null],
            ['Usia', '0', null],
            ['Jenis Kelamin', null, null],
            ['Pendidikan Terakhir', null, null],
            ['Asal Sekolah', null, self::WIDE],
            ...$address('KTP'),
            ...$address('Domisili'),
            ['TB (cm)', '0', null],
            ['BB (kg)', '0.0', null],
            ['Luka/Tato/Tindik', null, null],
            ['Keterangan Luka/Tato/Tindik', null, self::WIDE],
            ['Keloid', null, null],
            ['Keterangan Keloid', null, self::WIDE],
            ['Skoliosis/Kaki X-O', null, null],
            ['Keterangan Skoliosis/Kaki X-O', null, self::WIDE],
            ['Riwayat Patah Tulang', null, null],
            ['Keterangan Patah Tulang', null, self::WIDE],
            ['Mata Minus', '0.00', null],
            ['Mata Silinder', '0.00', null],
            ['Mata Plus', '0.00', null],
            ['Penyakit Berat/Menular', null, null],
            ['Keterangan Penyakit', null, self::WIDE],
            ['Asma/TBC', null, null],
            ['Keterangan Asma/TBC', null, self::WIDE],
        ];
    }

    /** Huruf kolom Excel berdasarkan judul, mis. column('NIK') = 'N'. */
    public static function column(string $heading): string
    {
        $index = array_search($heading, array_column(self::dataColumns(), 0), true);

        if ($index === false) {
            $index = count(self::dataColumns()) + (int) array_search(
                $heading,
                array_map(fn (DocumentType $type) => 'Berkas '.$type->label(), DocumentType::cases()),
                true,
            );
        }

        return Coordinate::stringFromColumnIndex($index + 1);
    }

    /**
     * @return Builder<Application>
     */
    public function query(): Builder
    {
        return $this->filters->apply(Application::query()->with(['user.referral', 'selectionSchedule', 'documents', ...Application::REGION_RELATIONS]));
    }

    public function chunkSize(): int
    {
        return 500;
    }

    public function title(): string
    {
        return 'Pendaftar';
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            ...array_column(self::dataColumns(), 0),
            ...array_map(fn (DocumentType $type) => 'Berkas '.$type->label(), DocumentType::cases()),
        ];
    }

    /**
     * @param  Application  $application
     * @return list<string|int|float|null>
     */
    public function map($application): array
    {
        $user = $application->user;
        $documents = $application->documents->keyBy(fn (ApplicationDocument $document) => $document->type->value);

        return [
            ++$this->rowNumber,
            $application->referenceNumber(),
            $application->status->label(),
            self::excelDate($user->created_at),
            self::excelDate($application->submitted_at),
            $user->name,
            $user->email,
            $user->phone,
            $user->referral?->code,
            $user->referral?->name,
            $application->selectionSchedule?->place,
            self::excelDate($application->selectionSchedule?->date),
            $application->selectionSchedule?->timeLabel(),
            $application->nik,
            $application->bpjs_number,
            $application->birth_place,
            self::excelDate($application->birth_date),
            $application->birth_date?->age,
            $application->gender?->label(),
            $application->education?->label(),
            $application->school_name,
            ...self::address($application, 'ktp'),
            // Draft dengan "Sama dengan alamat KTP" belum menyalin kolom domisili (disalin saat kirim).
            ...self::address($application, $application->domicile_same_as_ktp ? 'ktp' : 'domicile'),
            $application->height_cm,
            self::number($application->weight_kg),
            self::yesNo($application->has_scar_tattoo_piercing),
            $application->scar_tattoo_piercing_note,
            self::yesNo($application->has_keloid),
            $application->keloid_note,
            self::yesNo($application->has_scoliosis_xo_legs),
            $application->scoliosis_xo_legs_note,
            self::yesNo($application->has_fracture_history),
            $application->fracture_history_note,
            self::number($application->eye_minus),
            self::number($application->eye_cylinder),
            self::number($application->eye_plus),
            self::yesNo($application->has_serious_disease),
            $application->serious_disease_note,
            self::yesNo($application->has_asthma_tb),
            $application->asthma_tb_note,
            ...array_map(function (DocumentType $type) use ($application, $documents) {
                $document = $documents->get($type->value);

                return $document === null ? null : route('dashboard.applications.documents.show', [
                    'application' => $application->ulid,
                    'type' => $type->value,
                ]);
            }, DocumentType::cases()),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function columnFormats(): array
    {
        $formats = [];

        foreach (self::dataColumns() as $index => [, $format]) {
            if ($format !== null) {
                $formats[Coordinate::stringFromColumnIndex($index + 1)] = $format;
            }
        }

        return $formats;
    }

    /**
     * @return array<string, int>
     */
    public function columnWidths(): array
    {
        $widths = [];

        foreach (self::dataColumns() as $index => [, , $width]) {
            if ($width !== null) {
                $widths[Coordinate::stringFromColumnIndex($index + 1)] = $width;
            }
        }

        return $widths;
    }

    /**
     * @return array<int|string, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        $styles = [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '15406A']],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            ],
        ];

        foreach (array_keys($this->columnWidths()) as $column) {
            $styles["{$column}:{$column}"] = ['alignment' => ['wrapText' => true]];
        }

        return $styles;
    }

    /**
     * @return array<class-string, callable>
     */
    public function registerEvents(): array
    {
        return [
            // Rata atas untuk semua sel lewat gaya default workbook (murah, tanpa iterasi sel).
            // Harus sebelum data ditulis: gaya sel lain diturunkan dari default saat dibuat.
            BeforeSheet::class => function (BeforeSheet $event) {
                $event->sheet->getDelegate()->getParent()?->getDefaultStyle()
                    ->getAlignment()->setVertical(Alignment::VERTICAL_TOP);
            },
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastRow = max(1, $sheet->getHighestDataRow());
                $lastColumn = Coordinate::stringFromColumnIndex(count($this->headings()));

                $sheet->freezePane('A2');
                $sheet->setAutoFilter("A1:{$lastColumn}{$lastRow}");

                // URL berkas → teks "Buka" yang bisa diklik (butuh login admin di browser).
                // Gaya diterapkan sekali per rentang; gaya per sel membuat export ribuan baris lambat.
                $firstLinkIndex = count(self::dataColumns()) + 1;
                $firstLink = Coordinate::stringFromColumnIndex($firstLinkIndex);

                foreach (range(0, count(DocumentType::cases()) - 1) as $offset) {
                    $column = Coordinate::stringFromColumnIndex($firstLinkIndex + $offset);

                    for ($row = 2; $row <= $lastRow; $row++) {
                        $cell = $sheet->getCell("{$column}{$row}");
                        $url = $cell->getValue();

                        if (is_string($url) && $url !== '') {
                            $cell->setValueExplicit('Buka', DataType::TYPE_STRING);
                            $cell->getHyperlink()->setUrl($url);
                        }
                    }
                }

                if ($lastRow > 1) {
                    $sheet->getStyle("{$firstLink}2:{$lastColumn}{$lastRow}")->getFont()
                        ->setUnderline(true)->getColor()->setRGB('0563C1');
                }
            },
        ];
    }

    /**
     * Teks selalu ditulis sebagai teks. Angka & tanggal (float serial) tetap angka.
     */
    public function bindValue(Cell $cell, mixed $value): bool
    {
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                $cell->getStyle()->setQuotePrefix(true);
            }

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    /**
     * [alamat (detail + RT/RW), desa, kecamatan, kab/kota, provinsi].
     *
     * @return list<string|null>
     */
    private static function address(Application $application, string $prefix): array
    {
        return [
            AddressFormatter::street(
                $application->getAttribute("{$prefix}_address"),
                $application->getAttribute("{$prefix}_rt"),
                $application->getAttribute("{$prefix}_rw"),
            ),
            ...array_map(
                fn (string $level) => self::regionName($application, $prefix.$level),
                ['Village', 'District', 'City', 'Province'],
            ),
        ];
    }

    private static function regionName(Application $application, string $relation): ?string
    {
        $region = $application->getRelationValue($relation);

        return $region instanceof Model ? Region::format((string) $region->getAttribute('name')) : null;
    }

    private static function excelDate(?DateTimeInterface $date): ?float
    {
        return $date === null ? null : (float) ExcelDate::dateTimeToExcel($date);
    }

    private static function number(?string $value): ?float
    {
        return $value === null ? null : (float) $value;
    }

    private static function yesNo(?bool $value): ?string
    {
        return $value === null ? null : ($value ? 'Ya' : 'Tidak');
    }
}
